import type { LauncherRelease } from '../types';
import { formatBytes, formatDate } from '../utils';

type Props = { release: LauncherRelease; busy: boolean; progress: number; onClose: () => void; onInstall: () => void };
export function UpdateModal({ release, busy, progress, onClose, onInstall }: Props) {
  return <div className="modal-layer">
    <section className="update-window">
      <span className="update-icon">↑</span>
      <span className="eyebrow">Обновление лаунчера</span>
      <h2>{release.title || `DeepWorld Launcher ${release.version}`}</h2>
      <p>{release.changelog || 'Доступна новая версия лаунчера.'}</p>
      <div className="update-details"><span>Версия {release.version}</span><span>{formatBytes(release.size)}</span><span>{formatDate(release.published_at)}</span></div>
      {busy && <div className="progress-track"><i style={{ width: `${progress}%` }}/></div>}
      <footer>
        {!release.mandatory && <button onClick={onClose} disabled={busy}>Позже</button>}
        <button className="primary-button compact" onClick={onInstall} disabled={busy}>{busy ? `Загружаем ${Math.round(progress)}%` : 'Скачать и установить'}</button>
      </footer>
    </section>
  </div>;
}
