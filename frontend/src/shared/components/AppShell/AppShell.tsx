import type { ReactNode } from 'react';
import { Sidebar, type NavItem } from './Sidebar';
import styles from './AppShell.module.css';

export type Theme = 'admin' | 'planner' | 'lecturer';

interface AppShellProps {
  theme: Theme;
  brand: string;
  brandSubtitle?: string;
  navItems: NavItem[];
  onLogout: () => void;
  children: ReactNode;
}

/** Page frame: sidebar on the left, page content on the right. */
export function AppShell({ theme, brand, brandSubtitle, navItems, onLogout, children }: AppShellProps) {
  return (
    <div className={styles.shell} data-theme={theme}>
      <Sidebar brand={brand} brandSubtitle={brandSubtitle} items={navItems} onLogout={onLogout} />
      <main className={styles.main}>{children}</main>
    </div>
  );
}
