import { Button, DataTable, StatusBadge, type Column } from '@/shared/components';
import { dayLabel, timeLabel } from '../lib/format';
import type { SessionView } from '../types';

interface SessionTableProps {
  sessions: SessionView[];
  conflictIds: Set<number>;
  onMove: (session: SessionView) => void;
  onCancel: (session: SessionView) => void;
  onRestore: (session: SessionView) => void;
}

export function SessionTable({ sessions, conflictIds, onMove, onCancel, onRestore }: SessionTableProps) {
  const columns: Column<SessionView>[] = [
    { header: 'Date', render: (s) => dayLabel(s.startAt) },
    { header: 'Time', render: (s) => `${timeLabel(s.startAt)}–${timeLabel(s.endAt)}` },
    { header: 'Course', render: (s) => <><strong>{s.courseCode}</strong> {s.courseName}</> },
    { header: 'Classroom', render: (s) => s.classroom },
    { header: 'Teacher', render: (s) => s.teacher },
    {
      header: 'Status',
      render: (s) => (
        <>
          {s.status === 'CANCELLED' ? <StatusBadge tone="neutral">Cancelled</StatusBadge>
            : conflictIds.has(s.id) ? <StatusBadge tone="danger">Conflict</StatusBadge>
              : <StatusBadge tone="success">OK</StatusBadge>}
          {s.modified && <StatusBadge tone="info">Changed</StatusBadge>}
        </>
      ),
    },
    {
      header: 'Action',
      render: (s) => s.status === 'CANCELLED'
        ? <Button variant="secondary" onClick={() => onRestore(s)}>Restore</Button>
        : (
          <>
            <Button onClick={() => onMove(s)}>Move</Button>{' '}
            <Button variant="secondary" onClick={() => onCancel(s)}>Cancel</Button>
          </>
        ),
    },
  ];
  return <DataTable columns={columns} rows={sessions} rowKey={(s) => s.id} emptyText="No sessions are scheduled in this semester." />;
}
