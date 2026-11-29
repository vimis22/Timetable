import { Field } from '@/shared/components';
import type { SemesterCode } from '@/shared/types';

interface SemesterSelectProps {
  label?: string;
  value: SemesterCode | undefined;
  options: SemesterCode[];
  onChange: (semester: SemesterCode) => void;
  emptyText?: string;
}

export function SemesterSelect({ label = 'Semester', value, options, onChange, emptyText = 'No semesters' }: SemesterSelectProps) {
  return (
    <Field label={label} htmlFor="semester-select">
      <select id="semester-select" value={value ?? ''} onChange={(e) => onChange(e.target.value)} disabled={options.length === 0}>
        {options.length === 0 && <option value="">{emptyText}</option>}
        {options.map((semester) => <option key={semester} value={semester}>{semester}</option>)}
      </select>
    </Field>
  );
}
