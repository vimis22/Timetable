<?php

namespace App\Repository;

use App\Support\Semester;

/**
 * Classroom allocations (classroom_allocations): which room a course got,
 * on which day and in which slot.
 */
class AllocationRepository extends Repository
{
    /**
     * Semesters in which the lecturer has allocated classrooms, newest first.
     *
     * @return string[]
     */
    public function allocatedSemestersForLecturer(int $userId): array
    {
        return $this->fetchColumn(
            "SELECT DISTINCT ca.semester
            FROM public.classroom_allocations ca
            JOIN public.classroom_requests cr ON cr.request_id = ca.request_id
            WHERE cr.user_id = ? AND cr.status = 'Allocated'
            ORDER BY ca.semester DESC",
            [$userId]
        );
    }

    /**
     * The lecturer's allocations in a semester, ordered by day and slot.
     */
    public function allocationsForLecturer(int $userId, string $semester): array
    {
        return $this->fetchAll(
            "SELECT
                ca.allocation_id,
                ca.semester,
                ca.day,
                ca.slot,
                c.course_code,
                c.course_name,
                cl.room_number,
                cl.building_name,
                cl.campus,
                cl.capacity
            FROM public.classroom_allocations ca
            JOIN public.classroom_requests cr
              ON cr.request_id = ca.request_id
             AND cr.user_id = :user_id
             AND cr.status = 'Allocated'
            JOIN public.courses c ON c.course_id = ca.course_id
            JOIN public.classrooms cl ON cl.classroom_id = ca.classroom_id
            WHERE LOWER(ca.semester) = LOWER(:semester)
            ORDER BY
                CASE ca.day WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3
                    WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 ELSE 6 END,
                CASE ca.slot WHEN 'morning' THEN 1 ELSE 2 END,
                c.course_code",
            ['user_id' => $userId, 'semester' => $semester]
        );
    }

    /**
     * Allocation (with classroom) belonging to a classroom request.
     */
    public function findForRequest(int $requestId): ?array
    {
        return $this->fetchOne(
            "SELECT
                ca.day,
                ca.slot,
                ca.semester,
                cl.room_number,
                cl.building_name
            FROM classroom_allocations ca
            JOIN classrooms cl ON cl.classroom_id = ca.classroom_id
            WHERE ca.request_id = ?
            LIMIT 1",
            [$requestId]
        );
    }

