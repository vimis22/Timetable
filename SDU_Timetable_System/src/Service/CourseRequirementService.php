<?php

namespace App\Service;

use App\Repository\ChangeRequestRepository;
use App\Repository\ClassroomRequestRepository;
use App\Repository\RequirementRepository;
use App\Support\Json;
use App\Support\Schedule;
use PDOException;

/**
 * Business rules for a lecturer's course requirements:
 * first-time submission (then locked), classroom allocation requests and
 * change requests for already-submitted requirements.
 */
class CourseRequirementService
{
    public const EQUIPMENT_OPTIONS = ['Projector', 'Smartboard', 'Whiteboard', 'Video conferencing'];

    public const CLASSROOM_TYPES = ['Computer Lab', 'Lecture Room', 'Seminar Room', 'Lecture Hall'];

    public const REQUEST_TYPES = ['Classroom change', 'Preferred time change'];

    /** Number of preferred times a lecturer must choose. */
    public const REQUIRED_TIMES = 3;

    /** Postgres unique-violation SQLSTATE. */
    private const UNIQUE_VIOLATION = '23505';

    /** @var RequirementRepository */
    private $requirements;
    /** @var ClassroomRequestRepository */
    private $classroomRequests;
    /** @var ChangeRequestRepository */
    private $changeRequests;
    /** @var DeadlineService */
    private $deadline;

    public function __construct(
        RequirementRepository $requirements,
        ClassroomRequestRepository $classroomRequests,
        ChangeRequestRepository $changeRequests,
        DeadlineService $deadline
    ) {
        $this->requirements = $requirements;
        $this->classroomRequests = $classroomRequests;
        $this->changeRequests = $changeRequests;
        $this->deadline = $deadline;
    }

    /**
     * The administrator's requirements deadline (shared by all lecturers).
     *
     * @return array{passed: bool, text: string} text is '' when no deadline is set.
     */
    public function deadline(): array
    {
        $timestamp = $this->deadline->timestamp();

        return [
            'passed' => $this->deadline->hasPassed($timestamp),
            'text' => $timestamp !== null ? date('d M Y, H:i', $timestamp) : '',
        ];
    }

    /**
     * First-time requirements submission. Requirements are insert-only: once
     * saved they can only be changed through a change request.
     *
     * @param array    $input           Raw form input ($_POST).
     * @param string[] $buildingOptions Valid building names.
     */
    public function saveRequirements(int $userId, int $courseId, string $semester, array $input, array $buildingOptions): ActionResult
    {
        if ($this->deadline()['passed']) {
            return ActionResult::error('The course requirements deadline has passed. Please contact the administrator.');
        }

        // Server-side lock: never update requirements that already exist.
        if ($this->requirements->exists($userId, $courseId, $semester)) {
            return ActionResult::error('Your requirements have already been submitted. You cannot make changes directly. Please use Request Changes.');
        }

        $data = $this->cleanRequirementInput($input, $buildingOptions);

        if ($data['preferred_building'] === '') {
            return ActionResult::error('Please select a valid preferred building.');
        }
        if (count($data['preferred_times']) !== self::REQUIRED_TIMES) {
            return ActionResult::error('Please add exactly three preferred teaching times.');
        }

        try {
            $inserted = $this->requirements->insertOnce($data + [
                'user_id' => $userId,
                'course_id' => $courseId,
                'semester' => $semester,
            ]);
        } catch (PDOException $ex) {
            return ActionResult::error('We could not save your requirements. Please try again or contact the administrator.');
        }

        return $inserted
            ? ActionResult::success('Your course requirements have been submitted. They are now locked and cannot be changed directly.')
            : ActionResult::error('Requirements were already submitted. You cannot save them again. Please use Request Changes.');
    }

    /**
     * Send the saved requirements to the administrator for classroom allocation.
     */
    public function submitClassroomRequest(int $userId, int $courseId, string $semester): ActionResult
    {
        $saved = $this->requirements->findSummary($userId, $courseId, $semester);
        if (!$saved) {
            return ActionResult::error('Please submit your course requirements before submitting a classroom request.');
        }

        $times = Schedule::unique(Schedule::sanitizeTimes(Json::toArray($saved['preferred_times'] ?? '[]')));
        if (count($times) !== self::REQUIRED_TIMES) {
            return ActionResult::error('Your saved requirements do not contain exactly three valid preferred times. Please contact the administrator.');
        }

        $requirementId = (int)$saved['requirement_id'];

        try {
            if ($this->classroomRequests->existsForRequirement($requirementId)) {
                return ActionResult::error('You have already submitted a classroom request for this course and semester.');
            }

            $this->classroomRequests->create($requirementId, $userId, $courseId, $semester, $times);
        } catch (PDOException $ex) {
            return ActionResult::error($ex->getCode() === self::UNIQUE_VIOLATION
                ? 'A classroom request has already been submitted for these requirements.'
                : 'We could not submit your classroom request. Please try again or contact the administrator.');
        }

        return ActionResult::success('Your classroom request has been submitted to the administrator.');
    }

