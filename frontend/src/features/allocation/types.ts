export interface Classroom {
  id: number;
  roomNumber: string;
  building: string;
  capacity: number;
  projectorCount: number | null;
  seatColumns: number | null;
  videoConferencing: boolean | null;
  boards: { whiteboard: boolean; smartboard: boolean; blackboard: boolean };
}

/** "all" = every classroom, "mine" = classrooms linked to the logged-in lecturer. */
export type ClassroomScope = 'all' | 'mine';
