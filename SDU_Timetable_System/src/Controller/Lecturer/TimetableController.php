<?php

namespace App\Controller\Lecturer;

use App\Controller\Controller;
use App\Core\Auth;
use App\Repository\LecturerCourseRepository;
use App\Service\TimetableService;
use App\Support\Schedule;

/**
 * timetable.php – the lecturer's weekly timetable for a semester.
 */
final class TimetableController extends Controller
{
    public function handle(): void
    {
        $userId = Auth::requireLecturer();
        $courseRepo = new LecturerCourseRepository($this->db());
        $timetable = new TimetableService();

        $semesters = $courseRepo->semestersFor($userId);
        $selectedSemester = $this->chooseOption($semesters, $_GET['semester'] ?? ($semesters[0] ?? ''));

        $allocations = $selectedSemester !== ''
            ? $timetable->groupSessions($courseRepo->allocatedSessions($userId, $selectedSemester))
            : [];

        $this->render('lecturer/timetable', [
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'days' => Schedule::DAYS,
            'hours' => TimetableService::HOURS,
            'rowspan' => TimetableService::SESSION_ROWS,
            'allocations' => $allocations,
            'courseColourMap' => $timetable->courseColours($allocations),
        ]);
    }
}
