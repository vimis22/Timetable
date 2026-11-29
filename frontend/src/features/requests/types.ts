import type { SemesterCode, TimeSlot } from '@/shared/types';

/** What a lecturer needs for a course in a semester. Locked once submitted. */
export interface Requirement {
  preferredTimes: TimeSlot[];
  classroomType: string | null;
  minimumCapacity: number | null;
  /** Equipment name → quantity, e.g. { Projector: 2 }. */
  equipment: Record<string, number>;
  preferredBuilding: string;
  seatColumns: number;
  specialRequirements: string;
}

export interface CourseRef {
  courseId: number;
  code: string;
  name: string;
  semester: SemesterCode;
}

/** Everything the requirements page needs to render. */
export interface RequirementContext {
  course: CourseRef;
  submitted: boolean;
  deadline: string | null;
  buildings: string[];
}

export type ChangeRequestType = 'Classroom change' | 'Preferred time change';
export type RequestStatus = 'Pending' | 'Approved' | 'Rejected';
export type Decision = 'Approved' | 'Rejected';

export interface ChangeRequest {
  id: number;
  course: CourseRef;
  lecturer: { id: number; fullName: string; username: string };
  type: ChangeRequestType;
  reason: string;
  requestedTimes: TimeSlot[];
  status: RequestStatus;
  adminResponse: string | null;
  submittedAt: string;
  reviewedAt: string | null;
}

export interface NewChangeRequest {
  type: ChangeRequestType;
  reason: string;
  requestedTimes: TimeSlot[];
}
