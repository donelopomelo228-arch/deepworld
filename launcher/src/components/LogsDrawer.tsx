type Props = { open: boolean; content: string; slug: string; onClose: () => void; onRefresh: () => void; onOpenFolder: () => void; onSendReport: () => void };
export function LogsDrawer(props: Props) {
  if (!props.open) return null;
  return <aside className="logs-drawer">
    <header><div><span className="eyebrow">Диагностика</span><h2>Журнал {props.slug || 'лаунчера'}</h2></div><button onClick={props.onClose}>×</button></header>
    <pre>{props.content || 'Журнал пока пуст.'}</pre>
    <footer><button onClick={props.onOpenFolder}>Открыть папку</button><button onClick={props.onRefresh}>Обновить</button><button className="primary-button compact" onClick={props.onSendReport}>Отправить в поддержку</button></footer>
  </aside>;
}
