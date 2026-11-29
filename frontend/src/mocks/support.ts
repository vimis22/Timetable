/** Helpers shared by the mock handlers (session, auth checks, errors). */
import { ApiError } from '@/shared/api/http';
import type { Role } from '@/shared/types';
import { db, type UserRow } from './db';


const SESSION_KEY = 'mock-session-user';

export const session = {
  get: (): UserRow | null => db.users.find((u) => u.id === Number(sessionStorage.getItem(SESSION_KEY))) ?? null,
  set: (user: UserRow | null) =>
    user ? sessionStorage.setItem(SESSION_KEY, String(user.id)) : sessionStorage.removeItem(SESSION_KEY),
};

/** Throws 401/403 like the backend's AuthFilter would. */
export function requireRole(role: Role): UserRow {
  const user = session.get();
  if (!user) throw new ApiError(401, 'Please log in.');
  if (user.role !== role) throw new ApiError(403, 'You do not have access to this page.');
  return user;
}

export function fail(status: number, message: string): never {
  throw new ApiError(status, message);
}
