import { useEffect, useRef, useState } from 'react';
import { openUrl } from '@tauri-apps/plugin-opener';
import type { InstalledEntry, Modpack, NewsItem } from '../types';
import { formatBytes, formatDate } from '../utils';
import industrialHero from '../assets/industrial-hero.jpg';

const SOCIAL_LINKS = {
  vk: 'https://vk.com/deepworldsite',
  discord: 'https://discord.gg/vY74HJS2Sw',
  donate: 'https://deepworld.site/pages/donate.php',
} as const;

function packPreview(pack: Modpack): string | null {
  const slug = pack.slug.toLowerCase();
  if (slug === 'industrial' || slug === 'survival') return industrialHero;
  return pack.image_url || null;
}

type Props = {
  pack: Modpack;
  installed?: InstalledEntry;
  busy: boolean;
  running: boolean;
  javaReady: boolean;
  news?: NewsItem[];
  onInstall: () => void;
  onRepair: () => void;
  onRemove: () => void;
  onPlay: () => void;
  onStop: () => void;
  onOpenFolder: () => void;
};

function versionsMatch(local: string, remote: string): boolean {
  const normalize = (value: string) => value.trim().toLowerCase().replace(/^(v)/, '');
  const a = normalize(local);
  const b = normalize(remote);
  if (a === b) return true;
  const stripChannel = (value: string) => value.replace(/[-+](alpha|beta|rc|snapshot)(\.\d+)?$/i, '');
  return stripChannel(a) === stripChannel(b);
}

function formatLastPlayed(value?: string): string | null {
  if (!value || !value.trim()) return null;
  const raw = value.trim();
  let date: Date;
  if (/^\d{10,13}$/.test(raw)) {
    const num = Number(raw);
    date = new Date(raw.length <= 10 ? num * 1000 : num);
  } else {
    date = new Date(raw);
  }
  if (Number.isNaN(date.getTime())) return null;
  return date.toLocaleString('ru-RU', {
    day: '2-digit',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
  });
}

