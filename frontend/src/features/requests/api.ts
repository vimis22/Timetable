import { http } from '@/shared/api/http';
import type { SemesterCode } from '@/shared/types';
import type { ChangeRequest, Decision, NewChangeRequest, Requirement, RequirementContext } from './types';

const course = (courseId: number, semester: SemesterCode) => ({ courseId, semester });

/** Endpoints of the backend "requests" module (/api/requests/...). */
export const requestsApi = {
  // Lecturer: requirements
  context: (courseId: number, semester: SemesterCode) =>
    http.get<RequirementContext>('/api/requests/requirements/context', course(courseId, semester)),
  requirement: (courseId: number, semester: SemesterCode) =>
    http.get<Requirement | null>('/api/requests/requirements', course(courseId, semester)),
  submitRequirement: (courseId: number, semester: SemesterCode, requirement: Requirement) =>
    http.post<void>('/api/requests/requirements', { ...course(courseId, semester), ...requirement }),

  // Lecturer: change requests
  submitChangeRequest: (courseId: number, semester: SemesterCode, request: NewChangeRequest) =>
    http.post<void>('/api/requests/change-requests', { ...course(courseId, semester), ...request }),
  myChangeRequests: () => http.get<ChangeRequest[]>('/api/requests/change-requests/mine'),

  // Admin
  allChangeRequests: () => http.get<ChangeRequest[]>('/api/requests/change-requests'),
  decide: (requestId: number, decision: Decision, response: string) =>
    http.post<void>(`/api/requests/change-requests/${requestId}/decision`, { decision, response }),
};
