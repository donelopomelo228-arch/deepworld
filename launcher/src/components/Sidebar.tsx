import type { InstalledState, Modpack } from '../types';
import { statusLabel } from '../utils';
import logo from '../assets/logo.png';
import industrialIcon from '../assets/industrial-pack-icon.jpg';

const INSTALL_ALIASES: Record<string, string[]> = {
  industrial: ['survival'],
  survival: ['industrial'],
};

function resolveInstalled(installed: InstalledState, slug: string) {
  if (installed[slug]) return installed[slug];
  for (const alias of INSTALL_ALIASES[slug] || []) {
    if (installed[alias]) return installed[alias];
  }
  return undefined;
}

function packThumb(server: Modpack): string | null {
  const slug = server.slug.toLowerCase();
  if (slug === 'industrial' || slug === 'survival') return industrialIcon;
  if (server.image_url) return server.image_url;
  return null;
}

type Props = {
  servers: Modpack[];
  selectedSlug: string;
  installed: InstalledState;
  channel: string;
  onSelect: (slug: string) => void;
  onSettings: () => void;
  onLogs: () => void;
};

export function Sidebar({ servers, selectedSlug, installed, channel, onSelect, onSettings, onLogs }: Props) {
  return <aside className="launcher-sidebar">
    <div className="launcher-brand">
      <img src={logo} alt="" />
      <div><strong>DeepWorld</strong><span>Launcher 1.1.0</span></div>
    </div>
    <div className="sidebar-caption"><span>Серверы</span><em>{channel}</em></div>
    <nav className="modpack-navigation">
      {servers.map((server) => {
        const local = resolveInstalled(installed, server.slug);
        const sameBase = (a: string, b: string) =>
          a.replace(/[-+](alpha|beta|rc).*$/i, '') === b.replace(/[-+](alpha|beta|rc).*$/i, '');
        const update = Boolean(local && server.release && local.version !== server.release.version && !sameBase(local.version, server.release.version));
        const thumb = packThumb(server);
        const shortName = server.name.replace(/^DeepWorld\s*/i, '');
        return <button
          key={server.slug}
          type="button"
          className={server.slug === selectedSlug ? 'active' : ''}
          onClick={() => onSelect(server.slug)}
        >
          {thumb
            ? <img className="pack-nav-thumb" src={thumb} alt="" />
            : <span className="pack-nav-fallback" aria-hidden>{shortName.slice(0, 1)}</span>}
          <span className="pack-navigation-copy">
            <strong>{shortName}</strong>
            <small>{server.minecraft}</small>
          </span>
          <span className="pack-navigation-meta">
            {update ? <b className="update-marker" title="Есть обновление">!</b> : null}
            <span className={`server-status-dot ${server.server.status}`} title={statusLabel(server.server.status)} />
            <em>{server.server.players}</em>
          </span>
        </button>;
      })}
      {!servers.length && <div className="sidebar-empty">Серверы пока не опубликованы.</div>}
    </nav>
    <footer className="sidebar-footer">
      <button type="button" onClick={onSettings}><span>⚙</span> Настройки</button>
      <button type="button" onClick={onLogs}><span>▤</span> Журналы</button>
    </footer>
  </aside>;
}
