<?php

namespace App\Service;

use App\Repository\LecturerRepository;
use App\Support\Semester;

/**
 * Read model for the admin "Lecturers List": filtering, department options
 * and each lecturer's courses grouped by term.
 */
class LecturerDirectoryService
{
    /** @var LecturerRepository */
    private $lecturers;

    public function __construct(LecturerRepository $lecturers)
    {
        $this->lecturers = $lecturers;
    }

    /**
     * Distinct non-empty departments, naturally sorted.
     *
     * @return string[]
     */
    public function departmentOptions(array $lecturers): array
    {
        $options = [];
        foreach ($lecturers as $lecturer) {
            $dept = trim((string)($lecturer['department'] ?? ''));
            if ($dept !== '') {
                $options[$dept] = $dept;
            }
        }

        $options = array_values($options);
        sort($options, SORT_NATURAL | SORT_FLAG_CASE);

        return $options;
    }

    /**
     * Lecturers matching the department (case-insensitive) and a name/email search.
     */
    public function filter(array $lecturers, string $department, string $search): array
    {
        return array_values(array_filter($lecturers, static function ($lecturer) use ($department, $search) {
            $lecturerDepartment = trim((string)($lecturer['department'] ?? ''));

            if ($department !== '' && strcasecmp($lecturerDepartment, $department) !== 0) {
                return false;
            }

            if ($search !== '') {
                $name = (string)($lecturer['full_name'] ?? '');
                $email = (string)($lecturer['email'] ?? '');
                if (stripos($name, $search) === false && stripos($email, $search) === false) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * lecturerId => term => list of {course_code, course_name, schedules[]}.
     */
    public function courseDetails(): array
    {
        $details = [];

        foreach ($this->lecturers->courseAssignmentsWithAllocations() as $row) {
            $lecturerId = (string)$row['user_id'];
            $term = trim((string)($row['semester'] ?? 'Term not specified'));
            if ($term === '') {
                $term = 'Term not specified';
            }
            $term = Semester::normalizeSpelling($term);

            $courseCode = (string)($row['course_code'] ?? '');
            if (!isset($details[$lecturerId][$term][$courseCode])) {
                $details[$lecturerId][$term][$courseCode] = [
                    'course_code' => $courseCode,
                    'course_name' => (string)($row['course_name'] ?? ''),
                    'schedules' => [],
                ];
            }

            if (!empty($row['day']) && !empty($row['slot'])) {
                $slot = strtolower((string)$row['slot']);
                $slotLabel = $slot === 'morning'
                    ? '08:00–12:00'
                    : ($slot === 'afternoon' ? '12:00–16:00' : (string)$row['slot']);

                $room = trim((string)($row['building_name'] ?? '') . ' ' . (string)($row['room_number'] ?? ''));
                if (trim((string)($row['campus'] ?? '')) !== '') {
                    $room .= ' · ' . trim((string)$row['campus']);
                }

                $details[$lecturerId][$term][$courseCode]['schedules'][] = [
                    'schedule' => (string)$row['day'] . ' · ' . $slotLabel,
                    'classroom' => ($room !== '' ? $room : 'Room not specified'),
                    'room_number' => (string)($row['room_number'] ?? ''),
                    'building_name' => (string)($row['building_name'] ?? ''),
                ];
            }
        }

        foreach ($details as &$termGroups) {
            foreach ($termGroups as &$courseRows) {
                $courseRows = array_values($courseRows);
            }
            unset($courseRows);
        }
        unset($termGroups);

        return $details;
    }
}
