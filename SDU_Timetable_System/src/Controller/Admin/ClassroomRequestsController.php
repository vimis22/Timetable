<?php

namespace App\Controller\Admin;

use App\Controller\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Repository\ClassroomRequestRepository;
use App\Service\ClassroomAllocationService;
use App\Support\Schedule;
use RuntimeException;
use Throwable;

/**
 * admin-classroom-requests.php – review lecturer classroom requests,
 * compare matching rooms and allocate or reject.
 */
final class ClassroomRequestsController extends Controller
{
    private const CSRF_KEY = 'csrf_classroom_requests';
    private const STATUSES = ['Pending', 'Allocated', 'Rejected', 'All'];

    public function handle(): void
    {
        $adminId = Auth::requireAdmin();
        $csrfToken = Csrf::token(self::CSRF_KEY);
        $pdo = $this->db();
        $service = new ClassroomAllocationService($pdo);

        $message = '';
        $messageType = 'success';
        $postResultStatus = '';

        if ($this->isPost()) {
            try {
                $postResultStatus = $this->handleAction($service, $adminId);
                $message = $postResultStatus === 'Rejected'
                    ? 'Classroom request rejected. It is now shown under Rejected and All.'
                    : 'Classroom allocated successfully. It is now shown under Allocated and All.';
            } catch (Throwable $e) {
                $message = $e->getMessage();
                $messageType = 'error';
            }
        }

        // After an action, jump to the tab where the request now appears.
        $semesterFilter = trim((string)($_GET['semester'] ?? ''));
        $statusFilter = $postResultStatus !== '' ? $postResultStatus : (string)($_GET['status'] ?? 'Pending');
        if (!in_array($statusFilter, self::STATUSES, true)) {
            $statusFilter = 'Pending';
        }

        $requestRepo = new ClassroomRequestRepository($pdo);
        $requests = $requestRepo->forAdminReview($semesterFilter, $statusFilter);
        foreach ($requests as &$request) {
            $request['times'] = Schedule::parseStoredTimes($request['preferred_times']);
        }
        unset($request);

        $this->render('admin/classroom-requests', [
            'adminName' => $_SESSION['full_name'] ?? 'Administrator',
            'csrfToken' => $csrfToken,
            'message' => $message,
            'messageType' => $messageType,
            'semesters' => $requestRepo->semesters(),
            'semesterFilter' => $semesterFilter,
            'statuses' => self::STATUSES,
            'statusFilter' => $statusFilter,
            'statusCounts' => $requestRepo->statusCounts($semesterFilter),
            'requests' => $requests,
            'suggestions' => $service->suggestions($requests),
        ]);
    }

    /**
     * @return string The request's new status.
     */
    private function handleAction(ClassroomAllocationService $service, int $adminId): string
    {
        if (!Csrf::isValid(self::CSRF_KEY, $_POST['csrf_token'] ?? '')) {
            throw new RuntimeException('Security check failed. Refresh the page and try again.');
        }

        $requestId = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
        if (!$requestId) {
            throw new RuntimeException('Invalid request.');
        }

        $notes = trim((string)($_POST['admin_notes'] ?? ''));

        switch ($_POST['action'] ?? '') {
            case 'reject_request':
                $service->reject($requestId, $notes, $adminId);
                return 'Rejected';
            case 'allocate_request':
                $service->allocate(
                    $requestId,
                    filter_input(INPUT_POST, 'classroom_id', FILTER_VALIDATE_INT),
                    filter_input(INPUT_POST, 'preferred_index', FILTER_VALIDATE_INT),
                    $notes,
                    $adminId
                );
                return 'Allocated';
            default:
                throw new RuntimeException('Unknown request action.');
        }
    }
}
