import { http } from '@/shared/api/http';
import type { ClassroomOption, Conflict, SessionCandidate, SessionMove, SessionView } from './types';

/** Endpoints of the backend scheduling, conflicts and allocation modules used by the schedule page. */
export const schedulingApi = {
  semesters: () => http.get<string[]>('/api/course/semesters'),
  sessions: (semester: string) => http.get<SessionView[]>('/api/scheduling/sessions/view', { semester }),
  conflicts: (semester: string) => http.get<Conflict[]>('/api/conflicts', { semester }),
  classrooms: () => http.get<ClassroomOption[]>('/api/allocation/classrooms/details'),
  checkConflicts: (candidate: SessionCandidate) => http.post<Conflict[]>('/api/conflicts/check', candidate),
  moveSession: (sessionId: number, move: SessionMove) => http.put<Conflict[]>(`/api/scheduling/sessions/${sessionId}/move`, move),
  cancelSession: (sessionId: number, reason: string) => http.post<void>(`/api/scheduling/sessions/${sessionId}/cancel`, { reason }),
  restoreSession: (sessionId: number) => http.post<void>(`/api/scheduling/sessions/${sessionId}/restore`),
  publish: (semester: string) => http.post<void>('/api/scheduling/publish', { semester }),
};
