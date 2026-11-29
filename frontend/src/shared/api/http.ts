/**
 * The single place that talks HTTP. Feature api.ts files call these helpers
 * and never use fetch() directly.
 */

export class ApiError extends Error {
  constructor(public readonly status: number, message: string) {
    super(message);
  }
}

export interface ApiRequest {
  method: 'GET' | 'POST' | 'PUT' | 'DELETE';
  path: string;
  query?: Record<string, string | number | boolean | undefined>;
  body?: unknown;
}

const USE_MOCKS = import.meta.env.VITE_USE_MOCKS === 'true';

async function send<T>(request: ApiRequest): Promise<T> {
  if (USE_MOCKS) {
    const { mockTransport } = await import('@/mocks/mockServer');
    return mockTransport<T>(request);
  }
  return fetchTransport<T>(request);
}

async function fetchTransport<T>({ method, path, query, body }: ApiRequest): Promise<T> {
  const response = await fetch(withQuery(path, query), {
    method,
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      ...(body !== undefined && { 'Content-Type': 'application/json' }),
      ...(method !== 'GET' && { 'X-CSRF-Token': readCookie('csrf_token') }),
    },
    body: body === undefined ? undefined : JSON.stringify(body),
  });

  const data = response.status === 204 ? null : await response.json().catch(() => null);
  if (!response.ok) {
    throw new ApiError(response.status, data?.message ?? `Request failed (${response.status})`);
  }
  return data as T;
}

function withQuery(path: string, query: ApiRequest['query']): string {
  const params = new URLSearchParams();
  Object.entries(query ?? {}).forEach(([key, value]) => {
    if (value !== undefined) params.set(key, String(value));
  });
  const qs = params.toString();
  return qs ? `${path}?${qs}` : path;
}

function readCookie(name: string): string {
  return document.cookie.split('; ').find((c) => c.startsWith(`${name}=`))?.split('=')[1] ?? '';
}

export const http = {
  get: <T>(path: string, query?: ApiRequest['query']) => send<T>({ method: 'GET', path, query }),
  post: <T>(path: string, body?: unknown) => send<T>({ method: 'POST', path, body }),
  put: <T>(path: string, body?: unknown) => send<T>({ method: 'PUT', path, body }),
  delete: <T>(path: string) => send<T>({ method: 'DELETE', path }),
};
