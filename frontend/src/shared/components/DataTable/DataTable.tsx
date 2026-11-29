import type { ReactNode } from 'react';
import styles from './DataTable.module.css';

export interface Column<T> {
  header: string;
  render: (row: T) => ReactNode;
  width?: string;
}

interface DataTableProps<T> {
  columns: Column<T>[];
  rows: T[];
  rowKey: (row: T) => string | number;
  emptyText: string;
  highlightedKey?: string | number | null;
  rowId?: (row: T) => string;
}

/** Table driven by a column definition, so pages describe *what* to show, not the markup. */
export function DataTable<T>({ columns, rows, rowKey, emptyText, highlightedKey, rowId }: DataTableProps<T>) {
  return (
    <div className={styles.wrap}>
      <table className={styles.table}>
        <thead>
          <tr>
            {columns.map((column) => (
              <th key={column.header} style={{ width: column.width }}>{column.header}</th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rows.length === 0 ? (
            <tr>
              <td colSpan={columns.length}><div className={styles.empty}>{emptyText}</div></td>
            </tr>
          ) : (
            rows.map((row) => (
              <tr
                key={rowKey(row)}
                id={rowId?.(row)}
                className={highlightedKey === rowKey(row) ? styles.highlight : undefined}
              >
                {columns.map((column) => <td key={column.header}>{column.render(row)}</td>)}
              </tr>
            ))
          )}
        </tbody>
      </table>
    </div>
  );
}
