import type { SemesterCode } from '@/shared/types';

export interface AssignedLecturer {
  id: number;
  fullName: string;
  username: string;
  email: string | null;
}

/** A catalog course as offered in one semester (admin "All Courses"). */
export interface CourseOffering {
  courseId: number;
  code: string;
  name: string;
  department: string | null;
  credits: number | null;
  semester: SemesterCode;
  muted: boolean;
  lecturer: AssignedLecturer | null;
}

export type OfferingView = 'offered' | 'muted';

/** A course in the catalog, independent of semester. */
export interface CatalogCourse {
  id: number;
  code: string;
  name: string;
  department: string | null;
  credits: number | null;
}

export interface NewCourse {
  code: string;
  name: string;
  department: string;
  credits: number;
  semester: SemesterCode;
}

/** A course assigned to the logged-in lecturer. */
export interface MyCourse {
  courseId: number;
  code: string;
  name: string;
  semester: SemesterCode;
  requirementsSubmitted: boolean;
}
