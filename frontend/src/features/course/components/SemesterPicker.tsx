import { Field, StatusBadge } from '@/shared/components';
import { makeSemesterCode, type Term } from '@/shared/lib/semester';
import type { SemesterCode } from '@/shared/types';

export interface SemesterChoice {
  term: Term;
  year: string; // two digits, e.g. "26"
}

interface SemesterPickerProps {
  idPrefix: string;
  value: SemesterChoice;
  years: { value: string; label: string }[];
  onChange: (value: SemesterChoice) => void;
  /** Disables options that are not allowed (e.g. past semesters). */
  isAllowed?: (code: SemesterCode) => boolean;
  hint?: string;
}

const TERMS: { value: Term; label: string }[] = [
  { value: 'Autumn', label: 'Autumn / Fall' },
  { value: 'Winter', label: 'Winter' },
];

/** Term + year selects with a preview of the resulting code (e.g. "Autumn-F26"). */
export function SemesterPicker({ idPrefix, value, years, onChange, isAllowed = () => true, hint }: SemesterPickerProps) {
  const yearAllowed = (year: string) => TERMS.some((t) => isAllowed(makeSemesterCode(t.value, year)));

  return (
    <>
      <Field label="Term" htmlFor={`${idPrefix}-term`}>
        <select id={`${idPrefix}-term`} value={value.term} onChange={(e) => onChange({ ...value, term: e.target.value as Term })}>
          {TERMS.map((t) => (
            <option key={t.value} value={t.value} disabled={!isAllowed(makeSemesterCode(t.value, value.year))}>{t.label}</option>
          ))}
        </select>
      </Field>
      <Field label="Year" htmlFor={`${idPrefix}-year`} hint={hint}>
        <select id={`${idPrefix}-year`} value={value.year} onChange={(e) => onChange({ ...value, year: e.target.value })}>
          {years.map((y) => <option key={y.value} value={y.value} disabled={!yearAllowed(y.value)}>{y.label}</option>)}
        </select>
      </Field>
      <div>
        <StatusBadge tone="info">{makeSemesterCode(value.term, value.year)}</StatusBadge>
      </div>
    </>
  );
}
