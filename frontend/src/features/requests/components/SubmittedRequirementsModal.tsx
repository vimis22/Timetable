import type { ReactNode } from 'react';
import { AsyncContent, Button, Modal } from '@/shared/components';
import { useAsync } from '@/shared/hooks/useAsync';
import { requestsApi } from '../api';
import { requirementsPath } from '../paths';
import type { CourseRef, Requirement } from '../types';
import { PriorityPills } from './PriorityPills';
import styles from './SubmittedRequirementsModal.module.css';

interface SubmittedRequirementsModalProps {
  course: CourseRef | null;
  onClose: () => void;
}

/** Read-only summary of what a lecturer submitted. Opened from My Courses. */
export function SubmittedRequirementsModal({ course, onClose }: SubmittedRequirementsModalProps) {
  if (!course) return null;
  return (
    <Modal
      open
      title="Submitted Requirements"
      subtitle={`${course.code} — ${course.name} · ${course.semester}`}
      onClose={onClose}
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>Close</Button>
          <Button to={requirementsPath(course.courseId, course.semester, { openRequest: true })}>Request Changes</Button>
        </>
      }
    >
      <RequirementDetails course={course} />
    </Modal>
  );
}

function RequirementDetails({ course }: { course: CourseRef }) {
  const requirement = useAsync(() => requestsApi.requirement(course.courseId, course.semester), [course.courseId, course.semester]);
  return (
    <AsyncContent state={requirement}>
      {(r) => (r ? <Summary requirement={r} /> : <p className="muted">No requirements found.</p>)}
    </AsyncContent>
  );
}

function Summary({ requirement: r }: { requirement: Requirement }) {
  const equipment = Object.entries(r.equipment).map(([item, qty]) => `${item} (quantity: ${qty})`).join(', ');
  return (
    <div className={styles.grid}>
      <Item label="Preferred teaching times (priority order)" full><PriorityPills times={r.preferredTimes} /></Item>
      <Item label="Classroom Type">{r.classroomType || 'Not specified'}</Item>
      <Item label="Minimum Capacity">{r.minimumCapacity ? `${r.minimumCapacity} students` : 'Not specified'}</Item>
      <Item label="Preferred Building">{r.preferredBuilding || 'No preference'}</Item>
      <Item label="Seat Distribution">{r.seatColumns ? `${r.seatColumns} column(s)` : 'Not specified'}</Item>
      <Item label="Required Equipment" full>{equipment || 'None selected'}</Item>
      <Item label="Special Requirements" full>
        <span className={styles.preWrap}>{r.specialRequirements.trim() || 'None'}</span>
      </Item>
    </div>
  );
}

function Item({ label, full, children }: { label: string; full?: boolean; children: ReactNode }) {
  return (
    <div className={`${styles.item} ${full ? styles.full : ''}`}>
      <div className={styles.label}>{label}</div>
      <div>{children}</div>
    </div>
  );
}
