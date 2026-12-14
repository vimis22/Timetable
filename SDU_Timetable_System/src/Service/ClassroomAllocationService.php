<?php

namespace App\Service;

use App\Core\Transaction;
use App\Repository\AllocationRepository;
use App\Repository\ClassroomRepository;
use App\Repository\ClassroomRequestRepository;
use App\Support\Schedule;
use PDO;
use RuntimeException;

/**
 * Admin review of classroom requests: room suggestions, allocation and rejection.
 *
 * Failed actions throw RuntimeException with a user-facing message.
 */
class ClassroomAllocationService
{
    /** @var PDO */
    private $pdo;
    /** @var ClassroomRequestRepository */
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
        $this->requests = new ClassroomRequestRepository($pdo);
        $this->allocations = new AllocationRepository($pdo);
        $this->classrooms = new ClassroomRepository($pdo);
        $this->matcher = new RoomMatcher();
    }

    public function reject(int $requestId, string $notes, int $adminId): void
    {
        if (!$this->requests->reject($requestId, $notes !== '' ? $notes : null, $adminId)) {
            throw new RuntimeException('This request is no longer pending.');
        }
    }

    /**
     * Allocate a classroom at one of the lecturer's preferred times.
     *
     * @param mixed $roomId         Raw classroom_id (validated here).
     * @param mixed $preferredIndex Raw index into the preferred times.
     */
    public function allocate(int $requestId, $roomId, $preferredIndex, string $adminNote, int $adminId): void
    {
        if (!$roomId || $preferredIndex === false || $preferredIndex === null || $preferredIndex < 0) {
            throw new RuntimeException('Choose a room and preferred time.');
        }
        if ($adminNote === '') {
            throw new RuntimeException('Please enter an Admin note to send to the lecturer.');
        }

        Transaction::run($this->pdo, function () use ($requestId, $roomId, $preferredIndex, $adminNote, $adminId) {
            $request = $this->requests->findPendingWithRequirementsForUpdate($requestId);
            if (!$request) {
                throw new RuntimeException('This request is no longer pending.');
            }

            $times = Schedule::parseStoredTimes($request['preferred_times']);
            if (!isset($times[$preferredIndex])) {
                throw new RuntimeException('Selected time is not one of the lecturer’s preferences.');
            }

            $room = $this->classrooms->findActive($roomId);
            if (!$room) {
                throw new RuntimeException('Selected room is inactive or unavailable.');
            }
            if ($this->matcher->assess($room, $request)['percent'] < RoomMatcher::MINIMUM_PERCENT) {
                throw new RuntimeException('Choose an alternative classroom matching at least 50% of the requirements.');
            }

            $courseId = (int)$request['course_id'];
            $semester = (string)$request['semester'];
            $day = $times[$preferredIndex]['day'];
            $slot = $times[$preferredIndex]['slot'];
            $when = $day . ' during ' . Schedule::sessionLabel($slot);

            if ($this->allocations->roomOccupied($roomId, $semester, $day, $slot)) {
                throw new RuntimeException('Classroom conflict: this room is already allocated on ' . $when . '. Choose another room or time.');
            }
            if ($this->allocations->courseOccupied($courseId, $semester, $day, $slot)) {
                throw new RuntimeException('This course already has a classroom allocation at that day and time.');
            }
            if ($this->allocations->mandatoryCourseConflict($courseId, $semester, $day, $slot)) {
                throw new RuntimeException('Mandatory-course conflict: another mandatory course in the same department and term is already scheduled on ' . $when . '. Select a different day or time.');
            }

            $this->allocations->create($requestId, $roomId, $courseId, $semester, $day, $slot, $adminId);

            if (!$this->requests->markAllocated($requestId, $adminNote, $adminId)) {
                throw new RuntimeException('Request status changed before allocation completed.');
            }
        });
    }

    /**
     * For each pending request: active rooms matching at least 50% of the
     * requirements that are free during at least one preferred time.
     *
     * @return array<int, array{full: array[], alternatives: array[]}> keyed by request_id.
     */
    public function suggestions(array $requests): array
    {
        $activeRooms = $this->classrooms->allActiveWithInventory();
        $suggestions = [];

        foreach ($requests as $request) {
            if ($request['status'] !== 'Pending') {
                continue;
            }

            $groups = ['full' => [], 'alternatives' => []];
            $times = Schedule::parseStoredTimes($request['preferred_times']);

            foreach ($activeRooms as $room) {
                $assessment = $this->matcher->assess($room, $request);
                if ($assessment['percent'] < RoomMatcher::MINIMUM_PERCENT) {
                    continue;
                }

                $freePreferences = [];
                foreach ($times as $index => $time) {
                    if ($this->allocations->isSlotFree((int)$room['classroom_id'], (int)$request['course_id'], (string)$request['semester'], $time['day'], $time['slot'])) {
                        $freePreferences[] = $index;
                    }
                }
                if (!$freePreferences) {
                    continue;
                }

                $room['_match_percent'] = $assessment['percent'];
                $room['_matched_requirements'] = $assessment['met'];
                $room['_missed_requirements'] = $assessment['missed'];
                $room['_free_preferences'] = $freePreferences;

                $groups[$assessment['percent'] === 100 ? 'full' : 'alternatives'][] = $room;
            }

            usort($groups['alternatives'], static function ($a, $b) {
                return $b['_match_percent'] <=> $a['_match_percent'];
            });

            $suggestions[$request['request_id']] = $groups;
        }

        return $suggestions;
    }
}
