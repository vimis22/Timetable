<?php

namespace App\Repository;

use App\Support\Semester;

/**
 * Course catalog (courses) and per-semester offerings (course_offerings).
 *
 * Semesters are always compared in canonical form (see Semester::sql()).
 */
class CourseRepository extends Repository
{
    // ---------------------------------------------------------------- courses

    public function findByCodeForUpdate(string $courseCode): ?array
    {
        return $this->fetchOne(
            "SELECT course_id, course_name, credits FROM courses WHERE UPPER(TRIM(course_code)) = ? LIMIT 1 FOR UPDATE",
            [$courseCode]
        );
    }

    public function lockForUpdate(int $courseId): ?array
    {
        return $this->fetchOne("SELECT course_id, course_code, department FROM courses WHERE course_id = ? FOR UPDATE", [$courseId]);
    }

    public function exists(int $courseId): bool
    {
        return (bool)$this->fetchValue('SELECT 1 FROM courses WHERE course_id = ?', [$courseId]);
    }

    /**
     * Is the course code (case-insensitive) used by a different course?
     */
    public function codeTakenByOther(string $courseCode, int $courseId): bool
    {
        return (bool)$this->fetchValue(
            'SELECT 1 FROM courses WHERE lower(course_code) = lower(?) AND course_id <> ? LIMIT 1',
            [$courseCode, $courseId]
        );
    }

    /**
     * @return int The new course_id.
     */
    public function create(string $code, string $name, string $department, int $credits, int $termNumber, string $courseType): int
    {
        $stmt = $this->pdo->prepare("INSERT INTO courses (course_code, course_name, department, credits, term_number, course_type) VALUES (?, ?, ?, ?, ?, ?) RETURNING course_id");
        $stmt->execute([$code, $name, $department, $credits, $termNumber, $courseType]);

        return (int)$stmt->fetchColumn();
    }

    public function updateClassification(int $courseId, string $department, int $termNumber, string $courseType): void
    {
        $this->execute("UPDATE courses SET department = ?, term_number = ?, course_type = ? WHERE course_id = ?", [$department, $termNumber, $courseType, $courseId]);
    }

