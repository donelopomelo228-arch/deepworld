import type { InstallProgress } from '../types';
import { formatBytes, formatEta, formatSpeed } from '../utils';

type Props = { progress: InstallProgress; onCancel: () => void };

const phaseNames: Record<string, string> = {
  checking: 'Проверка файлов', runtime: 'Подготовка Java', downloading: 'Загрузка клиента',
  verifying: 'Проверка целостности', cleaning: 'Очистка старых файлов', complete: 'Готово',
};

export function ProgressOverlay({ progress, onCancel }: Props) {
  return <div className="progress-overlay">
    <section className="progress-dialog">
      <div className="progress-orbit"><i style={{ '--progress': `${progress.percent * 3.6}deg` } as React.CSSProperties}><strong>{Math.round(progress.percent)}%</strong></i></div>
      <div className="progress-copy">
        <span className="eyebrow">{phaseNames[progress.phase] || 'Обработка'}</span>
        <h2>{progress.message}</h2>
        <p title={progress.current_file}>{progress.current_file || 'Подготавливаем операцию…'}</p>
        <div className="progress-track"><i style={{ width: `${Math.max(0, Math.min(100, progress.percent))}%` }} /></div>
        <div className="progress-metrics">
          <span><strong>{progress.completed_files}</strong> / {progress.total_files} файлов</span>
          <span>{formatBytes(progress.processed_bytes)} / {formatBytes(progress.total_bytes)}</span>
          <span>{formatSpeed(progress.speed_bytes_per_second)}</span>
          <span>Осталось: {formatEta(progress.eta_seconds)}</span>
        </div>
      </div>
      <button className="cancel-operation" type="button" onClick={onCancel}>Отменить</button>
    </section>
  </div>;
}
