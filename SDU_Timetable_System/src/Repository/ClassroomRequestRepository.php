<?php

namespace App\Repository;

/**
 * Classroom allocation requests sent by lecturers (classroom_requests).
 */
class ClassroomRequestRepository extends Repository
{
    public function findByRequirement(int $requirementId): ?array
    {
        return $this->fetchOne(
            "SELECT request_id, status, submitted_at
            FROM classroom_requests
            WHERE requirement_id = ?
            LIMIT 1",
            [$requirementId]
        );
    }

    public function existsForRequirement(int $requirementId): bool
    {
        return (bool)$this->fetchValue(
            "SELECT request_id
            FROM classroom_requests
            WHERE requirement_id = ?
            LIMIT 1",
            [$requirementId]
        );
    }

    /**
     * Create a Pending request from saved requirements.
     */
    public function create(int $requirementId, int $userId, int $courseId, string $semester, array $preferredTimes): void
    {
        $this->execute(
            "INSERT INTO classroom_requests (
                requirement_id,
                user_id,
                course_id,
                semester,
                preferred_times,
                status
            )
            VALUES (?, ?, ?, ?, ?::jsonb, 'Pending')",
            [$requirementId, $userId, $courseId, $semester, json_encode($preferredTimes)]
        );
    }

    /**
     * The lecturer's requests with their allocation (if any), newest first.
     */
    public function forLecturer(int $userId): array
    {
        return $this->fetchAll("
            SELECT
                cr.request_id,
                c.course_code,
                c.course_name,
                cr.semester,
                cr.preferred_times,
                cr.status,
                cr.admin_notes,
                cr.submitted_at,
                cr.reviewed_at,
                ca.day AS allocated_day,
                ca.slot AS allocated_slot,
                cl.room_number,
                cl.building_name,
                cl.campus
            FROM classroom_requests cr
            JOIN courses c ON c.course_id = cr.course_id
            LEFT JOIN classroom_allocations ca ON ca.request_id = cr.request_id
            LEFT JOIN classrooms cl ON cl.classroom_id = ca.classroom_id
            WHERE cr.user_id = ?
            ORDER BY cr.submitted_at DESC
        ", [$userId]);
    }

    /**
     * Distinct request semesters, newest first.
     *
     * @return string[]
     */
    public function semesters(): array
    {
        return $this->fetchColumn("SELECT DISTINCT semester FROM public.classroom_requests ORDER BY semester DESC");
    }

    /**
     * Request counts per status (Pending/Allocated/Rejected) plus 'All'.
     * An empty $semester means every semester.
     *
     * @return array<string, int>
     */
    public function statusCounts(string $semester): array
    {
        $counts = ['Pending' => 0, 'Allocated' => 0, 'Rejected' => 0];
        $rows = $this->fetchAll(
            "SELECT status, COUNT(*) AS total FROM public.classroom_requests WHERE (? = '' OR semester = ?) GROUP BY status",
            [$semester, $semester]
        );
        foreach ($rows as $row) {
            if (isset($counts[$row['status']])) {
                $counts[$row['status']] = (int)$row['total'];
            }
        }
        $counts['All'] = array_sum($counts);

        return $counts;
    }

    /**
     * Requests with lecturer, course, requirements and allocation for the admin
     * review page. '' semester = all semesters; 'All' status = every status.
     */
    public function forAdminReview(string $semester, string $status): array
    {
        return $this->fetchAll("SELECT cr.request_id,cr.requirement_id,cr.user_id,cr.course_id,cr.semester,cr.preferred_times,
                cr.status,cr.admin_notes,cr.submitted_at,u.full_name,c.course_code,c.course_name,
                req.classroom_type,req.minimum_capacity,req.required_equipment,req.room_features,
                req.preferred_building,req.seat_columns,req.equipment_quantities,
                COALESCE(co.student_capacity,0) AS student_capacity,
                ca.day AS allocated_day,ca.slot AS allocated_slot,
                cl.room_number AS allocated_room_number,cl.building_name AS allocated_building
            FROM public.classroom_requests cr
            JOIN public.users u ON u.user_id=cr.user_id
            JOIN public.courses c ON c.course_id=cr.course_id
            JOIN public.course_requirements req ON req.requirement_id=cr.requirement_id
            LEFT JOIN public.course_offerings co ON co.course_id=cr.course_id AND LOWER(co.semester)=LOWER(cr.semester)
            LEFT JOIN public.classroom_allocations ca ON ca.request_id=cr.request_id
            LEFT JOIN public.classrooms cl ON cl.classroom_id=ca.classroom_id
            WHERE (?='' OR cr.semester=?) AND (?='All' OR cr.status=?)
            ORDER BY CASE cr.status WHEN 'Pending' THEN 0 WHEN 'Allocated' THEN 1 ELSE 2 END,cr.submitted_at DESC",
            [$semester, $semester, $status, $status]
        );
    }

    /**
     * A pending request with its requirements and course capacity, locked for update.
     */
    public function findPendingWithRequirementsForUpdate(int $requestId): ?array
    {
        return $this->fetchOne("SELECT cr.*, req.classroom_type, req.minimum_capacity,
                req.required_equipment, req.room_features, req.preferred_building,
                req.seat_columns, req.equipment_quantities,
                COALESCE(co.student_capacity,0) AS student_capacity
            FROM public.classroom_requests cr
            JOIN public.course_requirements req ON req.requirement_id=cr.requirement_id
            LEFT JOIN public.course_offerings co ON co.course_id=cr.course_id AND LOWER(co.semester)=LOWER(cr.semester)
            WHERE cr.request_id=? AND cr.status='Pending' FOR UPDATE OF cr", [$requestId]);
    }

    /**
     * @return int Rows updated (0 when the request is no longer pending).
     */
    public function reject(int $requestId, ?string $notes, int $reviewerId): int
    {
        return $this->execute("UPDATE public.classroom_requests
            SET status='Rejected', admin_notes=?, reviewed_at=CURRENT_TIMESTAMP, reviewed_by=?
            WHERE request_id=? AND status='Pending'", [$notes, $reviewerId, $requestId]);
    }

    /**
     * @return int Rows updated (0 when the request is no longer pending).
     */
    public function markAllocated(int $requestId, string $notes, int $reviewerId): int
    {
        return $this->execute("UPDATE public.classroom_requests
            SET status='Allocated', reviewed_at=CURRENT_TIMESTAMP, reviewed_by=?, admin_notes=?
            WHERE request_id=? AND status='Pending'", [$reviewerId, $notes, $requestId]);
    }
}
