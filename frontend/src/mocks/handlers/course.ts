import { isUpcoming, semesterOrdinal } from '@/shared/lib/semester';
import { db, nextId } from '../db';
import type { MockRoute } from '../mockServer';
import { fail, requireRole } from '../support';

const bySemester = (a: string, b: string) => (semesterOrdinal(a) ?? 0) - (semesterOrdinal(b) ?? 0);
const courseById = (id: number) => db.courses.find((c) => c.id === id) ?? fail(404, 'Course not found.');

export const courseRoutes: MockRoute[] = [
  // ---- Admin ----
  {
    method: 'GET', path: '/api/course/semesters',
    handle: () => {
      requireRole('ADMIN');
      return [...new Set(db.offerings.map((o) => o.semester))].sort(bySemester);
    },
  },
  {
    method: 'GET', path: '/api/course/offerings',
    handle: ({ query }) => {
      requireRole('ADMIN');
      const muted = query.muted === 'true';
      return db.offerings
        .filter((o) => o.semester === query.semester && o.muted === muted)
        .map((o) => {
          const course = courseById(o.courseId);
          const assignment = db.assignments.find((a) => a.courseId === o.courseId && a.semester === o.semester);
          const lecturer = assignment && db.users.find((u) => u.id === assignment.lecturerId);
          return {
            courseId: course.id, code: course.code, name: course.name, department: course.department,
            credits: course.credits, semester: o.semester, muted: o.muted,
            lecturer: lecturer ? { id: lecturer.id, fullName: lecturer.fullName, username: lecturer.username, email: lecturer.email } : null,
          };
        })
        .sort((a, b) => a.courseId - b.courseId);
    },
  },
  {
    method: 'GET', path: '/api/course/courses',
    handle: () => {
      requireRole('ADMIN');
      return [...db.courses].sort((a, b) => a.code.localeCompare(b.code));
    },
  },
  {
    method: 'POST', path: '/api/course/courses',
    handle: ({ body }) => {
      requireRole('ADMIN');
      let course = db.courses.find((c) => c.code === body.code);
      if (course && (course.name !== body.name || course.department !== body.department || course.credits !== body.credits)) {
        fail(409, 'This course code already exists with different course details. Please use the existing details or choose another course code.');
      }
      if (!course) {
        course = { id: nextId(db.courses), code: body.code, name: body.name, department: body.department, credits: body.credits };
        db.courses.push(course);
      }
      const courseId = course.id;
      if (db.offerings.some((o) => o.courseId === courseId && o.semester === body.semester)) {
        fail(409, `This course is already listed for ${body.semester}.`);
      }
      db.offerings.push({ courseId, semester: body.semester, muted: false });
    },
  },
  {
    method: 'DELETE', path: '/api/course/courses/:id',
    handle: ({ params }) => {
      requireRole('ADMIN');
      const course = courseById(Number(params.id));
      const used = db.assignments.some((a) => a.courseId === course.id)
        || db.requirements.some((r) => r.courseId === course.id)
        || db.changeRequests.some((r) => r.courseId === course.id);
      if (used) fail(409, `${course.code} cannot be deleted because it has lecturer assignments, requirements, or change requests.`);
      db.offerings = db.offerings.filter((o) => o.courseId !== course.id);
      db.courses = db.courses.filter((c) => c.id !== course.id);
    },
  },
  {
    method: 'POST', path: '/api/course/semesters/setup',
    handle: ({ body }) => {
      requireRole('ADMIN');
      if (!isUpcoming(body.semester)) fail(400, 'Choose an upcoming semester only. Current or past semesters cannot be selected.');
      const offered = new Set<number>(body.offeredCourseIds);
      for (const course of db.courses) {
        const existing = db.offerings.find((o) => o.courseId === course.id && o.semester === body.semester);
        if (existing) existing.muted = !offered.has(course.id);
        else db.offerings.push({ courseId: course.id, semester: body.semester, muted: !offered.has(course.id) });
      }
    },
  },
  {
    method: 'POST', path: '/api/course/assignments',
    handle: ({ body }) => {
      requireRole('ADMIN');
      if (db.assignments.some((a) => a.courseId === body.courseId && a.semester === body.semester)) {
        fail(409, 'This course already has a lecturer for the selected semester.');
      }
      db.assignments.push({ lecturerId: body.lecturerId, courseId: body.courseId, semester: body.semester });
    },
  },
  {
    method: 'PUT', path: '/api/course/offerings/muted',
    handle: ({ body }) => {
      requireRole('ADMIN');
      const offering = db.offerings.find((o) => o.courseId === body.courseId && o.semester === body.semester)
        ?? fail(404, 'Course offering not found.');
      offering.muted = body.muted;
    },
  },

  // ---- Lecturer ----
  {
    method: 'GET', path: '/api/course/mine/semesters',
    handle: () => {
      const me = requireRole('LECTURER');
      return [...new Set(db.assignments.filter((a) => a.lecturerId === me.id).map((a) => a.semester))].sort(bySemester);
    },
  },
  {
    method: 'GET', path: '/api/course/mine',
    handle: ({ query }) => {
      const me = requireRole('LECTURER');
      return db.assignments
        .filter((a) => a.lecturerId === me.id && a.semester === query.semester)
        .map((a) => {
          const course = courseById(a.courseId);
          return {
            courseId: course.id, code: course.code, name: course.name, semester: a.semester,
            requirementsSubmitted: db.requirements.some((r) => r.lecturerId === me.id && r.courseId === a.courseId && r.semester === a.semester),
          };
        })
        .sort((a, b) => a.code.localeCompare(b.code));
    },
  },
];
