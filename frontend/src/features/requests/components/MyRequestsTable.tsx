import { DataTable, type Column } from '@/shared/components';
import { formatDateTime } from '@/shared/lib/format';
import type { ChangeRequest } from '../types';
import { RequestStatusBadge } from './RequestStatusBadge';
import styles from './MyRequestsTable.module.css';

const columns: Column<ChangeRequest>[] = [
  {
    header: 'Course',
    render: (r) => (
      <>
        <strong>{r.course.code}</strong>
        <span className={styles.sub}>{r.course.name}</span>
      </>
    ),
  },
  { header: 'Semester', render: (r) => r.course.semester },
  { header: 'Request Type', render: (r) => r.type },
  { header: 'Reason', render: (r) => <span className={styles.preWrap}>{r.reason}</span> },
  { header: 'Status', render: (r) => <RequestStatusBadge status={r.status} /> },
  {
    header: 'Admin Response',
    render: (r) => r.adminResponse
      ? <span className={styles.preWrap}>{r.adminResponse}</span>
      : <span className="muted">No response yet</span>,
  },
  { header: 'Submitted', render: (r) => formatDateTime(r.submittedAt) },
];

export function MyRequestsTable({ requests }: { requests: ChangeRequest[] }) {
  return (
    <DataTable columns={columns} rows={requests} rowKey={(r) => r.id}
               emptyText="You have not submitted any change requests yet." />
  );
}
