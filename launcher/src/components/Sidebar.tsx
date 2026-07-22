import type { InstalledState, Modpack } from '../types';
import { statusLabel } from '../utils';
import logo from '../assets/launcher-icon.png';

type Props = {
  modpacks: Modpack[];
  selectedSlug: string;
  installed: InstalledState;
  channel: string;
  onSelect: (slug: string) => void;
  onSettings: () => void;
  onLogs: () => void;
};

export function Sidebar({ modpacks, selectedSlug, installed, channel, onSelect, onSettings, onLogs }: Props) {
  return <aside className="launcher-sidebar">
    <div className="launcher-brand">
      <img src={logo} alt="" />
      <div><strong>DeepWorld</strong><span>Launcher 1.0.0</span></div>
    </div>
    <div className="sidebar-caption"><span>Модпаки</span><em>{channel}</em></div>
    <nav className="modpack-navigation">
      {modpacks.map((pack) => {
        const local = installed[pack.slug];
        const update = Boolean(local && pack.release && local.version !== pack.release.version);
        return <button key={pack.slug} type="button" className={pack.slug === selectedSlug ? 'active' : ''} onClick={() => onSelect(pack.slug)}>
          <span className={`server-status-dot ${pack.server.status}`} />
          <span className="pack-navigation-copy">
            <strong>{pack.name.replace(/^DeepWorld\s*/i, '')}</strong>
            <small>{pack.minecraft} · {pack.loader}</small>
          </span>
          <span className="pack-navigation-meta">
            {update ? <b className="update-marker">!</b> : local ? <b className="installed-marker">✓</b> : null}
            <em title={statusLabel(pack.server.status)}>{pack.server.players}</em>
          </span>
        </button>;
      })}
      {!modpacks.length && <div className="sidebar-empty">Модпаки пока не опубликованы.</div>}
    </nav>
    <footer className="sidebar-footer">
      <button type="button" onClick={onSettings}><span>⚙</span> Настройки</button>
      <button type="button" onClick={onLogs}><span>▤</span> Журналы</button>
    </footer>
  </aside>;
}
