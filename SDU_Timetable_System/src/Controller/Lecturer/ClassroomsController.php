<?php

namespace App\Controller\Lecturer;

use App\Controller\Controller;
use App\Core\Auth;
use App\Repository\AllocationRepository;

/**
 * lecturer-classrooms.php – classrooms and times allocated to the lecturer.
 */
final class ClassroomsController extends Controller
{
    public function handle(): void
    {
        $userId = Auth::requireLecturer();
        $allocationRepo = new AllocationRepository($this->db());

        $semesters = $allocationRepo->allocatedSemestersForLecturer($userId);
        $selectedSemester = $this->chooseOption($semesters, trim((string)($_GET['semester'] ?? '')));

        $allocations = $selectedSemester !== ''
            ? $allocationRepo->allocationsForLecturer($userId, $selectedSemester)
            : [];

        $this->render('lecturer/classrooms', [
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'allocations' => $allocations,
        ]);
    }
}
