import { currentSemester } from '@/shared/lib/semester';
import type { SemesterCode } from '@/shared/types';

/**
 * Picks the requested semester if it exists, otherwise the current one, otherwise the first.
 * Returns undefined while the list is still loading; falls back to the current semester
 * when no semesters exist yet (same as the PHP page).
 */
export function resolveSemester(requested: string | null, available: SemesterCode[] | undefined): SemesterCode | undefined {
  if (!available) return undefined;
  const current = currentSemester();
  if (available.length === 0) return current;
  if (requested && available.includes(requested)) return requested;
  return available.includes(current) ? current : available[0];
}
