<?php

namespace App\Controller\Admin;

use App\Controller\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Repository\ChangeRequestRepository;
use App\Service\ChangeRequestReviewService;
use App\Support\Schedule;
use RuntimeException;
use Throwable;

/**
 * admin-change-requests.php – review lecturers' requirement-change requests
 * and apply approved classroom/time changes.
 */
final class ChangeRequestsController extends Controller
{
    private const CSRF_KEY = 'csrf_change_requests';

    /** Form action => request type it approves. */
    private const APPROVE_ACTIONS = [
        'approve_classroom_change' => ChangeRequestReviewService::TYPE_CLASSROOM,
        'approve_time_change' => ChangeRequestReviewService::TYPE_TIME,
    ];

    public function handle(): void
    {
        Auth::requireAdmin();
        $csrfToken = Csrf::token(self::CSRF_KEY);
        $pdo = $this->db();
        $service = new ChangeRequestReviewService($pdo);

        $message = '';
        $messageType = 'success';

        if ($this->isPost()) {
            try {
                $message = $this->handleAction($service);
            } catch (Throwable $e) {
                $message = $e->getMessage();
                $messageType = 'error';
            }
        }

        $requests = (new ChangeRequestRepository($pdo))->allForAdminReview();
        foreach ($requests as &$request) {
            $request['requested_time_list'] = Schedule::parseStoredTimes($request['requested_times'] ?? null, true);
        }
        unset($request);

        $this->render('admin/change-requests', [
            'adminName' => $_SESSION['full_name'] ?? 'Administrator',
            'csrfToken' => $csrfToken,
            'message' => $message,
            'messageType' => $messageType,
            'requests' => $requests,
            'roomOptions' => $service->roomOptions($requests),
            'pendingCount' => count(array_filter($requests, static function ($r) {
                return $r['status'] === 'Pending';
            })),
        ]);
    }

    /**
     * @return string Success message.
     */
    private function handleAction(ChangeRequestReviewService $service): string
    {
        if (!Csrf::isValid(self::CSRF_KEY, $_POST['csrf_token'] ?? '')) {
            throw new RuntimeException('Security check failed. Refresh the page and try again.');
        }

        $requestId = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
        $action = (string)($_POST['action'] ?? '');
        $adminResponse = trim((string)($_POST['admin_response'] ?? ''));
        if (!$requestId) {
            throw new RuntimeException('Invalid change request.');
        }

        if ($action === 'reject_change') {
            $service->reject($requestId, $adminResponse);
            return 'Change request rejected.';
        }

        if (isset(self::APPROVE_ACTIONS[$action])) {
            return $service->approve(
                $requestId,
                self::APPROVE_ACTIONS[$action],
                filter_input(INPUT_POST, 'classroom_id', FILTER_VALIDATE_INT),
                filter_input(INPUT_POST, 'time_index', FILTER_VALIDATE_INT),
                $adminResponse
            );
        }

        throw new RuntimeException('Unknown change request action.');
    }
}
