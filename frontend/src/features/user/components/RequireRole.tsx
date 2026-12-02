import type { ReactNode } from 'react';
import { Navigate, useLocation } from 'react-router-dom';
import { useAuth } from '../auth/AuthContext';
import type { Role } from '../types';

interface RequireRoleProps {
  role: Role;
  children: ReactNode;
}

/** Replaces the session/role check at the top of every PHP page. */
export function RequireRole({ role, children }: RequireRoleProps) {
  const { user, checking } = useAuth();
  const location = useLocation();

  if (checking) return null;
  if (!user) return <Navigate to="/login" replace state={{ from: location.pathname }} />;
  if (user.role !== role) return <Navigate to={homePathFor(user.role)} replace />;
  return <>{children}</>;
}

const HOME: Record<Role, string> = { ADMIN: '/admin', PLANNER: '/planner', TEACHER: '/lecturer' };

export function homePathFor(role: Role): string {
  return HOME[role];
}
