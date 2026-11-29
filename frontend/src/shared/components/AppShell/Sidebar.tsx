import { NavLink } from 'react-router-dom';
import styles from './AppShell.module.css';

export interface NavItem {
  to: string;
  label: string;
  icon?: string;
  /** Only active on an exact match (used for dashboard routes like "/admin"). */
  end?: boolean;
}

interface SidebarProps {
  brand: string;
  brandSubtitle?: string;
  items: NavItem[];
  onLogout: () => void;
}

export function Sidebar({ brand, brandSubtitle, items, onLogout }: SidebarProps) {
  const linkClass = ({ isActive }: { isActive: boolean }) =>
    `${styles.nav} ${isActive ? styles.active : ''}`;

  return (
    <aside className={styles.sidebar}>
      <div className={styles.brand}>
        {brand}
        {brandSubtitle && <small className={styles.brandSubtitle}>{brandSubtitle}</small>}
      </div>
      <nav>
        {items.map((item) => (
          <NavLink key={item.to} to={item.to} end={item.end} className={linkClass}>
            {item.icon && <span className={styles.icon} aria-hidden="true">{item.icon}</span>}
            {item.label}
          </NavLink>
        ))}
      </nav>
      <button type="button" className={`${styles.nav} ${styles.logout}`} onClick={onLogout}>
        <span className={styles.icon} aria-hidden="true">⇥</span>
        Logout
      </button>
    </aside>
  );
}
