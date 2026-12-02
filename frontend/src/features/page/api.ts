import { http } from '@/shared/api/http';

export interface PlannerDashboard {
  semester: string;
  offeredCourses: number;
  sessions: number;
  conflicts: number;
  pendingChangeRequests: number;
}

/** Endpoints of the backend "page" module (/api/page/...). */
export const pageApi = {
  planner: () => http.get<PlannerDashboard>('/api/page/planner'),
};
