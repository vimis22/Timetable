import { useState, type FormEvent } from 'react';
import { Alert, Button, Field, FieldGrid } from '@/shared/components';
import { makeSemesterCode, yearRange } from '@/shared/lib/semester';
import { validateCourse, type CourseFormValues } from '../lib/validateCourse';
import type { NewCourse } from '../types';
import { SemesterPicker, type SemesterChoice } from './SemesterPicker';
import styles from './AddCourseForm.module.css';

interface AddCourseFormProps {
  busy: boolean;
  onSubmit: (course: NewCourse) => void;
}

const EMPTY: CourseFormValues = { code: '', name: '', department: '', credits: '' };
const YEARS = yearRange(2024, 2035);

export function AddCourseForm({ busy, onSubmit }: AddCourseFormProps) {
  const [values, setValues] = useState(EMPTY);
  const [semester, setSemester] = useState<SemesterChoice>({ term: 'Autumn', year: String(new Date().getFullYear()).slice(-2) });
  const [error, setError] = useState<string | null>(null);

  const set = (field: keyof CourseFormValues) => (value: string) => setValues((v) => ({ ...v, [field]: value }));

  const handleSubmit = (event: FormEvent) => {
    event.preventDefault();
    const normalized = { ...values, code: values.code.trim().toUpperCase(), name: values.name.trim(), department: values.department.trim() };
    const problem = validateCourse(normalized);
    setError(problem);
    if (problem) return;
    onSubmit({
      code: normalized.code,
      name: normalized.name,
      department: normalized.department,
      credits: Number(normalized.credits),
      semester: makeSemesterCode(semester.term, semester.year),
    });
  };

  return (
    <form onSubmit={handleSubmit} autoComplete="off">
      {error && <Alert type="error">{error}</Alert>}
      <FieldGrid>
        <Field label="Course Code" htmlFor="course-code">
          <input id="course-code" maxLength={20} required value={values.code} onChange={(e) => set('code')(e.target.value)} placeholder="e.g. DM803" />
        </Field>
        <Field label="Course Name" htmlFor="course-name">
          <input id="course-name" maxLength={200} required value={values.name} onChange={(e) => set('name')(e.target.value)} placeholder="Enter course name" />
        </Field>
        <Field label="Department" htmlFor="department">
          <input id="department" maxLength={150} required value={values.department} onChange={(e) => set('department')(e.target.value)} placeholder="Enter department" />
        </Field>
        <Field label="Credits" htmlFor="credits">
          <input id="credits" type="number" min={1} max={60} step={1} required value={values.credits} onChange={(e) => set('credits')(e.target.value)} placeholder="e.g. 5" />
        </Field>
        <SemesterPicker idPrefix="course" value={semester} years={YEARS} onChange={setSemester} hint="Saved as Autumn-F26 or Winter-E27." />
      </FieldGrid>
      <div className={styles.actions}>
        <Button variant="secondary" to="/admin/courses">Cancel</Button>
        <Button type="submit" disabled={busy}>＋ Save Course</Button>
      </div>
    </form>
  );
}
