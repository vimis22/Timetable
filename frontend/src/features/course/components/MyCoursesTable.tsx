import { Button, DataTable, type Column } from '@/shared/components';
import { requirementsPath } from '@/features/requests';
import type { MyCourse } from '../types';
import styles from './MyCoursesTable.module.css';

interface MyCoursesTableProps {
  courses: MyCourse[];
  onSeeRequirements: (course: MyCourse) => void;
}

const NotYet = ({ text }: { text: string }) => <span className={styles.detail}>{text}</span>;

export function MyCoursesTable({ courses, onSeeRequirements }: MyCoursesTableProps) {
  const columns: Column<MyCourse>[] = [
    {
      header: 'Course',
      render: (c) => (
        <>
          <span className={styles.code}>{c.code}</span>
          <span className={styles.name}>{c.name}</span>
        </>
      ),
    },
    // Scheduling, enrolment and room allocation are not connected yet.
    { header: 'Schedule', render: () => <NotYet text="Not scheduled" /> },
    { header: 'Students', render: () => <NotYet text="Not recorded" /> },
    { header: 'Classroom', render: () => <NotYet text="Not assigned" /> },
    {
      header: 'Action',
      render: (c) => c.requirementsSubmitted
        ? <Button variant="secondary" onClick={() => onSeeRequirements(c)}>See Requirements</Button>
        : <Button to={requirementsPath(c.courseId, c.semester)}>Set Requirements</Button>,
    },
  ];

  return (
    <DataTable columns={columns} rows={courses} rowKey={(c) => c.courseId}
               emptyText="No courses are assigned to you for this semester." />
  );
}
