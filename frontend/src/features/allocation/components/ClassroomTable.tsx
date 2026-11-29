import { DataTable, type Column } from '@/shared/components';
import type { Classroom } from '../types';

const NOT_SET = 'Not set';

function boardsText({ boards }: Classroom): string {
  const names = [
    boards.whiteboard && 'Whiteboard',
    boards.smartboard && 'Smartboard',
    boards.blackboard && 'Blackboard',
  ].filter(Boolean);
  return names.length > 0 ? names.join(', ') : NOT_SET;
}

const columns: Column<Classroom>[] = [
  { header: 'Room', render: (c) => <strong>{c.roomNumber}</strong> },
  { header: 'Building', render: (c) => c.building },
  { header: 'Capacity', render: (c) => c.capacity },
  { header: 'Projectors', render: (c) => c.projectorCount ?? NOT_SET },
  { header: 'Seat Layout', render: (c) => (c.seatColumns === null ? NOT_SET : `${c.seatColumns} column(s)`) },
  { header: 'Video Conferencing', render: (c) => (c.videoConferencing === null ? NOT_SET : c.videoConferencing ? 'Yes' : 'No') },
  { header: 'Board Equipment', render: boardsText },
];

export function ClassroomTable({ classrooms, emptyText }: { classrooms: Classroom[]; emptyText: string }) {
  return <DataTable columns={columns} rows={classrooms} rowKey={(c) => c.id} emptyText={emptyText} />;
}
