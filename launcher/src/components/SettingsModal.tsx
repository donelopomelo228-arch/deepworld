import { useMemo, useState } from 'react';
import type { JavaStatus, LauncherSettings, SystemInfo } from '../types';
import { memoryLabel } from '../utils';

type Props = {
  settings: LauncherSettings;
  system: SystemInfo | null;
  javaStatus: JavaStatus | null;
  onChange: (settings: LauncherSettings) => void;
  onClose: () => void;
  onSave: () => void;
  onCheckJava: () => void;
  onOpenGameRoot: () => void;
};

export function SettingsModal(props: Props) {
  const [tab, setTab] = useState<'general' | 'java' | 'downloads'>('general');
  const maxMemory = useMemo(() => Math.max(4096, Math.floor((props.system?.total_memory_mb || 32768) * .8 / 512) * 512), [props.system]);
  const patch = (value: Partial<LauncherSettings>) => props.onChange({ ...props.settings, ...value });
  return <div className="modal-layer" onMouseDown={props.onClose}>
    <section className="settings-window" onMouseDown={(event) => event.stopPropagation()}>
      <header><div><span className="eyebrow">Локальная конфигурация</span><h2>Настройки лаунчера</h2></div><button type="button" onClick={props.onClose}>×</button></header>
      <div className="settings-layout">
        <nav>
          <button className={tab === 'general' ? 'active' : ''} onClick={() => setTab('general')}>Основные</button>
          <button className={tab === 'java' ? 'active' : ''} onClick={() => setTab('java')}>Java и память</button>
          <button className={tab === 'downloads' ? 'active' : ''} onClick={() => setTab('downloads')}>Загрузки</button>
        </nav>
        <div className="settings-content">
          {tab === 'general' && <>
            <label><span>Канал клиентов серверов</span><select value={props.settings.channel} onChange={(event) => patch({ channel: event.target.value as LauncherSettings['channel'] })}><option value="stable">Stable — рекомендуется</option><option value="beta">Beta — тестовые версии</option><option value="alpha">Alpha — разработка</option></select></label>
            <label><span>Папка клиентов</span><div className="input-action"><input value={props.settings.game_root} onChange={(event) => patch({ game_root: event.target.value })} placeholder="Автоматический каталог" /><button onClick={props.onOpenGameRoot} type="button">Открыть</button></div></label>
            <div className="switch-list">
              <label className="switch-row"><input type="checkbox" checked={props.settings.auto_update} onChange={(event) => patch({ auto_update: event.target.checked })}/><span><strong>Проверять обновления лаунчера</strong><small>Показывать новую версию при запуске</small></span></label>
              <label className="switch-row"><input type="checkbox" checked={props.settings.auto_repair} onChange={(event) => patch({ auto_repair: event.target.checked })}/><span><strong>Проверять клиент перед запуском</strong><small>Повреждённые файлы будут восстановлены</small></span></label>
              <label className="switch-row"><input type="checkbox" checked={props.settings.minimize_on_launch} onChange={(event) => patch({ minimize_on_launch: event.target.checked })}/><span><strong>Скрывать лаунчер после запуска</strong><small>Окно вернётся после закрытия Minecraft</small></span></label>
              <label className="switch-row"><input type="checkbox" checked={props.settings.show_game_console} onChange={(event) => patch({ show_game_console: event.target.checked })}/><span><strong>Показывать игровой журнал</strong><small>Полезно для диагностики модов</small></span></label>
            </div>
          </>}
          {tab === 'java' && <>
            <div className={`java-status-card ${props.javaStatus?.compatible ? 'good' : 'warning'}`}>
              <span>{props.javaStatus?.compatible ? '✓' : '!'}</span><div><strong>{props.javaStatus?.compatible ? 'Java готова' : 'Java будет подготовлена автоматически'}</strong><small>{props.javaStatus?.version || 'Состояние ещё не проверено'}{props.javaStatus?.path ? ` · ${props.javaStatus.path}` : ''}</small></div><button type="button" onClick={props.onCheckJava}>Проверить</button>
            </div>
            <label><span>Оперативная память: <strong>{memoryLabel(props.settings.memory_mb)}</strong></span><input type="range" min="2048" max={maxMemory} step="512" value={Math.min(props.settings.memory_mb, maxMemory)} onChange={(event) => patch({ memory_mb: Number(event.target.value) })}/><small>Всего в системе: {memoryLabel(props.system?.total_memory_mb || 0)}. Не рекомендуется выделять больше 80%.</small></label>
            <label><span>Собственная Java (необязательно)</span><input value={props.settings.java_path} onChange={(event) => patch({ java_path: event.target.value })} placeholder="Оставьте пустым для автоматической Java"/><small>Лаунчер сам скачает нужную Java из манифеста сборки.</small></label>
          </>}
          {tab === 'downloads' && <>
            <label><span>Параллельные загрузки: <strong>{props.settings.download_threads}</strong></span><input type="range" min="1" max="16" step="1" value={props.settings.download_threads} onChange={(event) => patch({ download_threads: Number(event.target.value) })}/><small>6–12 быстрее на SSD. Для слабого диска или интернета — 2–4.</small></label>
            <label><span>Ограничение скорости, Мбит/с</span><input type="number" min="0" max="1000" value={props.settings.download_limit_mbps} onChange={(event) => patch({ download_limit_mbps: Number(event.target.value) })}/><small>0 — без ограничения.</small></label>
            <div className="system-info-grid">
              <article><span>Система</span><strong>{props.system?.os_name || '—'} {props.system?.os_version || ''}</strong></article>
              <article><span>Архитектура</span><strong>{props.system?.architecture || '—'}</strong></article>
              <article><span>Свободная RAM</span><strong>{memoryLabel(props.system?.available_memory_mb || 0)}</strong></article>
            </div>
          </>}
        </div>
      </div>
      <footer><button type="button" onClick={props.onClose}>Отмена</button><button className="primary-button compact" type="button" onClick={props.onSave}>Сохранить настройки</button></footer>
    </section>
  </div>;
}
