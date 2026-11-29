import type { ReactNode } from 'react';
import { Button, StatusBadge } from '@/shared/components';
import styles from './DashboardCard.module.css';

interface DashboardCardProps {
  title: string;
  description: string;
  /** Leave out to show "Coming soon". */
  action?: { label: string; to: string };
}

export function DashboardCard({ title, description, action }: DashboardCardProps) {
  return (
    <article className={styles.card}>
      <h3 className={styles.title}>{title}</h3>
      <p className={styles.description}>{description}</p>
      {action ? <Button to={action.to}>{action.label}</Button> : <StatusBadge tone="neutral">Coming soon</StatusBadge>}
    </article>
  );
}

export function DashboardGrid({ children }: { children: ReactNode }) {
  return <div className={styles.grid}>{children}</div>;
}
