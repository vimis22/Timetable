<?php

namespace App\Repository;

/**
 * Requests from lecturers to change already-submitted requirements
 * (requirement_change_requests).
 */
class ChangeRequestRepository extends Repository
{
    /**
     * The lecturer's change requests, newest first.
     */
    public function forLecturer(int $userId): array
    {
        return $this->fetchAll("
            SELECT
                r.request_id,
                c.course_code,
                c.course_name,
                r.semester,
                r.request_type,
                r.reason,
                r.status,
                r.admin_response,
                r.submitted_at,
                r.reviewed_at
            FROM requirement_change_requests r
            JOIN courses c ON c.course_id = r.course_id
            WHERE r.user_id = ?
            ORDER BY r.submitted_at DESC
        ", [$userId]);
    }

    public function create(int $userId, int $courseId, string $semester, string $requestType, string $reason, array $requestedTimes): void
    {
        $this->execute("
            INSERT INTO requirement_change_requests (
                user_id,
                course_id,
                semester,
                request_type,
                reason,
                requested_times
            )
            VALUES (?, ?, ?, ?, ?, ?::jsonb)
        ", [$userId, $courseId, $semester, $requestType, $reason, json_encode($requestedTimes)]);
    }

    /**
     * All change requests (pending first) with requirements, course capacity
     * and the course's current allocation, for the admin review page.
     */
    public function allForAdminReview(): array
    {
        return $this->fetchAll("
            SELECT r.request_id, r.user_id, r.course_id, r.semester, r.request_type,
                   r.reason, r.requested_times, r.status, r.admin_response,
                   r.submitted_at, r.reviewed_at,
                   u.full_name, u.username, c.course_code, c.course_name,
                   req.classroom_type, req.minimum_capacity, req.required_equipment,
                   req.equipment_quantities, req.room_features, req.preferred_building,
                   req.seat_columns, req.special_requirements,
                   COALESCE(co.student_capacity,0) AS student_capacity,
                   ca.allocation_id, ca.classroom_id AS current_classroom_id,
                   ca.day AS current_day, ca.slot AS current_slot,
                   cl.room_number AS current_room_number, cl.building_name AS current_building
            FROM public.requirement_change_requests r
            JOIN public.users u ON u.user_id=r.user_id
            JOIN public.courses c ON c.course_id=r.course_id
            LEFT JOIN public.course_requirements req
              ON req.user_id=r.user_id AND req.course_id=r.course_id AND req.semester=r.semester
            LEFT JOIN public.course_offerings co
              ON co.course_id=r.course_id AND LOWER(co.semester)=LOWER(r.semester)
            LEFT JOIN LATERAL (
                SELECT allocation_id, classroom_id, day, slot
                FROM public.classroom_allocations
                WHERE course_id=r.course_id AND LOWER(semester)=LOWER(r.semester)
                ORDER BY allocated_at DESC, allocation_id DESC
                LIMIT 1
            ) ca ON TRUE
            LEFT JOIN public.classrooms cl ON cl.classroom_id=ca.classroom_id
            ORDER BY CASE WHEN r.status='Pending' THEN 0 ELSE 1 END, r.submitted_at DESC
        ");
    }

    /**
     * A pending change request with the lecturer's requirements, locked for update.
     */
    public function findPendingWithRequirementsForUpdate(int $requestId): ?array
    {
        return $this->fetchOne("
            SELECT r.*, req.requirement_id, req.classroom_type, req.minimum_capacity,
                   req.required_equipment, req.equipment_quantities, req.room_features,
                   req.preferred_building, req.seat_columns, req.special_requirements,
                   COALESCE(co.student_capacity,0) AS student_capacity
            FROM public.requirement_change_requests r
            LEFT JOIN public.course_requirements req
              ON req.user_id=r.user_id AND req.course_id=r.course_id AND req.semester=r.semester
            LEFT JOIN public.course_offerings co
              ON co.course_id=r.course_id AND LOWER(co.semester)=LOWER(r.semester)
            WHERE r.request_id=? AND r.status='Pending'
            FOR UPDATE OF r
        ", [$requestId]);
    }

    /**
     * Set a pending request to 'Approved' or 'Rejected'.
     *
     * @return int Rows updated (0 when the request is no longer pending).
     */
    public function review(int $requestId, string $status, ?string $adminResponse): int
    {
        return $this->execute("
            UPDATE public.requirement_change_requests
            SET status=?, admin_response=?, reviewed_at=CURRENT_TIMESTAMP
            WHERE request_id=? AND status='Pending'
        ", [$status, $adminResponse, $requestId]);
    }
}
