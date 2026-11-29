import { http } from '@/shared/api/http';
import type { SemesterCode } from '@/shared/types';
import type { CatalogCourse, CourseOffering, MyCourse, NewCourse, OfferingView } from './types';

/** Endpoints of the backend "course" module (/api/course/...). */
export const courseApi = {
  // Admin
  semesters: () => http.get<SemesterCode[]>('/api/course/semesters'),
  offerings: (semester: SemesterCode, view: OfferingView) =>
    http.get<CourseOffering[]>('/api/course/offerings', { semester, muted: view === 'muted' }),
  catalog: () => http.get<CatalogCourse[]>('/api/course/courses'),
  addCourse: (course: NewCourse) => http.post<void>('/api/course/courses', course),
  deleteCourse: (courseId: number) => http.delete<void>(`/api/course/courses/${courseId}`),
  setupSemester: (semester: SemesterCode, offeredCourseIds: number[]) =>
    http.post<void>('/api/course/semesters/setup', { semester, offeredCourseIds }),
  assignLecturer: (courseId: number, lecturerId: number, semester: SemesterCode) =>
    http.post<void>('/api/course/assignments', { courseId, lecturerId, semester }),
  setMuted: (courseId: number, semester: SemesterCode, muted: boolean) =>
    http.put<void>('/api/course/offerings/muted', { courseId, semester, muted }),

  // Lecturer
  mySemesters: () => http.get<SemesterCode[]>('/api/course/mine/semesters'),
  myCourses: (semester: SemesterCode) => http.get<MyCourse[]>('/api/course/mine', { semester }),
};
