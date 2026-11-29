import type { SemesterCode } from '@/shared/types';

export type Term = 'Autumn' | 'Winter';

const PATTERN = /^(Autumn-F|Winter-E)(\d{2})$/;

/** Builds the canonical code: ("Autumn", "26") → "Autumn-F26". */
export function makeSemesterCode(term: Term, twoDigitYear: string): SemesterCode {
  return `${term}-${term === 'Winter' ? 'E' : 'F'}${twoDigitYear}`;
}

/** Sortable number for a semester; Winter comes before Autumn within a year. */
export function semesterOrdinal(code: SemesterCode): number | null {
  const match = PATTERN.exec(code);
  if (!match) return null;
  return Number(match[2]) * 2 + (match[1] === 'Winter-E' ? 0 : 1);
}

/** August onwards counts as the autumn semester. */
export function currentSemester(today = new Date()): SemesterCode {
  const term: Term = today.getMonth() + 1 >= 8 ? 'Autumn' : 'Winter';
  return makeSemesterCode(term, String(today.getFullYear()).slice(-2));
}

export function isUpcoming(code: SemesterCode, today = new Date()): boolean {
  const chosen = semesterOrdinal(code);
  const current = semesterOrdinal(currentSemester(today));
  return chosen !== null && current !== null && chosen > current;
}

/** Two-digit years from `from` to `to` (inclusive), e.g. ["24", "25", ...]. */
export function yearRange(from: number, to: number): { value: string; label: string }[] {
  const years = [];
  for (let year = from; year <= to; year++) {
    years.push({ value: String(year).slice(-2), label: String(year) });
  }
  return years;
}
