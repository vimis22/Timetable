/**
 * In-memory test data for the mock backend (same data as php-implementation/dev-db/seed.sql).
 * Shaped like the database tables, not like the API responses — the handlers do the mapping,
 * just like the Java repositories/handlers will.
 */
import type { Role, TimeSlot } from '@/shared/types';

export interface UserRow { id: number; username: string; password: string; fullName: string; email: string | null; role: Role }
export interface CourseRow { id: number; code: string; name: string; department: string | null; credits: number | null }
export interface OfferingRow { courseId: number; semester: string; muted: boolean }
export interface AssignmentRow { lecturerId: number; courseId: number; semester: string }
export interface ClassroomRow {
  id: number; roomNumber: string; building: string; capacity: number; projectorCount: number | null;
  seatColumns: number | null; videoConferencing: boolean | null;
  whiteboard: boolean; smartboard: boolean; blackboard: boolean;
}
export interface RequirementRow {
  lecturerId: number; courseId: number; semester: string;
  preferredTimes: TimeSlot[]; classroomType: string | null; minimumCapacity: number | null;
  equipment: Record<string, number>; preferredBuilding: string; seatColumns: number; specialRequirements: string;
}
export interface ChangeRequestRow {
  id: number; lecturerId: number; courseId: number; semester: string;
  type: 'Classroom change' | 'Preferred time change'; reason: string; requestedTimes: TimeSlot[];
  status: 'Pending' | 'Approved' | 'Rejected'; adminResponse: string | null; submittedAt: string; reviewedAt: string | null;
}

const daysAgo = (days: number) => new Date(Date.now() - days * 86_400_000).toISOString();

const seed = {
  users: [
    { id: 1, username: 'admin', password: 'Admin@12345', fullName: 'System Administrator', email: 'admin@sdu.dk', role: 'ADMIN' },
    { id: 2, username: 'lecturer1', password: 'Lecturer@123', fullName: 'Anna Jensen', email: 'anna@sdu.dk', role: 'LECTURER' },
    { id: 3, username: 'lecturer2', password: 'Lecturer@123', fullName: 'Peter Nielsen', email: 'peter@sdu.dk', role: 'LECTURER' },
  ] as UserRow[],

  courses: [
    { id: 1, code: 'DM803', name: 'Advanced Algorithms', department: 'Mathematics and Computer Science', credits: 10 },
    { id: 2, code: 'DM556', name: 'Databases', department: 'Mathematics and Computer Science', credits: 5 },
    { id: 3, code: 'SE501', name: 'Software Architecture', department: 'Software Engineering', credits: 5 },
    { id: 4, code: 'SE507', name: 'Distributed Systems', department: 'Software Engineering', credits: 10 },
    { id: 5, code: 'ST520', name: 'Statistics for Engineers', department: 'Mathematics and Computer Science', credits: 5 },
  ] as CourseRow[],

  offerings: [
    { courseId: 1, semester: 'Autumn-F26', muted: false },
    { courseId: 2, semester: 'Autumn-F26', muted: false },
    { courseId: 3, semester: 'Autumn-F26', muted: false },
    { courseId: 4, semester: 'Autumn-F26', muted: false },
    { courseId: 5, semester: 'Autumn-F26', muted: true },
    { courseId: 2, semester: 'Winter-E27', muted: false },
    { courseId: 4, semester: 'Winter-E27', muted: false },
  ] as OfferingRow[],

  assignments: [
    { lecturerId: 2, courseId: 1, semester: 'Autumn-F26' },
    { lecturerId: 2, courseId: 2, semester: 'Autumn-F26' },
    { lecturerId: 3, courseId: 3, semester: 'Autumn-F26' },
  ] as AssignmentRow[],

  classrooms: [
    { id: 1, roomNumber: 'U1', building: 'Main Building (Odense)', capacity: 120, projectorCount: 2, seatColumns: 3, videoConferencing: true, whiteboard: true, smartboard: false, blackboard: false },
    { id: 2, roomNumber: 'U45', building: 'Main Building (Odense)', capacity: 40, projectorCount: 1, seatColumns: 2, videoConferencing: false, whiteboard: true, smartboard: true, blackboard: false },
    { id: 3, roomNumber: 'O100', building: 'TEK Building', capacity: 200, projectorCount: 3, seatColumns: 3, videoConferencing: true, whiteboard: false, smartboard: true, blackboard: true },
    { id: 4, roomNumber: 'Ø18', building: 'TEK Building', capacity: 30, projectorCount: 1, seatColumns: 1, videoConferencing: false, whiteboard: true, smartboard: false, blackboard: true },
  ] as ClassroomRow[],

  lecturerClassrooms: [
    { lecturerId: 2, classroomId: 1 },
    { lecturerId: 2, classroomId: 2 },
  ],

  requirements: [
    {
      lecturerId: 2, courseId: 1, semester: 'Autumn-F26',
      preferredTimes: [{ day: 'Monday', slot: 'morning' }, { day: 'Wednesday', slot: 'morning' }, { day: 'Friday', slot: 'afternoon' }],
      classroomType: 'Lecture Hall', minimumCapacity: 100, equipment: { Projector: 2 },
      preferredBuilding: 'Main Building (Odense)', seatColumns: 3, specialRequirements: '',
    },
  ] as RequirementRow[],

  changeRequests: [
    {
      id: 1, lecturerId: 2, courseId: 1, semester: 'Autumn-F26', type: 'Classroom change',
      reason: 'The room is too small for the expected number of students.', requestedTimes: [],
      status: 'Pending', adminResponse: null, submittedAt: daysAgo(1), reviewedAt: null,
    },
  ] as ChangeRequestRow[],

  requirementsDeadline: '2026-12-15T23:59:00' as string | null,
};

const STORAGE_KEY = 'mock-db';

/** The mock data survives page reloads (per browser tab) until the tab is closed. */
export const db: typeof seed = JSON.parse(sessionStorage.getItem(STORAGE_KEY) ?? 'null') ?? seed;
export const saveDb = () => sessionStorage.setItem(STORAGE_KEY, JSON.stringify(db));

export const nextId = (rows: { id: number }[]) => Math.max(0, ...rows.map((r) => r.id)) + 1;