    /**
     * Ask the administrator to change submitted requirements.
     * The result carries 'open_modal' => true when the form should be reopened.
     *
     * @param array $input Raw form input ($_POST).
     */
    public function requestChange(int $userId, int $courseId, string $semester, array $input): ActionResult
    {
        $requestType = $input['request_type'] ?? '';
        $reason = trim($input['reason'] ?? '');
        $requestedTimes = Schedule::unique(Schedule::sanitizeTimes(Json::toArray($input['requested_times'] ?? '[]')));
        $reopen = ['open_modal' => true];

        if (!$this->requirements->exists($userId, $courseId, $semester)) {
            return ActionResult::error('You must submit your course requirements before requesting a change.');
        }
        if (!in_array($requestType, self::REQUEST_TYPES, true) || mb_strlen($reason) < 5) {
            return ActionResult::error('Please choose a request type and explain why you need the change.', $reopen);
        }
        if ($requestType === 'Preferred time change' && count($requestedTimes) !== self::REQUIRED_TIMES) {
            return ActionResult::error('Please select exactly three new preferred teaching times.', $reopen);
        }

        // Only preferred-time requests carry new time choices.
        if ($requestType === 'Classroom change') {
            $requestedTimes = [];
        }

        try {
            $this->changeRequests->create($userId, $courseId, $semester, $requestType, mb_substr($reason, 0, 2000), $requestedTimes);
        } catch (PDOException $ex) {
            return ActionResult::error($ex->getCode() === self::UNIQUE_VIOLATION
                ? 'You already have a pending request of this type for this course and semester.'
                : 'We could not submit your request. Please try again or contact the administrator.', $reopen);
        }

        return ActionResult::success('Your change request has been sent to the administrator. You can follow its status under My Requests.');
    }

    /**
     * Validate and normalise the requirements form.
     */
    private function cleanRequirementInput(array $input, array $buildingOptions): array
    {
        $equipment = $input['equipment'] ?? [];
        $equipmentQuantities = $input['equipment_quantities'] ?? [];
        if (!is_array($equipment)) {
            $equipment = [];
        }
        if (!is_array($equipmentQuantities)) {
            $equipmentQuantities = [];
        }

        $cleanEquipment = array_values(array_intersect($equipment, self::EQUIPMENT_OPTIONS));

        $cleanQuantities = [];
        foreach ($cleanEquipment as $item) {
            $quantity = filter_var($equipmentQuantities[$item] ?? 1, FILTER_VALIDATE_INT);
            $cleanQuantities[$item] = max(1, min(100, $quantity ?: 1));
        }

        $classroomType = $input['classroom_type'] ?? '';
        if (!in_array($classroomType, self::CLASSROOM_TYPES, true)) {
            $classroomType = '';
        }

        $minimumCapacity = filter_var($input['minimum_capacity'] ?? '', FILTER_VALIDATE_INT);
        if ($minimumCapacity === false || $minimumCapacity < 1) {
            $minimumCapacity = null;
        }

        // Preferred building is required and must exist.
        $preferredBuilding = trim($input['preferred_building'] ?? '');
        if (!in_array($preferredBuilding, $buildingOptions, true)) {
            $preferredBuilding = '';
        }

        $seatColumns = filter_var($input['seat_columns'] ?? 2, FILTER_VALIDATE_INT);
        if (!in_array($seatColumns, [1, 2, 3], true)) {
            $seatColumns = 2;
        }

        return [
            'preferred_times' => Schedule::sanitizeTimes(Json::toArray($input['preferred_times'] ?? '[]')),
            'classroom_type' => $classroomType,
            'minimum_capacity' => $minimumCapacity,
            'required_equipment' => $cleanEquipment,
            'equipment_quantities' => $cleanQuantities,
            'room_features' => '', // Room Features were removed from the form.
            'preferred_building' => $preferredBuilding,
            'seat_columns' => $seatColumns,
            'special_requirements' => mb_substr(trim($input['special_requirements'] ?? ''), 0, 2000),
        ];
    }
}
