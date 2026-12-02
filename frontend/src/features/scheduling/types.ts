/** A session with readable names (GET /api/scheduling/sessions/view). */
export interface SessionView {
  id: number;
  sessionSeriesId: number;
  courseCode: string;
  courseName: string;
  classroomId: number;
  classroom: string;
  teacher: string;
  startAt: string;
  endAt: string;
  status: 'SCHEDULED' | 'CANCELLED';
  modified: boolean;
}

export interface Conflict {
  type: string;
  message: string;
  sessionId: number | null;
  otherSessionId: number | null;
}

export interface ClassroomOption {
  id: number;
  roomNumber: string;
  buildingName: string;
  capacity: number | null;
}

export interface SessionMove {
  startAt: string;
  endAt: string;
  classroomId: number;
  reason: string;
}
