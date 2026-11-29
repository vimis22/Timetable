import { db, nextId, type ChangeRequestRow } from '../db';
import type { MockRoute } from '../mockServer';
import { fail, requireRole } from '../support';

function courseRef(courseId: number, semester: string) {
  const course = db.courses.find((c) => c.id === courseId) ?? fail(404, 'Course not found.');
  return { courseId, code: course.code, name: course.name, semester };
}

function toChangeRequest(row: ChangeRequestRow) {
  const lecturer = db.users.find((u) => u.id === row.lecturerId)!;
  return {
    id: row.id,
    course: courseRef(row.courseId, row.semester),
    lecturer: { id: lecturer.id, fullName: lecturer.fullName, username: lecturer.username },
    type: row.type, reason: row.reason, requestedTimes: row.requestedTimes, status: row.status,
    adminResponse: row.adminResponse, submittedAt: row.submittedAt, reviewedAt: row.reviewedAt,
  };
}

/** The logged-in lecturer must be assigned to the course (as in course-requirements.php). */
function requireAssigned(courseId: number, semester: string) {
  const me = requireRole('LECTURER');
  if (!db.assignments.some((a) => a.lecturerId === me.id && a.courseId === courseId && a.semester === semester)) {
    fail(403, 'You are not assigned to this course.');
  }
  return me;
}

const findRequirement = (lecturerId: number, courseId: number, semester: string) =>
  db.requirements.find((r) => r.lecturerId === lecturerId && r.courseId === courseId && r.semester === semester);

export const requestsRoutes: MockRoute[] = [
  {
    method: 'GET', path: '/api/requests/requirements/context',
    handle: ({ query }) => {
      const courseId = Number(query.courseId);
      const me = requireAssigned(courseId, query.semester);
      return {
        course: courseRef(courseId, query.semester),
        submitted: Boolean(findRequirement(me.id, courseId, query.semester)),
        deadline: db.requirementsDeadline,
        buildings: [...new Set(db.classrooms.map((c) => c.building))].sort(),
      };
    },
  },
  {
    method: 'GET', path: '/api/requests/requirements',
    handle: ({ query }) => {
      const me = requireAssigned(Number(query.courseId), query.semester);
      const row = findRequirement(me.id, Number(query.courseId), query.semester);
      if (!row) return null;
      const { lecturerId: _l, courseId: _c, semester: _s, ...requirement } = row;
      return requirement;
    },
  },
  {
    method: 'POST', path: '/api/requests/requirements',
    handle: ({ body }) => {
      const { courseId, semester, ...requirement } = body;
      const me = requireAssigned(courseId, semester);
      if (findRequirement(me.id, courseId, semester)) {
        fail(409, 'Requirements were already submitted. You cannot save them again. Please use Request Changes.');
      }
      db.requirements.push({ lecturerId: me.id, courseId, semester, ...requirement });
    },
  },
  {
    method: 'POST', path: '/api/requests/change-requests',
    handle: ({ body }) => {
      const me = requireAssigned(body.courseId, body.semester);
      if (!findRequirement(me.id, body.courseId, body.semester)) {
        fail(400, 'You must submit your course requirements before requesting a change.');
      }
      const duplicate = db.changeRequests.some((r) => r.lecturerId === me.id && r.courseId === body.courseId
        && r.semester === body.semester && r.type === body.type && r.status === 'Pending');
      if (duplicate) fail(409, 'You already have a pending request of this type for this course and semester.');
      db.changeRequests.push({
        id: nextId(db.changeRequests), lecturerId: me.id, courseId: body.courseId, semester: body.semester,
        type: body.type, reason: body.reason, requestedTimes: body.requestedTimes,
        status: 'Pending', adminResponse: null, submittedAt: new Date().toISOString(), reviewedAt: null,
      });
    },
  },
  {
    method: 'GET', path: '/api/requests/change-requests/mine',
    handle: () => {
      const me = requireRole('LECTURER');
      return db.changeRequests
        .filter((r) => r.lecturerId === me.id)
        .sort((a, b) => b.submittedAt.localeCompare(a.submittedAt))
        .map(toChangeRequest);
    },
  },
  {
    method: 'GET', path: '/api/requests/change-requests',
    handle: () => {
      requireRole('ADMIN');
      const pendingFirst = (r: ChangeRequestRow) => (r.status === 'Pending' ? 0 : 1);
      return [...db.changeRequests]
        .sort((a, b) => pendingFirst(a) - pendingFirst(b) || b.submittedAt.localeCompare(a.submittedAt))
        .map(toChangeRequest);
    },
  },
  {
    method: 'POST', path: '/api/requests/change-requests/:id/decision',
    handle: ({ params, body }) => {
      requireRole('ADMIN');
      const row = db.changeRequests.find((r) => r.id === Number(params.id) && r.status === 'Pending')
        ?? fail(409, 'This request has already been reviewed.');
      row.status = body.decision;
      row.adminResponse = body.response || null;
      row.reviewedAt = new Date().toISOString();
    },
  },
];
