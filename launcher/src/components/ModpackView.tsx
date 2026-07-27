import type { InstalledEntry, Modpack } from '../types';
import { formatBytes, formatDate, statusLabel } from '../utils';
import industrialHero from '../assets/industrial-hero.jpg';

type Props = {
  pack: Modpack;
  installed?: InstalledEntry;
  busy: boolean;
  running: boolean;
  javaReady: boolean;
  onInstall: () => void;
  onRepair: () => void;
  onRemove: () => void;
  onPlay: () => void;
  onStop: () => void;
  onOpenFolder: () => void;
  onOpenVk: () => void;
  onOpenDiscord: () => void;
  onOpenDonate: () => void;
  onExit: () => void;
};

function versionsMatch(local: string, remote: string): boolean {
  const normalize = (value: string) => value.trim().toLowerCase().replace(/^(v)/, '');
  const a = normalize(local);
  const b = normalize(remote);
  if (a === b) return true;
  // Catalog may say 0.1.0-alpha while the published manifest uses 0.1.0.
  const stripChannel = (value: string) => value.replace(/[-+](alpha|beta|rc|snapshot)(\.\d+)?$/i, '');
  return stripChannel(a) === stripChannel(b);
}

function isIndustrialPack(pack: Modpack): boolean {
  const slug = pack.slug.toLowerCase();
  const category = (pack.category || '').toLowerCase();
  return slug === 'industrial' || slug === 'survival' || category.includes('industrial');
}

export function ModpackView(props: Props) {
  const { pack, installed } = props;
  const release = pack.release;
  const installedCurrent = Boolean(installed && release && versionsMatch(installed.version, release.version));
  const needsUpdate = Boolean(installed && release && !versionsMatch(installed.version, release.version));
  const canPlay = Boolean(installed && release);
  const joinAddress = pack.server.port === 25565 ? pack.server.host : `${pack.server.host}:${pack.server.port}`;
  const onlinePercent = pack.server.max_players > 0 ? Math.min(100, pack.server.players / pack.server.max_players * 100) : 0;
  const industrial = isIndustrialPack(pack);
  // Dedicated Industrial art stays local — catalog image_url must not override pack theme.
  const heroImage = industrial ? industrialHero : (pack.image_url || '');

  return <div>
    <section
      className="modpack-hero"
      style={heroImage ? { '--pack-image': `url(${heroImage})` } as React.CSSProperties : undefined}
    >
      <div className="modpack-hero-overlay" />
      <div className="modpack-hero-content">
        <span className="category-label">{pack.category || (industrial ? 'Industrial Forge' : 'Сервер DeepWorld')}</span>
        <h1>{pack.name}</h1>
        <p>{pack.tagline || pack.description}</p>
        <div className="modpack-tags">
          <span>Minecraft {pack.minecraft}</span>
          <span>{pack.loader} {pack.loader_version}</span>
          <span>{pack.mod_count} модов</span>
          <span>{pack.ram_recommended} ГБ RAM</span>
        </div>
      </div>
      <article className="server-online-card">
        <header><span className={`server-status-dot large ${pack.server.status}`} /><strong>{statusLabel(pack.server.status)}</strong><em>{pack.server.latency_ms ? `${pack.server.latency_ms} мс` : ''}</em></header>
        <div className="server-online-value"><strong>{pack.server.players}</strong><span>/ {pack.server.max_players}</span></div>
        <p>игроков сейчас</p>
        <div className="server-online-progress"><i style={{ width: `${onlinePercent}%` }} /></div>
        <small>{pack.server.message || `${pack.server.host}:${pack.server.port}`}</small>
      </article>
    </section>

    <section className="modpack-actions-card">
      <div className="release-summary">
        <span>Текущая версия клиента</span>
        <strong>{release?.version || 'Не опубликована'}</strong>
        <small>{release ? `${formatBytes(release.total_size)} · ${release.total_files} файлов · ${formatDate(release.published_at)}` : 'Клиент сервера ещё не опубликован'}</small>
      </div>
      <div className="installation-state">
        {installedCurrent && <span className="state-good">✓ Клиент установлен</span>}
        {needsUpdate && <span className="state-warning">↑ Доступно обновление {release?.version} (сейчас {installed?.version})</span>}
        {installed && !release && <span className="state-good">✓ Клиент установлен локально</span>}
        {!installed && <span className="state-muted">Клиент не установлен</span>}
        {!props.javaReady && <span className="state-warning">Java будет установлена автоматически</span>}
      </div>
      <div className="launcher-quick-actions">
        <button className="play-button launch-button" type="button" onClick={props.onPlay} disabled={props.busy || !canPlay || props.running}>
          <span>▶</span>
          <strong>Начать игру</strong>
          <small>Автоподключение к {joinAddress}</small>
        </button>
        <div className="social-action-row">
          <button className="secondary-button social-button" type="button" onClick={props.onOpenVk}>VK</button>
          <button className="secondary-button social-button" type="button" onClick={props.onOpenDiscord}>Discord</button>
          <button className="secondary-button donate-button" type="button" onClick={props.onOpenDonate}>Донат</button>
          <button className="danger-ghost social-button" type="button" onClick={props.onExit}>Выход</button>
        </div>
      </div>
      <div className="modpack-action-buttons utility-actions">
        {installed && <button className="secondary-button compact" type="button" onClick={props.onOpenFolder}>Папка</button>}
        {installed && <button className="secondary-button compact" type="button" onClick={props.onRepair} disabled={props.busy}>Проверить</button>}
        {installed && <button className="danger-ghost compact" type="button" onClick={props.onRemove} disabled={props.busy || props.running}>Удалить</button>}
        {!installedCurrent && <button className="secondary-button" type="button" onClick={props.onInstall} disabled={props.busy || !release}>{needsUpdate ? 'Обновить клиент' : 'Установить клиент'}</button>}
        {props.running
          ? <button className="stop-button" type="button" onClick={props.onStop}>Остановить игру</button>
          : null}
      </div>
    </section>

    <div className="launcher-content-grid">
      <section className="launcher-panel changelog-panel">
        <header><div><span className="eyebrow">Клиент {release?.version || '—'}</span><h2>Последнее обновление</h2></div><time>{formatDate(release?.published_at)}</time></header>
        <div className="changelog-text">{release?.changelog || 'Описание изменений появится после публикации версии.'}</div>
      </section>
      <section className="launcher-panel requirements-panel">
        <header><div><span className="eyebrow">Системные требования</span><h2>Для комфортной игры</h2></div></header>
        <div className="requirement-list">
          <article><span>Java</span><strong>{release?.java_major || 21}</strong><small>устанавливается автоматически</small></article>
          <article><span>Память</span><strong>{pack.ram_recommended} ГБ</strong><small>минимум {pack.ram_min} ГБ</small></article>
          <article><span>Загрузчик</span><strong>{pack.loader}</strong><small>{pack.loader_version}</small></article>
        </div>
      </section>
    </div>
  </div>;
}
