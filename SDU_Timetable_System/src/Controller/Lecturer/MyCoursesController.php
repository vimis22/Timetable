<?php

namespace App\Controller\Lecturer;

use App\Controller\Controller;
use App\Core\Auth;
use App\Repository\LecturerCourseRepository;
use App\Support\Json;
use App\Support\Schedule;

/**
 * my-courses.php – the lecturer's assigned courses for a semester, with a
 * read-only view of submitted requirements.
 */
final class MyCoursesController extends Controller
{
    /** Background / text colours for priority 1, 2 and 3+ time pills. */
    private const PRIORITY_COLORS = ['#075b42', '#279b68', '#a9dcc0'];
    private const PRIORITY_TEXT_COLORS = ['#fff', '#fff', '#174b35'];

    public function handle(): void
    {
        $userId = Auth::requireLecturer();
        $courseRepo = new LecturerCourseRepository($this->db());

        $semesters = $courseRepo->semestersFor($userId);
        $selectedSemester = $this->chooseOption($semesters, $_GET['semester'] ?? ($semesters[0] ?? ''));

        $courses = $selectedSemester !== ''
            ? $courseRepo->coursesWithRequirements($userId, $selectedSemester)
            : [];

        foreach ($courses as &$course) {
            $course['modal_id'] = 'requirements-' . (int)$course['course_id'] . '-' . rawurlencode((string)$course['semester']);
            $course['requirements'] = empty($course['requirement_id']) ? null : $this->presentRequirements($course);
        }
        unset($course);

        $this->render('lecturer/my-courses', [
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'courses' => $courses,
        ]);
    }

    /**
     * Prepare the submitted requirements of one course for the modal.
     */
    private function presentRequirements(array $course): array
    {
        $times = [];
        foreach (Json::toArray($course['preferred_times'] ?? null) as $index => $time) {
            $colour = min((int)$index, 2);
            $times[] = [
                'priority' => (int)$index + 1,
                'day' => $time['day'] ?? '',
                'slot_text' => Schedule::slotHours($time['slot'] ?? ''),
                'background' => self::PRIORITY_COLORS[$colour],
                'color' => self::PRIORITY_TEXT_COLORS[$colour],
            ];
        }

        $quantities = Json::toArray($course['equipment_quantities'] ?? null);
        $equipmentLines = [];
        foreach (Json::toArray($course['required_equipment'] ?? null) as $item) {
            if (!is_string($item)) {
                continue;
            }
            $qty = $quantities[$item] ?? null;
            $equipmentLines[] = $item . ($qty !== null && $qty !== '' ? ' (quantity: ' . $qty . ')' : '');
        }

        return [
            'times' => $times,
            'equipment_text' => $equipmentLines ? implode(', ', $equipmentLines) : '',
            'change_url' => 'course-requirements.php?course_id=' . urlencode((string)$course['course_id'])
                . '&semester=' . urlencode((string)$course['semester']) . '&open_request=1',
        ];
    }
}
