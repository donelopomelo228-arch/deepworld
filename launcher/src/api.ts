import { invoke } from '@tauri-apps/api/core';
import type { ApiResult } from './types';

async function request<T>(method: 'GET' | 'POST', path: string, body?: unknown, token?: string): Promise<T> {
  const result = await invoke<ApiResult<T>>('api_request', {
    method,
    path,
    token: token || null,
    body: body ?? null,
  });
  if (result.status < 200 || result.status >= 300 || result.body.success === false) {
    const error = new Error(result.body.message || `Ошибка API: HTTP ${result.status}`);
    Object.assign(error, { code: result.body.code || '', status: result.status });
    throw error;
  }
  return result.body;
}

export function apiGet<T>(path: string, token?: string): Promise<T> {
  return request<T>('GET', path, undefined, token);
}

export function apiPost<T>(path: string, body: unknown, token?: string): Promise<T> {
  return request<T>('POST', path, body, token);
}
