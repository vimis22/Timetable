/**
 * Tiny fake backend used while VITE_USE_MOCKS=true. It answers the same URLs the Java
 * modules will expose, so switching to the real backend needs no change in the features.
 */
import { ApiError, type ApiRequest } from '@/shared/api/http';
import { saveDb } from './db';
import { allocationRoutes } from './handlers/allocation';
import { courseRoutes } from './handlers/course';
import { requestsRoutes } from './handlers/requests';
import { userRoutes } from './handlers/user';

export interface MockContext {
  query: Record<string, string>;
  params: Record<string, string>;
  body: any;
}

export interface MockRoute {
  method: ApiRequest['method'];
  path: string; // may contain :params, e.g. /api/course/courses/:id
  handle: (ctx: MockContext) => unknown;
}

const routes: MockRoute[] = [...userRoutes, ...courseRoutes, ...requestsRoutes, ...allocationRoutes];

export async function mockTransport<T>(request: ApiRequest): Promise<T> {
  await new Promise((resolve) => setTimeout(resolve, 150)); // feels like a network call

  for (const route of routes) {
    const params = route.method === request.method ? matchPath(route.path, request.path) : null;
    if (!params) continue;
    const query = Object.fromEntries(
      Object.entries(request.query ?? {}).filter(([, v]) => v !== undefined).map(([k, v]) => [k, String(v)]),
    );
    const result = route.handle({ query, params, body: request.body ?? {} });
    if (request.method !== 'GET') saveDb();
    return structuredClone(result ?? null) as T;
  }
  throw new ApiError(404, `Mock backend has no route for ${request.method} ${request.path}`);
}

function matchPath(pattern: string, path: string): Record<string, string> | null {
  const patternParts = pattern.split('/');
  const pathParts = path.split('/');
  if (patternParts.length !== pathParts.length) return null;
  const params: Record<string, string> = {};
  for (let i = 0; i < patternParts.length; i++) {
    if (patternParts[i].startsWith(':')) params[patternParts[i].slice(1)] = decodeURIComponent(pathParts[i]);
    else if (patternParts[i] !== pathParts[i]) return null;
  }
  return params;
}
