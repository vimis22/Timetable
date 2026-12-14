<?php

namespace App\Controller\Admin;

use App\Controller\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Repository\SettingsRepository;
use App\Service\ActionResult;
use App\Service\DeadlineService;
use Throwable;

/**
 * admin-system-management.php – set or clear the requirements deadline.
 */
final class SystemManagementController extends Controller
{
    private const CSRF_KEY = 'csrf_system_management';

    public function handle(): void
    {
        Auth::requireAdmin();
        date_default_timezone_set('Europe/Copenhagen');
        Csrf::token(self::CSRF_KEY);

        $deadlines = new DeadlineService(new SettingsRepository($this->db()));
        $result = null;

        if ($this->isPost()) {
            if (!Csrf::isValid(self::CSRF_KEY, $_POST['csrf_token'] ?? '')) {
                $result = ActionResult::error('Security check failed. Please refresh and try again.');
            } else {
                switch ($_POST['action'] ?? '') {
                    case 'save_deadline':
                        $result = $deadlines->save((string)($_POST['requirements_deadline'] ?? ''));
                        break;
                    case 'clear_deadline':
                        $result = $deadlines->clear();
                        break;
                    default:
                        $result = ActionResult::error('Invalid action.');
                }
            }
        }

        try {
            $timestamp = $deadlines->timestamp();
        } catch (Throwable $ex) {
            $timestamp = null;
        }

        $this->render('admin/system-management', [
            'adminName' => $_SESSION['full_name'] ?? 'Administrator',
            'message' => $result ? $result->message : '',
            'messageType' => $result ? $result->type : 'success',
            'hasDeadline' => $timestamp !== null,
            'deadlineInput' => $timestamp !== null ? date('Y-m-d\TH:i', $timestamp) : '',
            'deadlineText' => $timestamp !== null ? date('l, d F Y \a\t H:i', $timestamp) : 'No deadline set',
            'deadlinePassed' => $deadlines->hasPassed($timestamp),
            'csrfToken' => Csrf::token(self::CSRF_KEY),
        ]);
    }
}
