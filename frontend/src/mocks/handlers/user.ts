import type { CurrentUser } from '@/shared/types';
import { db, type UserRow } from '../db';
import type { MockRoute } from '../mockServer';
import { fail, requireRole, session } from '../support';

const toCurrentUser = (u: UserRow): CurrentUser => ({ id: u.id, username: u.username, fullName: u.fullName, role: u.role });

export const userRoutes: MockRoute[] = [
  {
    method: 'POST', path: '/api/user/login',
    handle: ({ body }) => {
      const user = db.users.find((u) => u.username === body.username && u.password === body.password);
      if (!user) fail(401, 'Invalid username or password.');
      session.set(user);
      return toCurrentUser(user);
    },
  },
  { method: 'POST', path: '/api/user/logout', handle: () => session.set(null) },
  {
    method: 'GET', path: '/api/user/me',
    handle: () => {
      const user = session.get();
      return user ? toCurrentUser(user) : null;
    },
  },
  {
    method: 'GET', path: '/api/user/users',
    handle: ({ query }) => {
      requireRole('ADMIN');
      return db.users
        .filter((u) => u.role === query.role)
        .sort((a, b) => a.fullName.localeCompare(b.fullName))
        .map((u) => ({ id: u.id, username: u.username, fullName: u.fullName, email: u.email }));
    },
  },
];
