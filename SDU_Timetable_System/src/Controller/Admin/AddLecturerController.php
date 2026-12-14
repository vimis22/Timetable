<?php

namespace App\Controller\Admin;

use App\Controller\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Repository\LecturerRepository;
use App\Service\ActionResult;
use App\Service\LecturerAccountService;
use Throwable;

/**
 * admin-add-lecturer.php – simple create-lecturer form plus the lecturer list.
 */
final class AddLecturerController extends Controller
{
    public function handle(): void
    {
        Auth::requireAdmin();
        Csrf::token(LecturersController::CSRF_KEY);

        $repo = new LecturerRepository($this->db());
        $result = null;
        $old = $_POST;

        if ($this->isPost()) {
            if (!Csrf::isValid(LecturersController::CSRF_KEY, $_POST['csrf_token'] ?? '')) {
                $result = ActionResult::error('Security check failed. Please refresh the page and try again.');
            } else {
                $result = (new LecturerAccountService($repo))->create($_POST, [
                    'allowed_departments' => LecturerAccountService::DEFAULT_DEPARTMENTS,
                ]);
                if ($result->isSuccess()) {
                    $old = []; // Clear submitted values after successful creation.
                }
            }
        }

        try {
            $lecturers = $repo->all();
        } catch (Throwable $ex) {
            $lecturers = [];
        }

        $this->render('admin/add-lecturer', [
            'adminName' => $_SESSION['full_name'] ?? 'Administrator',
            'message' => $result ? $result->message : '',
            'messageType' => $result ? $result->type : 'success',
            'old' => $old,
            'departments' => LecturerAccountService::DEFAULT_DEPARTMENTS,
            'csrfToken' => Csrf::token(LecturersController::CSRF_KEY),
            'lecturers' => $lecturers,
        ]);
    }
}
