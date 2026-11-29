import { useState } from 'react';
import { Button, Modal } from '@/shared/components';
import type { UserSummary } from '@/features/user';
import type { CourseOffering } from '../types';
import styles from './AssignLecturerModal.module.css';

interface AssignLecturerModalProps {
  offering: CourseOffering | null;
  lecturers: UserSummary[];
  onClose: () => void;
  onAssign: (offering: CourseOffering, lecturer: UserSummary) => void;
}

export function AssignLecturerModal({ offering, lecturers, onClose, onAssign }: AssignLecturerModalProps) {
  const [search, setSearch] = useState('');
  if (!offering) return null;

  const query = search.trim().toLowerCase();
  const visible = lecturers.filter((l) =>
    `${l.fullName} ${l.username} ${l.email ?? ''}`.toLowerCase().includes(query));

  const close = () => {
    setSearch('');
    onClose();
  };

  return (
    <Modal
      open
      width={680}
      title="Assign Lecturer"
      subtitle={`${offering.code} — ${offering.name}`}
      onClose={close}
      footer={<Button variant="secondary" onClick={close}>Cancel</Button>}
    >
      <p className={styles.intro}>
        Search the lecturer directory and select <strong>Assign</strong>. The course will be assigned to
        this lecturer for {offering.semester}.
      </p>
      <input type="search" value={search} onChange={(e) => setSearch(e.target.value)} autoFocus
             placeholder="Search by name, username, or email..." autoComplete="off" />
      <div className={styles.list}>
        {lecturers.length === 0 && <div className={styles.empty}>No lecturer accounts were found.</div>}
        {lecturers.length > 0 && visible.length === 0 && <div className={styles.empty}>No lecturers match your search.</div>}
        {visible.map((lecturer) => (
          <div key={lecturer.id} className={styles.option}>
            <div className={styles.info}>
              <strong>{lecturer.fullName}</strong>
              <span>Username: {lecturer.username}</span>
              <span>Email: {lecturer.email ?? 'Not provided'}</span>
              <span>Lecturer ID: {lecturer.id}</span>
            </div>
            <Button onClick={() => onAssign(offering, lecturer)}>Assign</Button>
          </div>
        ))}
      </div>
    </Modal>
  );
}
