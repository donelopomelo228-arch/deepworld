import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { invoke } from '@tauri-apps/api/core';
import { listen } from '@tauri-apps/api/event';
import { getCurrentWindow } from '@tauri-apps/api/window';
import { openUrl } from '@tauri-apps/plugin-opener';
import { apiGet, apiPost } from './api';
import { LoginView } from './components/LoginView';
import { Sidebar } from './components/Sidebar';
import { Topbar } from './components/Topbar';
import { ModpackView } from './components/ModpackView';
import { ProgressOverlay } from './components/ProgressOverlay';
import { SettingsModal } from './components/SettingsModal';
import { LogsDrawer } from './components/LogsDrawer';
import { UpdateModal } from './components/UpdateModal';
import { safeError } from './utils';
import type {
  AccountSummary,
  AppReleaseResponse,
  GameSession,
  GameStatusEvent,
  InstallProgress,
  InstalledEntry,
  InstalledState,
  JavaStatus,
  LauncherIdentity,
  LauncherRelease,
  LauncherSettings,
  Modpack,
  ModpackManifest,
  NewsItem,
  StoredAccount,
  SystemInfo,
  User,
} from './types';

const DEFAULT_SETTINGS: LauncherSettings = {
  memory_mb: 8192,
  channel: 'alpha',
  java_path: '',
  game_root: '',
  close_on_launch: false,
  minimize_on_launch: true,
  auto_repair: true,
  auto_update: true,
  show_game_console: false,
  download_threads: 6,
  download_limit_mbps: 0,
};

type LoginResponse = { user: User; tokens: StoredAccount['tokens'] };
type CatalogResponse = { servers?: Modpack[]; modpacks?: Modpack[]; channel: string };
type ManifestResponse = { manifest: ModpackManifest };
type NewsResponse = { news: NewsItem[] };
type RunningGames = Record<string, number>;
const ACCOUNT_CACHE_PREFIX = 'deepworld.account.';

function accountCacheKey(userId: number): string {
  return `${ACCOUNT_CACHE_PREFIX}${userId}`;
}

function readCachedAccount(userId: number): StoredAccount | null {
  try {
    const raw = window.localStorage.getItem(accountCacheKey(userId));
    if (!raw) return null;
    return JSON.parse(raw) as StoredAccount;
  } catch {
    return null;
  }
}

function writeCachedAccount(account: StoredAccount): void {
  try {
    window.localStorage.setItem(accountCacheKey(account.user.id), JSON.stringify(account));
  } catch {
    // Ignore localStorage failures.
  }
}

function removeCachedAccount(userId: number): void {
  try {
    window.localStorage.removeItem(accountCacheKey(userId));
  } catch {
    // Ignore localStorage failures.
  }
}

/** PHP отдаёт пустые map как [], а Tauri/serde ждёт {}. */
function normalizeManifest(manifest: ModpackManifest, expectedSlug?: string): ModpackManifest {
  const java = manifest.java ?? { major: 21, vendor: '', packages: {} };
  const launch = manifest.launch ?? {
    main_class: '',
    classpath: [],
    jvm_args: [],
    game_args: [],
    working_directory: '.',
  };
  const packages = java.packages;
  const environment = launch.environment;
  return {
    ...manifest,
    // Install path must match catalog slug, otherwise Play stays disabled.
    slug: expectedSlug || manifest.slug,
    java: {
      ...java,
      packages: packages && !Array.isArray(packages) ? packages : {},
    },
    launch: {
      ...launch,
      environment: environment && !Array.isArray(environment) ? environment : {},
    },
  };
}

const INSTALL_ALIASES: Record<string, string[]> = {
  industrial: ['survival'],
  survival: ['industrial'],
};

const OFFICIAL_LINKS = {
  vk: 'https://vk.com/deepworldsite',
  discord: 'https://discord.gg/vY74HJS2Sw',
  donate: 'https://deepworld.site/pages/donate.php',
} as const;

