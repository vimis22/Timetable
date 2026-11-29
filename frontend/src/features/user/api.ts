import { http } from '@/shared/api/http';
import type { Credentials, CurrentUser, Role, UserSummary } from './types';

/** Endpoints of the backend "user" module (/api/user/...). */
export const userApi = {
  login: (credentials: Credentials) => http.post<CurrentUser>('/api/user/login', credentials),
  logout: () => http.post<void>('/api/user/logout'),
  me: () => http.get<CurrentUser | null>('/api/user/me'),
  listByRole: (role: Role) => http.get<UserSummary[]>('/api/user/users', { role }),
};
