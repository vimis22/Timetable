import type { ReactNode } from 'react';
import styles from './Field.module.css';

interface FieldProps {
  label: ReactNode;
  htmlFor?: string;
  hint?: ReactNode;
  required?: boolean;
  fullWidth?: boolean;
  children: ReactNode;
}

/** Label + control + optional hint. The control itself is passed as children. */
export function Field({ label, htmlFor, hint, required, fullWidth, children }: FieldProps) {
  return (
    <div className={`${styles.field} ${fullWidth ? styles.full : ''}`}>
      <label className={styles.label} htmlFor={htmlFor}>
        {label}
        {required && <span className={styles.required}> *</span>}
      </label>
      {children}
      {hint && <div className={styles.hint}>{hint}</div>}
    </div>
  );
}

/** Two-column grid of Fields that collapses to one column on small screens. */
export function FieldGrid({ children }: { children: ReactNode }) {
  return <div className={styles.grid}>{children}</div>;
}
