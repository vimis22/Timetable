/** Domain primitives shared by every feature (mirrors dk.sdu.timetable.api.model / security). */

export type Role = 'ADMIN' | 'LECTURER' | 'PLANNER';

export interface CurrentUser {
  id: number;
  username: string;
  fullName: string;
  role: Role;
}

/** Canonical semester code, e.g. "Autumn-F26" or "Winter-E27". */
export type SemesterCode = string;

export type Weekday = 'Monday' | 'Tuesday' | 'Wednesday' | 'Thursday' | 'Friday';
export type DayPart = 'morning' | 'afternoon';

export interface TimeSlot {
  day: Weekday;
  slot: DayPart;
}
