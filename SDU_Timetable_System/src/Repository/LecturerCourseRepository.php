<?php

namespace App\Repository;

use App\Support\Semester;

/**
 * Courses assigned to lecturers (lecturer_courses) as seen by the lecturer.
 */
class LecturerCourseRepository extends Repository
{
    /**
     * Distinct semesters in which the lecturer teaches, alphabetically.
     *
     * @return string[]
     */
    public function semestersFor(int $userId): array
    {
        return $this->fetchColumn(
            "SELECT DISTINCT semester
             FROM lecturer_courses
             WHERE user_id = :user_id
             ORDER BY semester",
            ['user_id' => $userId]
        );
    }

    /**
     * The course if (and only if) it is assigned to the lecturer in that semester.
     */
    public function findAssignedCourse(int $userId, int $courseId, string $semester): ?array
    {
        return $this->fetchOne(
            "SELECT c.course_id, c.course_code, c.course_name, lc.semester
             FROM lecturer_courses lc
             JOIN courses c ON c.course_id = lc.course_id
             WHERE lc.user_id = ?
               AND lc.course_id = ?
               AND lc.semester = ?",
            [$userId, $courseId, $semester]
        );
    }

    /**
     * Assigned courses for a semester with capacity, submitted requirements and
     * an aggregated text of the allocated schedule / classrooms.
     */
    public function coursesWithRequirements(int $userId, string $semester): array
    {
        return $this->fetchAll("
            SELECT c.course_id, c.course_code, c.course_name, c.department, c.credits,
                   lc.semester,
                   co.student_capacity AS course_capacity,
                   cr.requirement_id,
                   cr.preferred_times,
                   cr.classroom_type,
                   cr.minimum_capacity,
                   cr.required_equipment,
                   cr.equipment_quantities,
                   cr.preferred_building,
                   cr.seat_columns,
                   cr.special_requirements,
                   alloc.schedule_text,
                   alloc.classroom_text
            FROM lecturer_courses lc
            JOIN courses c ON c.course_id = lc.course_id
            LEFT JOIN course_offerings co
              ON co.course_id = lc.course_id
             AND LOWER(co.semester) = LOWER(lc.semester)
            LEFT JOIN course_requirements cr
              ON cr.user_id = lc.user_id
             AND cr.course_id = lc.course_id
             AND LOWER(cr.semester) = LOWER(lc.semester)
            LEFT JOIN LATERAL (
                SELECT
                    string_agg(x.schedule_label, ' | ' ORDER BY x.day_order, x.slot_order) AS schedule_text,
                    string_agg(x.room_label, ' | ' ORDER BY x.day_order, x.slot_order) AS classroom_text
                FROM (
                    SELECT DISTINCT
                        ca.day,
                        CASE ca.day WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3
                            WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 ELSE 6 END AS day_order,
                        CASE ca.slot WHEN 'morning' THEN 1 ELSE 2 END AS slot_order,
                        ca.day || ' ' || CASE ca.slot WHEN 'morning' THEN '08:00–12:00' ELSE '12:00–16:00' END AS schedule_label,
                        cl.room_number || CASE WHEN COALESCE(cl.building_name,'') <> '' THEN ' (' || cl.building_name || ')' ELSE '' END AS room_label
                    FROM classroom_allocations ca
                    JOIN classroom_requests cra
                      ON cra.request_id = ca.request_id
                     AND cra.user_id = lc.user_id
                     AND cra.status = 'Allocated'
                    JOIN classrooms cl ON cl.classroom_id = ca.classroom_id
                    WHERE ca.course_id = lc.course_id
                      AND LOWER(ca.semester) = LOWER(lc.semester)
                ) x
            ) alloc ON TRUE
            WHERE lc.user_id = :user_id
              AND LOWER(lc.semester) = LOWER(:semester)
            ORDER BY c.course_code
        ", ['user_id' => $userId, 'semester' => $semester]);
    }

    /**
     * Allocated teaching sessions of the lecturer in a semester (timetable).
     */
    public function allocatedSessions(int $userId, string $semester): array
    {
        return $this->fetchAll(
            "SELECT DISTINCT
                ca.day,
                ca.slot,
                c.course_code,
                c.course_name,
                cl.room_number,
                cl.building_name,
                lc.semester,
                CASE ca.day
                    WHEN 'Monday' THEN 1
                    WHEN 'Tuesday' THEN 2
                    WHEN 'Wednesday' THEN 3
                    WHEN 'Thursday' THEN 4
                    WHEN 'Friday' THEN 5
                    ELSE 6
                END AS day_order,
                CASE ca.slot WHEN 'morning' THEN 1 ELSE 2 END AS slot_order
             FROM lecturer_courses lc
             JOIN courses c
               ON c.course_id = lc.course_id
             JOIN classroom_allocations ca
               ON ca.course_id = lc.course_id
              AND LOWER(ca.semester) = LOWER(lc.semester)
             JOIN classroom_requests cra
               ON cra.request_id = ca.request_id
              AND cra.user_id = lc.user_id
              AND cra.status = 'Allocated'
             JOIN classrooms cl
               ON cl.classroom_id = ca.classroom_id
             WHERE lc.user_id = :user_id
               AND LOWER(lc.semester) = LOWER(:semester)
             ORDER BY day_order, slot_order, c.course_code",
            ['user_id' => $userId, 'semester' => $semester]
        );
    }

    /**
     * Lecturer currently assigned to a course in a (canonical) semester.
     *
     * @return int|false user_id, or false when unassigned.
     */
    public function assignedLecturer(int $courseId, string $semester)
    {
        return $this->fetchValue("SELECT user_id FROM lecturer_courses WHERE course_id = ? AND " . Semester::sql('semester') . " = ? LIMIT 1", [$courseId, $semester]);
    }

    public function assign(int $lecturerId, int $courseId, string $semester): void
    {
        $this->execute("INSERT INTO lecturer_courses (user_id, course_id, semester) VALUES (?, ?, ?)", [$lecturerId, $courseId, $semester]);
    }

    /**
     * Move a course offering to another lecturer (also canonicalising the
     * stored semester).
     *
     * @return int Rows updated.
     */
    public function reassign(int $lecturerId, int $courseId, string $semester): int
    {
        return $this->execute("
            UPDATE lecturer_courses
            SET user_id = ?, semester = ?
            WHERE course_id = ?
              AND " . Semester::sql('semester') . " = ?
        ", [$lecturerId, $semester, $courseId, $semester]);
    }
}
