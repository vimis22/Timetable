import { db } from '../db';
import type { MockRoute } from '../mockServer';
import { requireRole } from '../support';

export const allocationRoutes: MockRoute[] = [
  {
    method: 'GET', path: '/api/allocation/classrooms',
    handle: ({ query }) => {
      const me = requireRole('LECTURER');
      const mine = new Set(db.lecturerClassrooms.filter((lc) => lc.lecturerId === me.id).map((lc) => lc.classroomId));
      return db.classrooms
        .filter((c) => query.scope !== 'mine' || mine.has(c.id))
        .sort((a, b) => a.roomNumber.localeCompare(b.roomNumber))
        .map(({ whiteboard, smartboard, blackboard, ...room }) => ({ ...room, boards: { whiteboard, smartboard, blackboard } }));
    },
  },
];
