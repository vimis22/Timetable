<?php

namespace App\Controller\Admin;

use App\Controller\Controller;
use App\Core\Auth;
use App\Repository\AllocationRepository;
use App\Repository\ClassroomRepository;
use PDOException;

/**
 * admin-all-classrooms.php – classroom directory with a weekly occupancy view.
 */
final class ClassroomsController extends Controller
{
    public function handle(): void
    {
        Auth::requireAdmin();
        $pdo = $this->db();

        $classrooms = [];
        $buildings = [];
        $classroomLoadError = false;
        try {
            $classrooms = (new ClassroomRepository($pdo))->allActive();
            foreach ($classrooms as $classroom) {
                $building = trim((string)($classroom['building_name'] ?? ''));
                if ($building !== '') {
                    $buildings[$building] = $building;
                }
            }
            natcasesort($buildings);
        } catch (PDOException $e) {
            $classroomLoadError = true;
        }

        $semesterOptions = [];
        $classroomAllocations = [];
        $allocationLoadError = false;
        try {
            $allocationRepo = new AllocationRepository($pdo);
            $semesterOptions = $allocationRepo->knownSemesters();
            $classroomAllocations = $allocationRepo->allWithCourseAndLecturer();
        } catch (PDOException $e) {
            $allocationLoadError = true;
        }

        $this->render('admin/classrooms', [
            'adminName' => $_SESSION['full_name'] ?? 'Administrator',
            'classrooms' => $classrooms,
            'buildings' => $buildings,
            'classroomLoadError' => $classroomLoadError,
            'semesterOptions' => $semesterOptions,
            'classroomAllocations' => $classroomAllocations,
            'allocationLoadError' => $allocationLoadError,
        ]);
    }
}
