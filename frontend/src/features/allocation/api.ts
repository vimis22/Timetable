import { http } from '@/shared/api/http';
import type { Classroom, ClassroomScope } from './types';

/** Endpoints of the backend "allocation" module (/api/allocation/...). */
export const allocationApi = {
  classrooms: (scope: ClassroomScope) => http.get<Classroom[]>('/api/allocation/classrooms', { scope }),
};