    /**
     * Every semester that has allocations or course offerings, newest first.
     *
     * @return string[]
     */
    public function knownSemesters(): array
    {
        return $this->fetchColumn("
            SELECT semester FROM public.classroom_allocations
            WHERE semester IS NOT NULL AND trim(semester) <> ''
            UNION
            SELECT semester FROM public.course_offerings
            WHERE semester IS NOT NULL AND trim(semester) <> ''
            ORDER BY semester DESC
        ");
    }

    /**
     * All allocations with course and lecturer name (requesting lecturer, else
     * the first assigned lecturer of the course in that semester).
     */
    public function allWithCourseAndLecturer(): array
    {
        return $this->fetchAll("
            SELECT ca.classroom_id, ca.semester, ca.day, ca.slot,
                   c.course_code, c.course_name,
                   COALESCE(request_lecturer.full_name, assigned_lecturer.full_name, '') AS lecturer_name
            FROM public.classroom_allocations ca
            LEFT JOIN public.courses c ON c.course_id = ca.course_id
            LEFT JOIN public.classroom_requests cr ON cr.request_id = ca.request_id
            LEFT JOIN public.users request_lecturer ON request_lecturer.user_id = cr.user_id
            LEFT JOIN LATERAL (
                SELECT u.full_name
                FROM public.lecturer_courses lc
                JOIN public.users u ON u.user_id = lc.user_id
                WHERE lc.course_id = ca.course_id
                  AND LOWER(lc.semester) = LOWER(ca.semester)
                ORDER BY u.full_name
                LIMIT 1
            ) assigned_lecturer ON TRUE
            ORDER BY ca.semester, ca.day, ca.slot
        ");
    }

    /**
     * Is the classroom already booked at this day/slot in the semester?
     */
    public function roomOccupied(int $roomId, string $semester, string $day, string $slot, ?int $exceptAllocationId = null): bool
    {
        return $this->slotTaken('classroom_id', $roomId, $semester, $day, $slot, $exceptAllocationId);
    }

    /**
     * Does the course already have an allocation at this day/slot in the semester?
     */
    public function courseOccupied(int $courseId, string $semester, string $day, string $slot, ?int $exceptAllocationId = null): bool
    {
        return $this->slotTaken('course_id', $courseId, $semester, $day, $slot, $exceptAllocationId);
    }

    /**
     * Mandatory courses in the same department and exact student term may not
     * overlap. True when another such course is already scheduled at day/slot.
     */
    public function mandatoryCourseConflict(int $courseId, string $semester, string $day, string $slot): bool
    {
        return (bool)$this->fetchValue("SELECT 1
            FROM public.courses target_course
            JOIN public.courses other_course
              ON LOWER(COALESCE(other_course.department,'')) = LOWER(COALESCE(target_course.department,''))
             AND other_course.term_number = target_course.term_number
             AND LOWER(other_course.course_type) = 'mandatory'
            JOIN public.classroom_allocations ca ON ca.course_id = other_course.course_id
            WHERE target_course.course_id = ?
              AND LOWER(target_course.course_type) = 'mandatory'
              AND target_course.term_number IS NOT NULL
              AND LOWER(COALESCE(target_course.department,'')) <> ''
              AND other_course.course_id <> target_course.course_id
              AND LOWER(ca.semester) = LOWER(?) AND ca.day = ? AND ca.slot = ?
            LIMIT 1", [$courseId, $semester, $day, $slot]);
    }

    /**
     * A room/time is free when neither the room nor the course is booked then
     * and no mandatory-course conflict exists. $exceptAllocationId ignores the
     * allocation that is being changed.
     */
    public function isSlotFree(int $roomId, int $courseId, string $semester, string $day, string $slot, ?int $exceptAllocationId = null): bool
    {
        return !$this->roomOccupied($roomId, $semester, $day, $slot, $exceptAllocationId)
            && !$this->courseOccupied($courseId, $semester, $day, $slot, $exceptAllocationId)
            && !$this->mandatoryCourseConflict($courseId, $semester, $day, $slot);
    }

    public function create(int $requestId, int $roomId, int $courseId, string $semester, string $day, string $slot, int $allocatedBy): void
    {
        $this->execute("INSERT INTO public.classroom_allocations
            (request_id,classroom_id,course_id,semester,day,slot,allocated_by)
            VALUES (?,?,?,?,?,?,?)", [$requestId, $roomId, $courseId, $semester, $day, $slot, $allocatedBy]);
    }

    /**
     * Most recent allocation of a course in a semester, locked for update.
     */
    public function latestForCourseForUpdate(int $courseId, string $semester): ?array
    {
        return $this->fetchOne("
            SELECT ca.allocation_id, ca.classroom_id, ca.day, ca.slot, ca.semester,
                   ca.course_id, cl.room_number, cl.building_name
            FROM public.classroom_allocations ca
            LEFT JOIN public.classrooms cl ON cl.classroom_id=ca.classroom_id
            WHERE ca.course_id=? AND LOWER(ca.semester)=LOWER(?)
            ORDER BY ca.allocated_at DESC, ca.allocation_id DESC
            LIMIT 1 FOR UPDATE OF ca
        ", [$courseId, $semester]);
    }

    public function move(int $allocationId, int $roomId, string $day, string $slot): void
    {
        $this->execute("
            UPDATE public.classroom_allocations
            SET classroom_id=?, day=?, slot=?
            WHERE allocation_id=?
        ", [$roomId, $day, $slot, $allocationId]);
    }

    private function slotTaken(string $column, int $id, string $semester, string $day, string $slot, ?int $exceptAllocationId): bool
    {
        $sql = "SELECT 1 FROM public.classroom_allocations
            WHERE {$column} = ? AND LOWER(semester) = LOWER(?) AND day = ? AND slot = ?";
        $params = [$id, $semester, $day, $slot];

        if ($exceptAllocationId !== null) {
            $sql .= " AND allocation_id <> ?";
            $params[] = $exceptAllocationId;
        }

        return (bool)$this->fetchValue($sql . " LIMIT 1", $params);
    }

    /**
     * Allocations (with classroom) in a semester, ordered by day, slot and room.
     */
    public function forSemester(string $semester): array
    {
        return $this->fetchAll("
            SELECT
                ca.course_id,
                ca.day,
                ca.slot,
                ca.semester,
                cr.room_number,
                cr.building_name,
                cr.campus
            FROM classroom_allocations ca
            JOIN classrooms cr ON cr.classroom_id = ca.classroom_id
            WHERE " . Semester::sql('ca.semester') . " = :semester
            ORDER BY
                CASE ca.day
                    WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2
                    WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4
                    WHEN 'Friday' THEN 5 ELSE 6
                END,
                CASE ca.slot WHEN 'morning' THEN 1 WHEN 'afternoon' THEN 2 ELSE 3 END,
                cr.room_number
        ", ['semester' => $semester]);
    }
}
