import { useEffect, useState } from 'react';
import { Button, FieldGrid, Modal } from '@/shared/components';
import { isUpcoming, makeSemesterCode, yearRange, type Term } from '@/shared/lib/semester';
import type { SemesterCode } from '@/shared/types';
import type { CatalogCourse } from '../types';
import { SemesterPicker, type SemesterChoice } from './SemesterPicker';
import styles from './BulkSemesterModal.module.css';

interface BulkSemesterModalProps {
  open: boolean;
  courses: CatalogCourse[];
  busy: boolean;
  onClose: () => void;
  onSubmit: (semester: SemesterCode, offeredCourseIds: number[]) => void;
}

const THIS_YEAR = new Date().getFullYear();
const YEARS = yearRange(THIS_YEAR, THIS_YEAR + 8);

/** Admin picks an upcoming semester and ticks the catalog courses that will be offered. */
export function BulkSemesterModal({ open, courses, busy, onClose, onSubmit }: BulkSemesterModalProps) {
  const [semester, setSemester] = useState<SemesterChoice>(firstUpcoming);
  const [selected, setSelected] = useState<Set<number>>(new Set());

  // All courses start selected each time the modal opens.
  useEffect(() => {
    if (open) setSelected(new Set(courses.map((c) => c.id)));
  }, [open, courses]);

  const code = makeSemesterCode(semester.term, semester.year);
  const allSelected = selected.size === courses.length;

  const changeSemester = (next: SemesterChoice) => {
    // If the chosen term is in the past for that year, switch to the other term.
    if (!isUpcoming(makeSemesterCode(next.term, next.year))) {
      const other: Term = next.term === 'Autumn' ? 'Winter' : 'Autumn';
      if (isUpcoming(makeSemesterCode(other, next.year))) next = { ...next, term: other };
    }
    setSemester(next);
  };

  const toggle = (id: number) => setSelected((current) => {
    const next = new Set(current);
    if (next.has(id)) next.delete(id); else next.add(id);
    return next;
  });

  return (
    <Modal
      open={open}
      width={850}
      title="Set Up Upcoming Semester"
      subtitle="Choose the upcoming semester, then check the courses that will be offered. All courses start selected."
      onClose={onClose}
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>Cancel</Button>
          <Button disabled={busy || !isUpcoming(code)} onClick={() => onSubmit(code, [...selected])}>Create Semester Offering</Button>
        </>
      }
    >
      <FieldGrid>
        <SemesterPicker idPrefix="bulk" value={semester} years={YEARS} onChange={changeSemester} isAllowed={isUpcoming}
                        hint="Only upcoming semesters can be saved. Format: Winter-E27 / Autumn-F27." />
      </FieldGrid>

      <div className={styles.tools}>
        <strong>{selected.size} of {courses.length} selected</strong>
        <label className={styles.selectAll}>
          <input type="checkbox" checked={allSelected}
                 onChange={() => setSelected(allSelected ? new Set() : new Set(courses.map((c) => c.id)))} />
          Select all
        </label>
      </div>

      <div className={styles.list}>
        {courses.map((course) => (
          <label key={course.id} className={styles.course}>
            <input type="checkbox" checked={selected.has(course.id)} onChange={() => toggle(course.id)} />
            <span>
              <strong>{course.code} — {course.name}</strong>
              <small>{course.department ?? ''} · {course.credits ?? ''} credits</small>
            </span>
          </label>
        ))}
      </div>
      <p className="muted">Any unchecked course will be saved as muted for this new semester. Existing semesters are not changed.</p>
    </Modal>
  );
}

/** The next semester after the current one, in chronological order. */
function firstUpcoming(): SemesterChoice {
  const candidates: SemesterChoice[] = [THIS_YEAR, THIS_YEAR + 1].flatMap((year) => {
    const yy = String(year).slice(-2);
    return [{ term: 'Winter' as Term, year: yy }, { term: 'Autumn' as Term, year: yy }];
  });
  return candidates.find((c) => isUpcoming(makeSemesterCode(c.term, c.year))) ?? candidates[candidates.length - 1];
}
