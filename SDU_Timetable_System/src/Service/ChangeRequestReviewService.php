<?php

namespace App\Service;

use App\Core\Transaction;
use App\Repository\AllocationRepository;
use App\Repository\ChangeRequestRepository;
use App\Repository\ClassroomRepository;
use App\Support\Schedule;
use PDO;
use RuntimeException;

/**
 * Admin review of lecturers' requirement-change requests. Approving a request
 * moves the course's current allocation to a new classroom and/or time.
 *
 * Failed actions throw RuntimeException with a user-facing message.
 */
class ChangeRequestReviewService
{
    public const TYPE_CLASSROOM = 'Classroom change';
    public const TYPE_TIME = 'Preferred time change';

    /** @var PDO */
    private $pdo;
    /** @var ChangeRequestRepository */
    private $requests;
    /** @var AllocationRepository */
    private $allocations;
    /** @var ClassroomRepository */
    private $classrooms;
    /** @var RoomMatcher */
    private $matcher;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->requests = new ChangeRequestRepository($pdo);
        $this->allocations = new AllocationRepository($pdo);
        $this->classrooms = new ClassroomRepository($pdo);
        $this->matcher = new RoomMatcher(true);
    }

    public function reject(int $requestId, string $adminResponse): void
    {
        if (!$this->requests->review($requestId, 'Rejected', $adminResponse !== '' ? $adminResponse : null)) {
            throw new RuntimeException('This request is no longer pending.');
        }
    }

    /**
     * Approve a classroom change (same day/time, new room) or a preferred-time
     * change (one of the requested times, possibly a new room).
     *
     * @param mixed $roomId    Raw classroom_id.
     * @param mixed $timeIndex Raw index into the requested times (-1 for classroom changes).
     * @return string Success message.
     */
    public function approve(int $requestId, string $requestType, $roomId, $timeIndex, string $adminResponse): string
    {
        if (!$roomId) {
            throw new RuntimeException('Please select a classroom.');
        }
        if ($timeIndex === false || $timeIndex === null) {
            throw new RuntimeException('Please select a preferred time.');
        }

        return Transaction::run($this->pdo, function () use ($requestId, $requestType, $roomId, $timeIndex, $adminResponse) {
            $request = $this->requests->findPendingWithRequirementsForUpdate($requestId);
            if (!$request) {
                throw new RuntimeException('This request is no longer pending.');
            }

            if ((string)$request['request_type'] !== $requestType) {
                throw new RuntimeException('The selected action does not match this request type.');
            }
            $isClassroomChange = $requestType === self::TYPE_CLASSROOM;

            $courseId = (int)$request['course_id'];
            $semester = (string)$request['semester'];

            $current = $this->allocations->latestForCourseForUpdate($courseId, $semester);
            if (!$current) {
                throw new RuntimeException('This course has no classroom allocation yet. Allocate a classroom through Classroom Requests first.');
            }
            $allocationId = (int)$current['allocation_id'];

            if ($isClassroomChange) {
                $day = (string)$current['day'];
                $slot = (string)$current['slot'];
            } else {
                $requestedTimes = Schedule::parseStoredTimes($request['requested_times'] ?? null, true);
                if (!isset($requestedTimes[$timeIndex])) {
                    throw new RuntimeException('Choose one of the lecturer’s submitted preferred times.');
                }
                $day = $requestedTimes[$timeIndex]['day'];
                $slot = $requestedTimes[$timeIndex]['slot'];
            }

            $room = $this->classrooms->findActive($roomId);
            if (!$room) {
                throw new RuntimeException('The selected classroom is inactive or does not exist.');
            }
            if ($this->matcher->assess($room, $request)['percent'] < RoomMatcher::MINIMUM_PERCENT) {
                throw new RuntimeException('The selected classroom matches less than 50% of the recorded requirements. Choose a better match or update the requirements first.');
            }
            if (!$this->allocations->isSlotFree($roomId, $courseId, $semester, $day, $slot, $allocationId)) {
                throw new RuntimeException($isClassroomChange
                    ? 'The selected classroom is occupied at the course’s current day and time. Choose another classroom.'
                    : 'That room/time is no longer available or conflicts with another course. Select another preferred time or classroom.');
            }

            $this->allocations->move($allocationId, $roomId, $day, $slot);

            if (!$this->requests->review($requestId, 'Approved', $adminResponse !== '' ? $adminResponse : null)) {
                throw new RuntimeException('The request status changed before approval completed.');
            }

            return $isClassroomChange
                ? 'Classroom change approved. The classroom allocation has been updated.'
                : 'Preferred time change approved. The course timetable allocation has been updated.';
        });
    }

    /**
     * For each pending request with a current allocation: rooms matching at
     * least 50% that are free at the relevant time(s), best match first.
     *
     * @return array<int, array[]> keyed by request_id.
     */
    public function roomOptions(array $requests): array
    {
        $activeRooms = $this->classrooms->allActiveWithInventory();
        $options = [];

        foreach ($requests as $request) {
            $id = (int)$request['request_id'];
            $options[$id] = [];
            if ($request['status'] !== 'Pending' || empty($request['allocation_id'])) {
                continue;
            }

            $isClassroomChange = $request['request_type'] === self::TYPE_CLASSROOM;
            $times = $isClassroomChange
                ? [['day' => $request['current_day'], 'slot' => $request['current_slot']]]
                : Schedule::parseStoredTimes($request['requested_times'] ?? null, true);

            foreach ($activeRooms as $room) {
                if ($isClassroomChange && (int)$room['classroom_id'] === (int)$request['current_classroom_id']) {
                    continue;
                }

                $assessment = $this->matcher->assess($room, $request);
                if ($assessment['percent'] < RoomMatcher::MINIMUM_PERCENT) {
                    continue;
                }

                $freeIndexes = [];
                foreach ($times as $index => $time) {
                    if ($this->allocations->isSlotFree((int)$room['classroom_id'], (int)$request['course_id'], (string)$request['semester'], (string)$time['day'], (string)$time['slot'], (int)$request['allocation_id'])) {
                        $freeIndexes[] = $index;
                    }
                }
                if (!$freeIndexes) {
                    continue;
                }

                $room['_match_percent'] = $assessment['percent'];
                $room['_missed'] = $assessment['missed'];
                $room['_free_indexes'] = $freeIndexes;
                $options[$id][] = $room;
            }

            usort($options[$id], static function ($a, $b) {
                return $b['_match_percent'] <=> $a['_match_percent'];
            });
        }

        return $options;
    }
}