function resolveInstalledEntry(installed: InstalledState, slug: string): InstalledEntry | undefined {
  if (installed[slug]) return installed[slug];
  for (const alias of INSTALL_ALIASES[slug] || []) {
    if (installed[alias]) return installed[alias];
  }
  return undefined;
}

function resolveInstalledSlug(installed: InstalledState, slug: string): string {
  if (installed[slug]) return slug;
  for (const alias of INSTALL_ALIASES[slug] || []) {
    if (installed[alias]) return alias;
  }
  return slug;
}

function App() {
  const [identity, setIdentity] = useState<LauncherIdentity | null>(null);
  const [system, setSystem] = useState<SystemInfo | null>(null);
  const [accounts, setAccounts] = useState<AccountSummary[]>([]);
  const [account, setAccount] = useState<StoredAccount | null>(null);
  const [modpacks, setModpacks] = useState<Modpack[]>([]);
  const [selectedSlug, setSelectedSlug] = useState('');
  const [news, setNews] = useState<NewsItem[]>([]);
  const [installed, setInstalled] = useState<InstalledState>({});
  const [running, setRunning] = useState<RunningGames>({});
  const [settings, setSettings] = useState<LauncherSettings>(DEFAULT_SETTINGS);
  const [draftSettings, setDraftSettings] = useState<LauncherSettings>(DEFAULT_SETTINGS);
  const [javaStatus, setJavaStatus] = useState<JavaStatus | null>(null);
  const [progress, setProgress] = useState<InstallProgress | null>(null);
  const [message, setMessage] = useState('');
  const [messageType, setMessageType] = useState<'info' | 'error' | 'success'>('info');
  const [busy, setBusy] = useState(false);
  const [settingsOpen, setSettingsOpen] = useState(false);
  const [logsOpen, setLogsOpen] = useState(false);
  const [logs, setLogs] = useState('');
  const [login, setLogin] = useState('');
  const [password, setPassword] = useState('');
  const [appUpdate, setAppUpdate] = useState<LauncherRelease | null>(null);
  const [updateOpen, setUpdateOpen] = useState(false);
  const [updateBusy, setUpdateBusy] = useState(false);
  const [updateProgress, setUpdateProgress] = useState(0);
  const manifestCache = useRef(new Map<string, ModpackManifest>());

  const selected = useMemo(
    () => modpacks.find((item) => item.slug === selectedSlug) || modpacks[0] || null,
    [modpacks, selectedSlug],
  );

  const notify = useCallback((text: string, type: 'info' | 'error' | 'success' = 'info') => {
    setMessage(text);
    setMessageType(type);
    if (type === 'success') window.setTimeout(() => setMessage((current) => current === text ? '' : current), 5000);
  }, []);

  const refreshAccounts = useCallback(async () => {
    const list = await invoke<AccountSummary[]>('list_accounts');
    setAccounts(list);
    return list;
  }, []);

  const refreshAccountIfNeeded = useCallback(async (value: StoredAccount): Promise<StoredAccount> => {
    const expires = Date.parse(value.tokens.access_expires_at || '');
    if (Number.isFinite(expires) && expires > Date.now() + 90_000) return value;
    if (!identity) return value;
    const payload = await apiPost<LoginResponse>('/auth/refresh.php', {
      refresh_token: value.tokens.refresh_token,
      device_id: identity.device_id,
      device_name: identity.device_name,
      platform: identity.platform,
      app_version: identity.app_version,
    });
    const updated: StoredAccount = { user: payload.user, tokens: payload.tokens };
    await invoke('save_account', { account: updated });
    writeCachedAccount(updated);
    return updated;
  }, [identity]);

  const loadWorkspace = useCallback(async (value: StoredAccount, channel = settings.channel) => {
    setBusy(true);
    setMessage('');
    try {
      const active = await refreshAccountIfNeeded(value);
      setAccount(active);
      const [catalog, newsPayload, installedPayload, runningPayload] = await Promise.all([
        apiGet<CatalogResponse>(`/catalog.php?channel=${encodeURIComponent(channel)}`, active.tokens.access_token),
        apiGet<NewsResponse>('/news.php', active.tokens.access_token),
        invoke<InstalledState>('installed_modpacks'),
        invoke<RunningGames>('running_games'),
      ]);
      const packs = catalog.servers?.length ? catalog.servers : (catalog.modpacks || []);
      let installedPayloadFresh = installedPayload || {};
      for (const pack of packs) {
        for (const alias of INSTALL_ALIASES[pack.slug] || []) {
          if (installedPayloadFresh[alias] && !installedPayloadFresh[pack.slug]) {
            try {
              await invoke('relocate_modpack', { fromSlug: alias, toSlug: pack.slug });
              installedPayloadFresh = await invoke<InstalledState>('installed_modpacks');
            } catch {
              // Keep alias visible via resolveInstalledEntry until the next successful migrate.
            }
          }
        }
      }
      setModpacks(packs);
      setSelectedSlug((current) => packs.some((item) => item.slug === current) ? current : packs[0]?.slug || '');
      setNews(newsPayload.news || []);
      setInstalled(installedPayloadFresh);
      setRunning(runningPayload || {});
      void apiPost('/telemetry.php', {
        event: 'workspace_opened',
        app_version: identity?.app_version || '',
        platform: identity?.platform || '',
      }, active.tokens.access_token).catch(() => undefined);
    } catch (error) {
      const text = safeError(error, 'Не удалось открыть рабочее пространство.');
      notify(text, 'error');
      const status = Number((error as { status?: number })?.status || 0);
      if (status === 401) setAccount(null);
    } finally {
      setBusy(false);
    }
  }, [identity, notify, refreshAccountIfNeeded, settings.channel]);

  const checkAppUpdate = useCallback(async (id: LauncherIdentity, channel: string) => {
    try {
      const response = await apiGet<AppReleaseResponse>(`/app-release.php?platform=${encodeURIComponent(id.platform)}&channel=${encodeURIComponent(channel)}&current_version=${encodeURIComponent(id.app_version)}`);
      setAppUpdate(response.update_available ? response.release : null);
      if (response.update_available && response.release?.mandatory) setUpdateOpen(true);
    } catch {
      // Отсутствие ответа сервера обновлений не блокирует работу лаунчера.
    }
  }, []);

  useEffect(() => {
    let cancelled = false;
    Promise.all([
      invoke<LauncherIdentity>('launcher_identity'),
      invoke<SystemInfo>('system_info'),
      invoke<LauncherSettings>('load_settings'),
      invoke<AccountSummary[]>('list_accounts'),
    ]).then(async ([id, systemValue, savedSettings, savedAccounts]) => {
      if (cancelled) return;
      const merged = { ...DEFAULT_SETTINGS, ...savedSettings };
      setIdentity(id);
      setSystem(systemValue);
      setSettings(merged);
      setDraftSettings(merged);
      setAccounts(savedAccounts);
      if (merged.auto_update) void checkAppUpdate(id, merged.channel);
      if (savedAccounts[0]) {
        try {
          const stored = await invoke<StoredAccount>('load_account', { userId: savedAccounts[0].user_id });
          writeCachedAccount(stored);
          if (!cancelled) setAccount(stored);
        } catch {
          const cached = readCachedAccount(savedAccounts[0].user_id);
          if (!cancelled && cached) {
            setAccount(cached);
          } else {
            await refreshAccounts();
          }
        }
      }
    }).catch((error) => notify(safeError(error), 'error'));
    return () => { cancelled = true; };
  }, [checkAppUpdate, notify, refreshAccounts]);

  useEffect(() => {
    if (identity && account && modpacks.length === 0) void loadWorkspace(account, settings.channel);
  }, [identity, account, loadWorkspace, modpacks.length, settings.channel]);

  useEffect(() => {
    const listeners = [
      listen<InstallProgress>('launcher-progress', (event) => {
        setProgress(event.payload);
        if (['complete', 'cancelled', 'error'].includes(event.payload.phase)) {
          window.setTimeout(() => setProgress(null), event.payload.phase === 'complete' ? 900 : 1800);
        }
      }),
      listen<GameStatusEvent>('game-status', async (event) => {
        const value = event.payload;
        setRunning((current) => {
          const next = { ...current };
          if (value.state === 'running' || value.state === 'starting') next[value.slug] = value.pid || 0;
          else delete next[value.slug];
          return next;
        });
        if (value.state === 'crashed') {
          notify(`Minecraft завершился с ошибкой${value.exit_code !== null && value.exit_code !== undefined ? ` (код ${value.exit_code})` : ''}.`, 'error');
          setLogs(await invoke<string>('read_log_tail', { slug: value.slug, maxBytes: 120000 }).catch(() => ''));
          setLogsOpen(true);
          if (account && identity) {
            const log = await invoke<string>('read_log_tail', { slug: value.slug, maxBytes: 400000 }).catch(() => '');
            void apiPost('/crash-report.php', {
              type: 'game_crash', title: `Сбой ${value.slug}`, message: value.message || 'Minecraft завершился с ошибкой.',
              log, server_slug: value.slug, device_id: identity.device_id, app_version: identity.app_version,
              metadata: { exit_code: value.exit_code, log_path: value.log_path },
            }, account.tokens.access_token).catch(() => undefined);
          }
        } else if (value.state === 'stopped') {
          notify('Minecraft закрыт.', 'info');
          await invoke('show_main_window').catch(() => undefined);
        }
      }),
      listen<number>('launcher-update-progress', (event) => setUpdateProgress(event.payload)),
    ];
    return () => { listeners.forEach((promise) => { void promise.then((unlisten) => unlisten()); }); };
  }, [account, identity, notify]);

  useEffect(() => {
    if (!selected) { setJavaStatus(null); return; }
    void invoke<JavaStatus>('java_status', {
      slug: selected.slug,
      requiredMajor: selected.release?.java_major || 21,
      customPath: settings.java_path || null,
    }).then(setJavaStatus).catch(() => setJavaStatus(null));
  }, [selected, settings.java_path]);

  async function submitLogin(event: React.FormEvent) {
    event.preventDefault();
    if (!identity || !login.trim() || !password) return;
    setBusy(true);
    setMessage('');
    try {
      const response = await apiPost<LoginResponse>('/auth/login.php', {
        login: login.trim(), password,
        device_id: identity.device_id,
        device_name: identity.device_name,
        platform: identity.platform,
        app_version: identity.app_version,
      });
      const stored: StoredAccount = { user: response.user, tokens: response.tokens };
      await invoke('save_account', { account: stored });
      writeCachedAccount(stored);
      await refreshAccounts();
      setPassword('');
      setModpacks([]);
      await loadWorkspace(stored);
    } catch (error) {
      notify(safeError(error, 'Ошибка входа.'), 'error');
    } finally {
      setBusy(false);
    }
  }

  async function switchAccount(userId: number) {
    setBusy(true);
    setMessage('');
    try {
      const stored = await invoke<StoredAccount>('load_account', { userId });
      writeCachedAccount(stored);
      manifestCache.current.clear();
      setModpacks([]);
      await loadWorkspace(stored);
    } catch (error) {
      const cached = readCachedAccount(userId);
      if (cached) {
        manifestCache.current.clear();
        setModpacks([]);
        await loadWorkspace(cached);
      } else {
        notify(safeError(error), 'error');
      }
    } finally {
      setBusy(false);
    }
  }

  async function removeSavedAccount(userId: number) {
    await invoke('remove_account', { userId });
    removeCachedAccount(userId);
    const list = await refreshAccounts();
    if (account?.user.id === userId) {
      setAccount(null);
      setModpacks([]);
      if (list[0]) await switchAccount(list[0].user_id);
    }
  }

  async function logoutCurrent() {
    if (!account) return;
    try { await apiPost('/auth/logout.php', {}, account.tokens.access_token); } catch { /* локальный выход всегда выполняется */ }
    await removeSavedAccount(account.user.id);
  }

  async function getManifest(pack: Modpack, force = false): Promise<ModpackManifest> {
    if (!account || !pack.release) throw new Error('Сборка ещё не опубликована.');
    const cacheKey = `${pack.slug}:${settings.channel}:${pack.release.version}`;
    if (!force && manifestCache.current.has(cacheKey)) return manifestCache.current.get(cacheKey)!;
    const payload = await apiGet<ManifestResponse>(
      `/manifest.php?slug=${encodeURIComponent(pack.slug)}&channel=${encodeURIComponent(settings.channel)}&version=${encodeURIComponent(pack.release.version)}`,
      account.tokens.access_token,
    );
    const manifest = normalizeManifest(payload.manifest, pack.slug);
    manifestCache.current.set(cacheKey, manifest);
    return manifest;
  }

  async function installPack(pack: Modpack) {
    setBusy(true); setMessage('');
    try {
      const manifest = await getManifest(pack, true);
      void apiPost('/telemetry.php', { event: 'install_started', server_slug: pack.slug, version: manifest.version }, account?.tokens.access_token).catch(() => undefined);
      await invoke('install_modpack', { manifest });
      setInstalled(await invoke<InstalledState>('installed_modpacks'));
      setJavaStatus(await invoke<JavaStatus>('java_status', { slug: pack.slug, requiredMajor: manifest.java.major, customPath: settings.java_path || null }));
      notify(`${pack.name}: клиент установлен и готов к запуску.`, 'success');
      void apiPost('/telemetry.php', { event: 'install_completed', server_slug: pack.slug, version: manifest.version }, account?.tokens.access_token).catch(() => undefined);
    } catch (error) {
      const text = safeError(error);
      notify(text, text.includes('отменена') ? 'info' : 'error');
      void apiPost('/telemetry.php', { event: 'install_failed', server_slug: pack.slug, message: text }, account?.tokens.access_token).catch(() => undefined);
    } finally { setBusy(false); }
  }

  async function repairPack(pack: Modpack) {
    setBusy(true); setMessage('');
    try {
      const manifest = await getManifest(pack, true);
      const result = await invoke<{ valid: boolean; changed_files: number }>('verify_modpack', { manifest });
      if (result.valid) {
        notify('Все файлы сборки в порядке.', 'success');
      } else {
        notify(`Найдено проблемных файлов: ${result.changed_files}. Начинаем восстановление.`, 'info');
        await invoke('install_modpack', { manifest });
        setInstalled(await invoke<InstalledState>('installed_modpacks'));
        notify('Сборка успешно восстановлена.', 'success');
      }
    } catch (error) { notify(safeError(error), 'error'); }
    finally { setBusy(false); }
  }

  async function removePack(pack: Modpack) {
    if (!window.confirm(`Удалить клиент сервера «${pack.name}» с этого компьютера?`)) return;
    setBusy(true);
    try {
      await invoke('remove_modpack', { slug: pack.slug });
      setInstalled(await invoke<InstalledState>('installed_modpacks'));
      notify('Клиент сервера удалён.', 'success');
    } catch (error) { notify(safeError(error), 'error'); }
    finally { setBusy(false); }
  }

  async function play(pack: Modpack) {
    if (!account || !identity || !pack.release) return;
    setBusy(true); setMessage('');
    try {
      const installSlug = resolveInstalledSlug(installed, pack.slug);
      const manifest = await getManifest(pack);
      if (settings.auto_repair) {
        const result = await invoke<{ valid: boolean; changed_files: number }>('verify_modpack', { manifest });
        if (!result.valid) {
          notify(`Восстанавливаем ${result.changed_files} файлов перед запуском…`, 'info');
          await invoke('install_modpack', { manifest });
          setInstalled(await invoke<InstalledState>('installed_modpacks'));
        }
      }
      const gameSession = await apiPost<GameSession>('/game-session.php', {
        slug: pack.slug, device_id: identity.device_id,
      }, account.tokens.access_token);
      const status = await invoke<GameStatusEvent>('launch_modpack', {
        slug: installSlug,
        username: account.user.username,
        uuid: gameSession.uuid,
        sessionToken: gameSession.session_token,
        memoryMb: settings.memory_mb,
        javaPath: settings.java_path || null,
        serverHost: pack.server.host,
        serverPort: pack.server.port,
        minimizeOnLaunch: settings.minimize_on_launch,
        showConsole: settings.show_game_console,
      });
      setRunning((current) => ({ ...current, [pack.slug]: status.pid || 0, [installSlug]: status.pid || 0 }));
      const joinAddress = pack.server.port === 25565 ? pack.server.host : `${pack.server.host}:${pack.server.port}`;
      notify(`Minecraft запускается и подключается к ${joinAddress}…`, 'success');
      void apiPost('/telemetry.php', { event: 'game_started', server_slug: pack.slug, version: manifest.version }, account.tokens.access_token).catch(() => undefined);
    } catch (error) { notify(safeError(error), 'error'); }
    finally { setBusy(false); }
  }

  async function stopGame(pack: Modpack) {
    try {
      await invoke('stop_game', { slug: pack.slug });
      notify('Отправлена команда завершения Minecraft.', 'info');
    } catch (error) { notify(safeError(error), 'error'); }
  }

  async function saveSettings() {
    try {
      const saved = await invoke<LauncherSettings>('save_settings', { settings: draftSettings });
      setSettings(saved);
      setDraftSettings(saved);
      setSettingsOpen(false);
      if (identity && saved.auto_update) void checkAppUpdate(identity, saved.channel);
      if (account) { manifestCache.current.clear(); setModpacks([]); await loadWorkspace(account, saved.channel); }
      notify('Настройки сохранены.', 'success');
    } catch (error) { notify(safeError(error), 'error'); }
  }

  async function checkJava() {
    if (!selected) return;
    try {
      setJavaStatus(await invoke<JavaStatus>('java_status', {
        slug: selected.slug,
        requiredMajor: selected.release?.java_major || 21,
        customPath: draftSettings.java_path || null,
      }));
    } catch (error) { notify(safeError(error), 'error'); }
  }

  async function refreshLogs() {
    if (!selected) return;
    setLogs(await invoke<string>('read_log_tail', { slug: selected.slug, maxBytes: 250000 }).catch(() => 'Журнал пока пуст.'));
  }

  async function sendManualReport() {
    if (!selected || !account || !identity) return;
    try {
      const content = await invoke<string>('read_log_tail', { slug: selected.slug, maxBytes: 400000 }).catch(() => logs);
      await apiPost('/crash-report.php', {
        type: 'manual', title: `Отчёт пользователя: ${selected.name}`, message: 'Отчёт отправлен вручную из лаунчера.',
        log: content, server_slug: selected.slug, device_id: identity.device_id, app_version: identity.app_version,
        metadata: { platform: identity.platform },
      }, account.tokens.access_token);
      notify('Отчёт отправлен технической поддержке.', 'success');
    } catch (error) { notify(safeError(error), 'error'); }
  }

  async function installLauncherUpdate() {
    if (!appUpdate) return;
    setUpdateBusy(true); setUpdateProgress(0);
    try {
      await invoke('download_launcher_update', { release: appUpdate });
      notify('Установщик загружен и запущен. Закройте лаунчер после начала установки.', 'success');
    } catch (error) { notify(safeError(error), 'error'); }
    finally { setUpdateBusy(false); }
  }

  async function exitLauncher() {
    try {
      await getCurrentWindow().close();
    } catch (error) {
      notify(safeError(error, 'Не удалось закрыть лаунчер.'), 'error');
    }
  }

  if (!account) {
    return <LoginView
      identity={identity} accounts={accounts} login={login} password={password} busy={busy} message={messageType === 'error' ? message : ''}
      onLoginChange={setLogin} onPasswordChange={setPassword} onSubmit={submitLogin}
      onSelectAccount={switchAccount} onRemoveAccount={removeSavedAccount}
    />;
  }

  return <div className="launcher-shell">
    <Sidebar servers={modpacks} selectedSlug={selected?.slug || ''} installed={installed} channel={settings.channel}
      onSelect={setSelectedSlug} onSettings={() => { setDraftSettings(settings); setSettingsOpen(true); }}
      onLogs={() => { void refreshLogs(); setLogsOpen(true); }} />
    <div className="launcher-main">
      <Topbar account={account} accounts={accounts} title={selected?.name || 'DeepWorld Launcher'} subtitle="Официальный лаунчер серверов"
        updateAvailable={Boolean(appUpdate)} onSwitchAccount={switchAccount} onAddAccount={() => { setAccount(null); setModpacks([]); }}
        onLogout={logoutCurrent} onUpdate={() => setUpdateOpen(true)} />
      <main className="launcher-workspace">
        {selected ? <ModpackView
          pack={selected} installed={resolveInstalledEntry(installed, selected.slug)} busy={busy} running={Boolean(running[selected.slug])}
          javaReady={Boolean(javaStatus?.compatible)} onInstall={() => installPack(selected)} onRepair={() => repairPack(selected)}
          onRemove={() => removePack(selected)} onPlay={() => play(selected)} onStop={() => stopGame(selected)}
          onOpenFolder={() => invoke('open_modpack_directory', { slug: resolveInstalledSlug(installed, selected.slug) })}
          onOpenVk={() => openUrl(OFFICIAL_LINKS.vk)}
          onOpenDiscord={() => openUrl(OFFICIAL_LINKS.discord)}
          onOpenDonate={() => openUrl(OFFICIAL_LINKS.donate)}
          onExit={exitLauncher}
        /> : <section className="empty-workspace"><span>◈</span><h1>Серверы ещё не опубликованы</h1><p>После публикации клиента сервер появится здесь автоматически.</p><button onClick={() => openUrl('https://deepworld.site/pages/servers.php')}>Открыть список серверов</button></section>}

        {message && <div className={`launcher-toast ${messageType}`}><span>{messageType === 'error' ? '!' : messageType === 'success' ? '✓' : 'i'}</span><p>{message}</p><button onClick={() => setMessage('')}>×</button></div>}

        {news.length > 0 && <section className="news-strip">
          <header><div><span className="eyebrow">Новости проекта</span><h2>Последние события</h2></div><button onClick={() => openUrl('https://deepworld.site/pages/news.php')}>Все новости →</button></header>
          <div>{news.slice(0, 3).map((item) => <article key={item.id}><time>{new Date(item.published_at).toLocaleDateString('ru-RU')}</time><strong>{item.title}</strong><p>{item.excerpt}</p></article>)}</div>
        </section>}
      </main>
    </div>

    {progress && !['complete', 'cancelled', 'error'].includes(progress.phase) && <ProgressOverlay progress={progress} onCancel={() => invoke('cancel_modpack_operation', { slug: progress.slug })} />}
    {settingsOpen && <SettingsModal settings={draftSettings} system={system} javaStatus={javaStatus} onChange={setDraftSettings} onClose={() => setSettingsOpen(false)} onSave={saveSettings} onCheckJava={checkJava} onOpenGameRoot={() => invoke('open_game_root')} />}
    <LogsDrawer open={logsOpen} content={logs} slug={selected?.slug || ''} onClose={() => setLogsOpen(false)} onRefresh={refreshLogs} onOpenFolder={() => invoke('open_logs_directory')} onSendReport={sendManualReport} />
    {updateOpen && appUpdate && <UpdateModal release={appUpdate} busy={updateBusy} progress={updateProgress} onClose={() => !appUpdate.mandatory && setUpdateOpen(false)} onInstall={installLauncherUpdate} />}
    {busy && !progress && <div className="global-busy"><i className="spinner"/><span>Подождите…</span></div>}
  </div>;
}

export default App;
