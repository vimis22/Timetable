import { Button, DataTable, StatusBadge, type Column } from '@/shared/components';
import { orDash } from '@/shared/lib/format';
import type { CourseOffering } from '../types';
import styles from './OfferingTable.module.css';

interface OfferingTableProps {
  offerings: CourseOffering[];
  highlightedId: number | null;
  onOpenDetails: (offering: CourseOffering) => void;
  onAssign: (offering: CourseOffering) => void;
}

export const offeringRowId = (courseId: number) => `course-row-${courseId}`;

export function OfferingTable({ offerings, highlightedId, onOpenDetails, onAssign }: OfferingTableProps) {
  const columns: Column<CourseOffering>[] = [
    {
      header: 'Course Details',
      render: (o) => (
        <button type="button" className={styles.courseButton} onClick={() => onOpenDetails(o)}>
          <span className={styles.code}>{o.code}</span>
          <span className={styles.name}>{o.name}</span>
          <span className={styles.hint}>View details</span>
        </button>
      ),
    },
    { header: 'Department', render: (o) => orDash(o.department) },
    { header: 'Credits', render: (o) => orDash(o.credits) },
    { header: 'Assigned Lecturer', render: (o) => <LecturerCell offering={o} /> },
    {
      header: 'Status',
      render: (o) => (
        <>
          {o.lecturer ? <StatusBadge tone="success">Assigned</StatusBadge> : <StatusBadge tone="warning">Unassigned</StatusBadge>}
          {o.muted && <StatusBadge tone="neutral">Muted</StatusBadge>}
        </>
      ),
    },
    { header: 'Action', render: (o) => <ActionCell offering={o} onAssign={onAssign} /> },
  ];

  return (
    <DataTable
      columns={columns}
      rows={offerings}
      rowKey={(o) => o.courseId}
      rowId={(o) => offeringRowId(o.courseId)}
      highlightedKey={highlightedId}
      emptyText="No courses have been added yet."
    />
  );
}

function LecturerCell({ offering }: { offering: CourseOffering }) {
  const { lecturer } = offering;
  if (!lecturer) return <span className={styles.detail}>Not assigned</span>;
  return (
    <>
      <span className={styles.lecturerName}>{lecturer.fullName}</span>
      <span className={styles.detail}>{lecturer.username}{lecturer.email && ` · ${lecturer.email}`}</span>
    </>
  );
}

function ActionCell({ offering, onAssign }: { offering: CourseOffering; onAssign: (o: CourseOffering) => void }) {
  if (offering.lecturer) return <span className={styles.detail}>Already assigned</span>;
  if (offering.muted) return <span className={styles.detail}>Muted offering</span>;
  return <Button onClick={() => onAssign(offering)}>Assign Lecturer</Button>;
}