export function ModpackView(props: Props) {
  const { pack, installed } = props;
  const release = pack.release;
  const installedCurrent = Boolean(installed && release && versionsMatch(installed.version, release.version));
  const needsUpdate = Boolean(installed && release && !versionsMatch(installed.version, release.version));
  const canPlay = Boolean(installed && release);
  const lastPlayed = formatLastPlayed(installed?.last_played_at);
  const shortName = pack.name.replace(/^DeepWorld\s*/i, '');
  const preview = packPreview(pack);
  const news = props.news || [];
  const [toolsOpen, setToolsOpen] = useState(false);
  const toolsRef = useRef<HTMLDivElement | null>(null);

  useEffect(() => {
    if (!toolsOpen) return;
    const onPointerDown = (event: PointerEvent) => {
      if (!toolsRef.current?.contains(event.target as Node)) setToolsOpen(false);
    };
    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') setToolsOpen(false);
    };
    window.addEventListener('pointerdown', onPointerDown);
    window.addEventListener('keydown', onKeyDown);
    return () => {
      window.removeEventListener('pointerdown', onPointerDown);
      window.removeEventListener('keydown', onKeyDown);
    };
  }, [toolsOpen]);

  useEffect(() => {
    setToolsOpen(false);
  }, [pack.slug]);

  let statusText = 'Клиент не установлен';
  let statusClass = 'state-muted';
  if (installedCurrent) {
    statusText = 'Клиент установлен';
    statusClass = 'state-good';
  } else if (needsUpdate) {
    statusText = `Доступно обновление ${release?.version}`;
    statusClass = 'state-warning';
  } else if (installed && !release) {
    statusText = 'Клиент установлен локально';
    statusClass = 'state-good';
  }

  const modeLabel = pack.category || pack.loader;
  const specItems = [
    `${pack.mod_count} модов`,
    `Java ${release?.java_major || 17}`,
    `${pack.ram_recommended} ГБ RAM`,
    release ? formatBytes(release.total_size) : null,
  ].filter(Boolean) as string[];

  return <div className="modpack-view">
    <div className="modpack-scroll">
      <header className="pack-heading">
        <div>
          <h1>{shortName}</h1>
          <p className={`pack-status-line ${statusClass}`}>{statusText}</p>
        </div>
        {release && (
          <button
            type="button"
            className="pack-update-link"
            onClick={() => void openUrl('https://deepworld.site/pages/servers.php')}
            title={release.changelog || 'Открыть страницу серверов'}
          >
            Последнее обновление
            <span aria-hidden>↗</span>
          </button>
        )}
      </header>

      <section className="pack-info-grid">
        <article>
          <span className="pack-info-icon" aria-hidden>▣</span>
          <div>
            <small>Версия</small>
            <strong>{pack.minecraft}</strong>
          </div>
        </article>
        <article>
          <span className="pack-info-icon" aria-hidden>⚔</span>
          <div>
            <small>Режим</small>
            <strong>{modeLabel}</strong>
          </div>
        </article>
        <article>
          <span className="pack-info-icon" aria-hidden>◷</span>
          <div>
            <small>Онлайн</small>
            <strong>
              <i className={`server-status-dot ${pack.server.status}`} />
              {pack.server.players}/{pack.server.max_players}
            </strong>
          </div>
        </article>
      </section>

      <div className={`pack-stage${preview ? ' has-preview' : ''}`}>
        <div className="pack-main">
          <section className="pack-card pack-desc">
            <h2>Описание сервера</h2>
            <p>{pack.description || pack.tagline || 'Описание появится после публикации сервера.'}</p>
            <ul className="spec-list">
              {specItems.map((item) => <li key={item}>{item}</li>)}
            </ul>
          </section>

          {(release?.changelog || news.length > 0) && (
            <section className="pack-card pack-specs">
              {release?.changelog && (
                <div className="pack-changelog">
                  <strong>Изменения · {formatDate(release.published_at)}</strong>
                  <p>{release.changelog}</p>
                </div>
              )}
              {news.length > 0 && (
                <div className={`news-inline${release?.changelog ? ' spaced' : ''}`}>
                  <header>
                    <h2>Новости</h2>
                    <button type="button" onClick={() => void openUrl('https://deepworld.site/pages/news.php')}>Все →</button>
                  </header>
                  <div>
                    {news.slice(0, 2).map((item) => (
                      <article key={item.id}>
                        <time>{new Date(item.published_at).toLocaleDateString('ru-RU')}</time>
                        <strong>{item.title}</strong>
                      </article>
                    ))}
                  </div>
                </div>
              )}
            </section>
          )}
        </div>

        {preview && (
          <aside className="pack-aside">
            <figure className="pack-preview">
              <img src={preview} alt="" />
            </figure>
          </aside>
        )}
      </div>
    </div>

    <footer className="modpack-dock">
      <div className="dock-choice">
        <span className="dock-choice-icon" aria-hidden>◈</span>
        <div>
          <strong>Ваш выбор: {shortName}</strong>
          <small>
            {lastPlayed ? `Последний заход · ${lastPlayed}` : statusText}
            {!props.javaReady ? ' · Java установится автоматически' : ''}
          </small>
        </div>
        {installed && (
          <div className={`dock-tools${toolsOpen ? ' open' : ''}`} ref={toolsRef}>
            <button
              type="button"
              className="dock-tools-toggle"
              aria-expanded={toolsOpen}
              aria-haspopup="menu"
              title="Управление клиентом"
              onClick={() => setToolsOpen((open) => !open)}
            >
              ⚙
            </button>
            {toolsOpen && (
              <div className="dock-tools-menu" role="menu">
                <button type="button" role="menuitem" onClick={() => { setToolsOpen(false); props.onOpenFolder(); }} disabled={props.busy}>
                  Папка
                </button>
                <button type="button" role="menuitem" onClick={() => { setToolsOpen(false); props.onRepair(); }} disabled={props.busy}>
                  Проверить
                </button>
                <button type="button" role="menuitem" className="danger" onClick={() => { setToolsOpen(false); props.onRemove(); }} disabled={props.busy || props.running}>
                  Удалить
                </button>
              </div>
            )}
          </div>
        )}
      </div>

      <div className="dock-actions">
        <div className="social-compact" aria-label="Сообщества DeepWorld">
          <button type="button" onClick={() => void openUrl(SOCIAL_LINKS.vk)} title="VK">VK</button>
          <button type="button" onClick={() => void openUrl(SOCIAL_LINKS.discord)} title="Discord">Discord</button>
          <button type="button" className="donate" onClick={() => void openUrl(SOCIAL_LINKS.donate)} title="Магазин и диплики">Магазин</button>
        </div>
        {props.running ? (
          <button className="stop-button dock-play" type="button" onClick={props.onStop}>Остановить</button>
        ) : !installed && release ? (
          <button className="play-button dock-play" type="button" onClick={props.onInstall} disabled={props.busy}>
            Установить
          </button>
        ) : (
          <>
            {needsUpdate && (
              <button className="secondary-button compact" type="button" onClick={props.onInstall} disabled={props.busy}>
                Обновить
              </button>
            )}
            <button className="play-button dock-play" type="button" onClick={props.onPlay} disabled={props.busy || !canPlay}>
              Играть
            </button>
          </>
        )}
      </div>
    </footer>
  </div>;
}
