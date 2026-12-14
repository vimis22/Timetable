<?php

namespace App\Controller\Lecturer;

use App\Controller\Controller;
use App\Core\Auth;
use App\Repository\ChangeRequestRepository;
use App\Repository\ClassroomRequestRepository;
use App\Support\Json;

/**
 * my-requests.php – status of the lecturer's classroom requests and
 * requirement-change requests.
 */
final class MyRequestsController extends Controller
{
    public function handle(): void
    {
        $userId = Auth::requireLecturer();

        $classroomRequests = (new ClassroomRequestRepository($this->db()))->forLecturer($userId);
        foreach ($classroomRequests as &$request) {
            $request['preferences'] = Json::toArray($request['preferred_times']);
        }
        unset($request);

        $this->render('lecturer/my-requests', [
            'classroomRequests' => $classroomRequests,
            'requests' => (new ChangeRequestRepository($this->db()))->forLecturer($userId),
        ]);
    }
}
