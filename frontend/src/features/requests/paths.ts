import type { SemesterCode } from '@/shared/types';

/** URL of the requirements page for one course in one semester. */
export function requirementsPath(courseId: number, semester: SemesterCode, options: { openRequest?: boolean } = {}): string {
  const params = new URLSearchParams({ semester });
  if (options.openRequest) params.set('openRequest', '1');
  return `/lecturer/courses/${courseId}/requirements?${params}`;
}
