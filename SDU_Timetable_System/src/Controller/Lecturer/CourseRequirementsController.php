<?php

namespace App\Controller\Lecturer;

use App\Controller\Controller;
use App\Core\Auth;
use App\Repository\AllocationRepository;
use App\Repository\ChangeRequestRepository;
use App\Repository\ClassroomRepository;
use App\Repository\ClassroomRequestRepository;
use App\Repository\LecturerCourseRepository;
use App\Repository\RequirementRepository;
use App\Repository\SettingsRepository;
use App\Service\CourseRequirementService;
use App\Service\DeadlineService;
use App\Support\Json;

/**
 * course-requirements.php – submit requirements for one course (once),
 * send a classroom allocation request, or request changes.
 */
final class CourseRequirementsController extends Controller
{
    public function handle(): void
    {
        $userId = Auth::requireLecturer();
        date_default_timezone_set('Europe/Copenhagen');

        $courseId = filter_input(INPUT_GET, 'course_id', FILTER_VALIDATE_INT);
        $semester = $_GET['semester'] ?? '';

        if (!$courseId || $semester === '') {
            exit('Course information is missing. Please return to My Courses.');
        }

        $pdo = $this->db();
        $course = (new LecturerCourseRepository($pdo))->findAssignedCourse($userId, $courseId, $semester);
        if (!$course) {
            exit('You are not assigned to this course.');
        }

        $requirementRepo = new RequirementRepository($pdo);
        $classroomRequestRepo = new ClassroomRequestRepository($pdo);
        $service = new CourseRequirementService(
            $requirementRepo,
            $classroomRequestRepo,
            new ChangeRequestRepository($pdo),
            new DeadlineService(new SettingsRepository($pdo))
        );

        $deadline = $service->deadline();
        $buildingOptions = (new ClassroomRepository($pdo))->buildingNames();

        $message = '';
        $messageType = 'success';
        $openRequestModal = false;

        if ($this->isPost()) {
            $result = null;
            switch ($_POST['action'] ?? '') {
                case 'save_requirements':
                    $result = $service->saveRequirements($userId, $courseId, $semester, $_POST, $buildingOptions);
                    break;
                case 'submit_classroom_request':
                    $result = $service->submitClassroomRequest($userId, $courseId, $semester);
                    break;
                case 'request_change':
                    $result = $service->requestChange($userId, $courseId, $semester, $_POST);
                    break;
            }

            if ($result !== null) {
                $message = $result->message;
                $messageType = $result->type;
                $openRequestModal = (bool)$result->get('open_modal', false);
            }
        }

        // Saved requirements are only used for status checks; they are not
        // displayed to the lecturer after submission.
        $requirements = $requirementRepo->find($userId, $courseId, $semester) ?: [];

        $classroomRequest = null;
        $classroomAllocation = null;
        if (!empty($requirements['requirement_id'])) {
            $classroomRequest = $classroomRequestRepo->findByRequirement((int)$requirements['requirement_id']);
            if ($classroomRequest) {
                $classroomAllocation = (new AllocationRepository($pdo))->findForRequest((int)$classroomRequest['request_id']);
            }
        }

        $this->render('lecturer/course-requirements', [
            'course' => $course,
            'courseId' => $courseId,
            'semester' => $semester,
            'formAction' => 'course-requirements.php?course_id=' . $courseId . '&semester=' . urlencode($semester),
            'deadlineText' => $deadline['text'],
            'deadlinePassed' => $deadline['passed'],
            'message' => $message,
            'messageType' => $messageType,
            'openRequestModal' => $openRequestModal,
            'alreadySubmitted' => !empty($requirements),
            'classroomRequest' => $classroomRequest,
            'classroomAllocation' => $classroomAllocation,
            'savedTimes' => Json::toArray($requirements['preferred_times'] ?? '[]'),
            'equipmentOptions' => CourseRequirementService::EQUIPMENT_OPTIONS,
            'classroomTypes' => CourseRequirementService::CLASSROOM_TYPES,
            'buildingOptions' => $buildingOptions,
        ]);
    }
}
