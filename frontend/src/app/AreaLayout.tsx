import { useMemo } from 'react';
import { Outlet, useNavigate } from 'react-router-dom';
import { AppShell } from '@/shared/components';
import type { Area } from '@/shared/feature';
import { useAuth } from '@/features/user';
import { AREAS } from './areas';
import { navItemsFor } from './routes';

/** Sidebar + page frame for one area. The current page renders in <Outlet />. */
export function AreaLayout({ area }: { area: Area }) {
  const { logout } = useAuth();
  const navigate = useNavigate();
  const navItems = useMemo(() => navItemsFor(area), [area]);
  const { theme, brand, brandSubtitle } = AREAS[area];

  const handleLogout = async () => {
    await logout();
    navigate('/login', { replace: true });
  };

  return (
    <AppShell theme={theme} brand={brand} brandSubtitle={brandSubtitle} navItems={navItems} onLogout={handleLogout}>
      <Outlet />
    </AppShell>
  );
}
