import { Button, Modal } from '@/shared/components';
import { orDash } from '@/shared/lib/format';
import type { CourseOffering } from '../types';
import styles from './CourseDetailsModal.module.css';

interface CourseDetailsModalProps {
  offering: CourseOffering | null;
  onClose: () => void;
  onToggleMute: (offering: CourseOffering) => void;
  onDelete: (offering: CourseOffering) => void;
}

export function CourseDetailsModal({ offering, onClose, onToggleMute, onDelete }: CourseDetailsModalProps) {
  if (!offering) return null;

  const details: [string, string][] = [
    ['Course ID', String(offering.courseId)],
    ['Course Code', offering.code],
    ['Course Name', offering.name],
    ['Department', orDash(offering.department)],
    ['Credits', orDash(offering.credits)],
    ['Semester Offering', offering.semester],
    ['Assigned Lecturer', offering.lecturer?.fullName ?? 'Not assigned'],
    ['Lecturer Username', orDash(offering.lecturer?.username)],
    ['Lecturer Email', orDash(offering.lecturer?.email)],
    ['Offering Status', offering.muted ? 'Muted (not currently offered)' : 'Currently offered'],
  ];

  return (
    <Modal
      open
      title={`${offering.code} — Course Details`}
      subtitle="Full course information and offering controls"
      onClose={onClose}
      footer={
        <>
          <Button variant="secondary" onClick={() => onToggleMute(offering)}>{offering.muted ? 'Unmute' : 'Mute'}</Button>
          <Button variant="danger" onClick={() => onDelete(offering)}>Delete</Button>
          <Button variant="secondary" onClick={onClose}>Close</Button>
        </>
      }
    >
      <dl className={styles.grid}>
        {details.map(([label, value]) => (
          <div key={label} className={styles.item}>
            <dt>{label}</dt>
            <dd>{value}</dd>
          </div>
        ))}
      </dl>
    </Modal>
  );
}
