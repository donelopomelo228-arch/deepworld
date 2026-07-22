export function formatBytes(value: number): string {
  if (!Number.isFinite(value) || value <= 0) return '0 Б';
  const units = ['Б', 'КБ', 'МБ', 'ГБ', 'ТБ'];
  let size = value;
  let index = 0;
  while (size >= 1024 && index < units.length - 1) {
    size /= 1024;
    index += 1;
  }
  const digits = index >= 2 ? 1 : 0;
  return `${size.toFixed(digits)} ${units[index]}`;
}

export function formatSpeed(value: number): string {
  return value > 0 ? `${formatBytes(value)}/с` : '—';
}

export function formatEta(value: number | null): string {
  if (value === null || !Number.isFinite(value) || value < 0) return '—';
  if (value < 60) return `${Math.ceil(value)} сек`;
  const minutes = Math.floor(value / 60);
  const seconds = Math.ceil(value % 60);
  return `${minutes} мин ${seconds} сек`;
}

export function formatDate(value?: string): string {
  if (!value) return '—';
  const date = new Date(value);
  return Number.isNaN(date.getTime()) ? value : date.toLocaleDateString('ru-RU', {
    day: '2-digit', month: 'long', year: 'numeric',
  });
}

export function statusLabel(status: string): string {
  const labels: Record<string, string> = {
    online: 'Онлайн',
    maintenance: 'Техработы',
    development: 'В разработке',
    planned: 'Запланирован',
    starting: 'Запускается',
    offline: 'Недоступен',
  };
  return labels[status] || 'Недоступен';
}

export function safeError(error: unknown, fallback = 'Произошла ошибка.'): string {
  return error instanceof Error ? error.message : typeof error === 'string' ? error : fallback;
}

export function memoryLabel(memoryMb: number): string {
  return `${(memoryMb / 1024).toFixed(memoryMb % 1024 === 0 ? 0 : 1)} ГБ`;
}
