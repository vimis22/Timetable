<?php

namespace App\Repository;

/**
 * Course requirements submitted by lecturers (course_requirements).
 */
class RequirementRepository extends Repository
{
    /**
     * Whether the lecturer has already submitted requirements for the course.
     */
    public function exists(int $userId, int $courseId, string $semester): bool
    {
        return (bool)$this->fetchValue(
            "SELECT requirement_id
             FROM course_requirements
             WHERE user_id = ?
               AND course_id = ?
               AND semester = ?
             LIMIT 1",
            [$userId, $courseId, $semester]
        );
    }

    /**
     * requirement_id and preferred_times of the submitted requirements.
     */
    public function findSummary(int $userId, int $courseId, string $semester): ?array
    {
        return $this->fetchOne(
            "SELECT requirement_id, preferred_times
             FROM course_requirements
             WHERE user_id = ?
               AND course_id = ?
               AND semester = ?
             LIMIT 1",
            [$userId, $courseId, $semester]
        );
    }

    /**
     * Full requirements row, or null.
     */
    public function find(int $userId, int $courseId, string $semester): ?array
    {
        return $this->fetchOne(
            "SELECT *
             FROM course_requirements
             WHERE user_id = ?
               AND course_id = ?
               AND semester = ?",
            [$userId, $courseId, $semester]
        );
    }

    /**
     * Insert requirements once. ON CONFLICT DO NOTHING prevents overwriting if
     * two submissions happen at almost the same time.
     *
     * @return bool True when a new row was inserted.
     */
    public function insertOnce(array $data): bool
    {
        $inserted = $this->execute("
            INSERT INTO course_requirements (
                user_id,
                course_id,
                semester,
                preferred_times,
                classroom_type,
                minimum_capacity,
                required_equipment,
                equipment_quantities,
                room_features,
                preferred_building,
                seat_columns,
                special_requirements,
                updated_at
            )
            VALUES (
                ?, ?, ?, ?::jsonb, ?, ?, ?::jsonb,
                ?::jsonb, ?, ?, ?, ?, CURRENT_TIMESTAMP
            )
            ON CONFLICT (user_id, course_id, semester)
            DO NOTHING
        ", [
            $data['user_id'],
            $data['course_id'],
            $data['semester'],
            json_encode($data['preferred_times']),
            $data['classroom_type'],
            $data['minimum_capacity'],
            json_encode($data['required_equipment']),
            json_encode($data['equipment_quantities']),
            $data['room_features'],
            $data['preferred_building'],
            $data['seat_columns'],
            $data['special_requirements'],
        ]);

        return $inserted === 1;
    }
}
