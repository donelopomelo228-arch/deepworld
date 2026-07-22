import type { InstalledEntry, Modpack } from '../types';
import { formatBytes, formatDate, statusLabel } from '../utils';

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
};

export function ModpackView(props: Props) {
  const { pack, installed } = props;
  const release = pack.release;
  const installedCurrent = Boolean(installed && release && installed.version === release.version);
  const needsUpdate = Boolean(installed && release && installed.version !== release.version);
  const onlinePercent = pack.server.max_players > 0 ? Math.min(100, pack.server.players / pack.server.max_players * 100) : 0;

  return <>
    <section className="modpack-hero" style={pack.image_url ? { '--pack-image': `url(${pack.image_url})` } as React.CSSProperties : undefined}>
      <div className="modpack-hero-overlay" />
      <div className="modpack-hero-content">
        <span className="category-label">{pack.category || 'Модовая сборка'}</span>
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
        <span>Текущая версия</span>
        <strong>{release?.version || 'Не опубликована'}</strong>
        <small>{release ? `${formatBytes(release.total_size)} · ${release.total_files} файлов · ${formatDate(release.published_at)}` : 'Манифест сборки ещё не опубликован'}</small>
      </div>
      <div className="installation-state">
        {installedCurrent && <span className="state-good">✓ Установлена</span>}
        {needsUpdate && <span className="state-warning">↑ Доступно обновление {release?.version}</span>}
        {!installed && <span className="state-muted">Не установлена</span>}
        {!props.javaReady && <span className="state-warning">Java будет установлена автоматически</span>}
      </div>
      <div className="modpack-action-buttons">
        {installed && <button className="secondary-button compact" type="button" onClick={props.onOpenFolder}>Папка</button>}
        {installed && <button className="secondary-button compact" type="button" onClick={props.onRepair} disabled={props.busy}>Проверить</button>}
        {installed && <button className="danger-ghost compact" type="button" onClick={props.onRemove} disabled={props.busy || props.running}>Удалить</button>}
        {!installedCurrent && <button className="secondary-button" type="button" onClick={props.onInstall} disabled={props.busy || !release}>{needsUpdate ? 'Обновить сборку' : 'Установить'}</button>}
        {props.running
          ? <button className="stop-button" type="button" onClick={props.onStop}>Остановить игру</button>
          : <button className="play-button" type="button" onClick={props.onPlay} disabled={props.busy || !release || !installedCurrent}><span>▶</span> Играть</button>}
      </div>
    </section>

    <div className="launcher-content-grid">
      <section className="launcher-panel changelog-panel">
        <header><div><span className="eyebrow">Версия {release?.version || '—'}</span><h2>Последнее обновление</h2></div><time>{formatDate(release?.published_at)}</time></header>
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
  </>;
}