    public function updateDetails(int $courseId, string $code, string $name, string $department, ?int $termNumber, string $courseType, float $credits): void
    {
        $this->execute('
            UPDATE courses
               SET course_code = ?,
                   course_name = ?,
                   department = ?,
                   term_number = ?,
                   course_type = ?,
                   credits = ?
             WHERE course_id = ?
        ', [$code, $name, $department, $termNumber, $courseType, $credits, $courseId]);
    }

    /**
     * Delete a course. Lecturer assignments, change requests and requirements
     * use restrictive foreign keys, so they are deleted explicitly first;
     * offerings, classroom requests and allocations cascade in the schema.
     * User accounts are NOT deleted. Call inside a transaction.
     *
     * @return int Number of deleted course rows.
     */
    public function deleteWithRecords(int $courseId): int
    {
        $this->execute("DELETE FROM lecturer_courses WHERE course_id = ?", [$courseId]);
        $this->execute("DELETE FROM requirement_change_requests WHERE course_id = ?", [$courseId]);
        $this->execute("DELETE FROM course_requirements WHERE course_id = ?", [$courseId]);

        return $this->execute("DELETE FROM courses WHERE course_id = ?", [$courseId]);
    }

    /**
     * @return int[] Every course id, ordered by course code.
     */
    public function allIds(): array
    {
        return array_map('intval', $this->fetchColumn('SELECT course_id FROM courses ORDER BY course_code'));
    }

    /**
     * Catalog for the bulk semester setup, with the most recent known capacity.
     */
    public function catalogWithDefaultCapacity(): array
    {
        return $this->fetchAll("SELECT c.course_id, c.course_code, c.course_name, c.department, c.credits, (SELECT co.student_capacity FROM course_offerings co WHERE co.course_id = c.course_id AND co.student_capacity IS NOT NULL ORDER BY co.offering_id DESC LIMIT 1) AS default_capacity FROM courses c ORDER BY c.course_code");
    }

    // -------------------------------------------------------------- offerings

    /**
     * Distinct raw semester values of all offerings, alphabetically.
     *
     * @return string[]
     */
    public function offeringSemesters(): array
    {
        return $this->fetchColumn("SELECT DISTINCT semester FROM course_offerings WHERE semester IS NOT NULL AND trim(semester) <> '' ORDER BY semester");
    }

    public function offeringExists(int $courseId, string $semester): bool
    {
        return (bool)$this->fetchValue("SELECT 1 FROM course_offerings WHERE course_id = ? AND " . Semester::sql('semester') . " = ? LIMIT 1", [$courseId, $semester]);
    }

    /**
     * @return int|false
     */
    public function findOfferingId(int $courseId, string $semester)
    {
        return $this->fetchValue("SELECT offering_id FROM course_offerings WHERE course_id = ? AND " . Semester::sql('semester') . " = ? LIMIT 1", [$courseId, $semester]);
    }

    public function isOfferedAndActive(int $courseId, string $semester): bool
    {
        return (bool)$this->fetchValue("SELECT 1 FROM course_offerings WHERE course_id = ? AND is_muted = FALSE AND " . Semester::sql('semester') . " = ? LIMIT 1", [$courseId, $semester]);
    }

    public function createOffering(int $courseId, string $semester, int $capacity): void
    {
        $this->execute("INSERT INTO course_offerings (course_id, semester, student_capacity) VALUES (?, ?, ?)", [$courseId, $semester, $capacity]);
    }

    /**
     * @param string $muted 'true' or 'false'.
     */
    public function insertOffering(int $courseId, string $semester, string $muted, ?int $capacity): void
    {
        $this->execute("INSERT INTO course_offerings (course_id, semester, is_muted, student_capacity) VALUES (?, ?, ?, ?)", [$courseId, $semester, $muted, $capacity]);
    }

    /**
     * Set the muted flag and, when given, the capacity of one offering.
     *
     * @param string $muted 'true' or 'false'.
     */
    public function updateOffering(int $offeringId, string $muted, ?int $capacity): void
    {
        $this->execute("UPDATE course_offerings SET is_muted = ?, student_capacity = COALESCE(?, student_capacity) WHERE offering_id = ?", [$muted, $capacity, $offeringId]);
    }

    /**
     * @param string $muted 'true' or 'false'.
     */
    public function setOfferingMuted(int $courseId, string $semester, string $muted): void
    {
        $this->execute("UPDATE course_offerings SET is_muted = ? WHERE course_id = ? AND " . Semester::sql('semester') . " = ?", [$muted, $courseId, $semester]);
    }

    /**
     * @return mixed Raw is_muted value of the offering (false when none).
     */
    public function offeringMutedValue(int $courseId, string $semester)
    {
        return $this->fetchValue("SELECT is_muted FROM course_offerings WHERE course_id = ? AND " . Semester::sql('semester') . " = ? LIMIT 1", [$courseId, $semester]);
    }

    /**
     * @return int Rows updated.
     */
    public function updateOfferingCapacity(int $courseId, string $semester, int $capacity): int
    {
        return $this->execute("UPDATE course_offerings SET student_capacity = ? WHERE course_id = ? AND " . Semester::sql('semester') . " = ?", [$capacity, $courseId, $semester]);
    }

    /**
     * Offered (or muted) courses of a semester with their assigned lecturer.
     */
    public function offeringsForSemester(string $semester, bool $muted): array
    {
        return $this->fetchAll("
            SELECT DISTINCT ON (c.course_id)
                c.course_id,
                c.course_code,
                c.course_name,
                c.department,
                c.term_number,
                c.term_parity,
                c.course_type,
                c.credits,
                co.student_capacity,
                co.is_muted,
                lc.user_id AS assigned_user_id,
                u.full_name AS lecturer_name,
                u.username AS lecturer_username,
                u.email AS lecturer_email
            FROM course_offerings co
            JOIN courses c ON c.course_id = co.course_id
            LEFT JOIN lecturer_courses lc
              ON lc.course_id = co.course_id
             AND " . Semester::sql('lc.semester') . " = " . Semester::sql('co.semester') . "
            LEFT JOIN users u ON u.user_id = lc.user_id
            WHERE " . Semester::sql('co.semester') . " = :semester
              AND co.is_muted = :is_muted
            ORDER BY c.course_id, co.offering_id
        ", ['semester' => $semester, 'is_muted' => $muted ? 'true' : 'false']);
    }
}
