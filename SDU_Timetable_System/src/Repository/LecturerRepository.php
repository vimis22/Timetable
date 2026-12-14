<?php

namespace App\Repository;

use PDO;

/**
 * Lecturer accounts (users with role_id = 2) as managed by the administrator.
 */
class LecturerRepository extends Repository
{
    public const ROLE_ID = 2;

    /**
     * All lecturer accounts ordered by name.
     */
    public function all(): array
    {
        return $this->fetchAll("
            SELECT user_id, full_name, username, email, department
            FROM users
            WHERE role_id = 2
            ORDER BY full_name, username
        ");
    }

    /**
     * Column names of the users table in the current schema.
     *
     * @return string[]
     */
    public function userTableColumns(): array
    {
        return $this->fetchColumn("
            SELECT column_name
            FROM information_schema.columns
            WHERE table_schema = current_schema()
              AND table_name = 'users'
        ");
    }

    public function usernameExists(string $username): bool
    {
        return (bool)$this->fetchValue(
            "SELECT user_id FROM users WHERE LOWER(username) = LOWER(:username) LIMIT 1",
            ['username' => $username]
        );
    }

    public function emailExists(string $email): bool
    {
        return (bool)$this->fetchValue(
            "SELECT user_id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1",
            ['email' => $email]
        );
    }

    /**
     * @param string $passwordColumn Name of the password column (validated by the caller).
     */
    public function create(string $passwordColumn, string $username, string $passwordHash, string $fullName, string $email, string $department): void
    {
        $this->execute("
            INSERT INTO users
                (username, {$passwordColumn}, full_name, email, role_id, department)
            VALUES
                (:username, :password_value, :full_name, :email, 2, :department)
        ", [
            'username' => $username,
            'password_value' => $passwordHash,
            'full_name' => $fullName,
            'email' => $email,
            'department' => $department,
        ]);
    }

    /**
     * Delete a lecturer account and every lecturer-owned row, in one transaction.
     * Administrator accounts can never be deleted this way.
     *
     * @throws \Throwable When anything fails (the transaction is rolled back).
     */
    public function deleteWithOwnedRecords(int $lecturerId): void
    {
        $this->pdo->beginTransaction();

        try {
            if (!$this->fetchValue("SELECT user_id FROM users WHERE user_id = ? AND role_id = 2 FOR UPDATE", [$lecturerId])) {
                throw new \RuntimeException('The lecturer account was not found.');
            }

            // Allocations tied to this lecturer's classroom requests go first.
            $this->execute("
                DELETE FROM classroom_allocations
                WHERE request_id IN (
                    SELECT request_id FROM classroom_requests WHERE user_id = ?
                )
            ", [$lecturerId]);

            // Lecturer-specific requests, requirements and course assignments.
            $this->execute("DELETE FROM classroom_requests WHERE user_id = ?", [$lecturerId]);
            $this->execute("DELETE FROM course_requirements WHERE user_id = ?", [$lecturerId]);
            $this->execute("DELETE FROM lecturer_courses WHERE user_id = ?", [$lecturerId]);

            // Any other table with a user_id column (request/history rows etc.).
            $ownedTables = $this->pdo->query("
                SELECT table_name
                FROM information_schema.columns
                WHERE table_schema = current_schema()
                  AND column_name = 'user_id'
                  AND table_name NOT IN ('users', 'classroom_requests', 'course_requirements', 'lecturer_courses')
                GROUP BY table_name
            ")->fetchAll(PDO::FETCH_COLUMN);

            foreach ($ownedTables as $ownedTable) {
                // Quote identifiers obtained from the current schema metadata.
                $quotedTable = '"' . str_replace('"', '""', $ownedTable) . '"';
                $this->execute("DELETE FROM {$quotedTable} WHERE user_id = ?", [$lecturerId]);
            }

            if ($this->execute("DELETE FROM users WHERE user_id = ? AND role_id = 2", [$lecturerId]) !== 1) {
                throw new \RuntimeException('The lecturer account could not be deleted.');
            }

            $this->pdo->commit();
        } catch (\Throwable $ex) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $ex;
        }
    }

    /**
     * Every lecturer course assignment with its allocated day/slot/room (if any).
     * Semesters are matched after normalising spellings such as "Autumn F26".
     */
    public function courseAssignmentsWithAllocations(): array
    {
        return $this->fetchAll("
            SELECT
                lc.user_id,
                lc.semester,
                c.course_code,
                c.course_name,
                ca.day,
                ca.slot,
                cl.room_number,
                cl.building_name,
                cl.campus
            FROM lecturer_courses lc
            JOIN courses c ON c.course_id = lc.course_id
            LEFT JOIN classroom_allocations ca
              ON ca.course_id = lc.course_id
             AND (CASE
                WHEN ca.semester ~* '^(autumn|fall)([ -]?f)?[ -]?[0-9]{2}$' THEN 'Autumn-F' || right(ca.semester, 2)
                WHEN ca.semester ~* '^winter([ -]?e)?[ -]?[0-9]{2}$' THEN 'Winter-E' || right(ca.semester, 2)
                ELSE ca.semester
             END) = (CASE
                WHEN lc.semester ~* '^(autumn|fall)([ -]?f)?[ -]?[0-9]{2}$' THEN 'Autumn-F' || right(lc.semester, 2)
                WHEN lc.semester ~* '^winter([ -]?e)?[ -]?[0-9]{2}$' THEN 'Winter-E' || right(lc.semester, 2)
                ELSE lc.semester
             END)
            LEFT JOIN classrooms cl ON cl.classroom_id = ca.classroom_id
            ORDER BY lc.user_id, lc.semester, c.course_code,
                CASE ca.day WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 ELSE 6 END,
                CASE ca.slot WHEN 'morning' THEN 1 WHEN 'afternoon' THEN 2 ELSE 3 END
        ");
    }

    /**
     * Lecturers that have a department (only they can be assigned to courses).
     */
    public function allWithDepartment(): array
    {
        return $this->fetchAll("
            SELECT user_id, full_name, username, email, department
            FROM users
            WHERE role_id = 2
              AND department IS NOT NULL
              AND trim(department) <> ''
            ORDER BY full_name, username
        ");
    }

    public function isLecturerInDepartment(int $lecturerId, string $department): bool
    {
        return (bool)$this->fetchValue("SELECT user_id FROM users WHERE user_id = ? AND role_id = 2 AND department = ?", [$lecturerId, $department]);
    }
}
