<?php

namespace App\Controller\Admin;

use App\Controller\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Repository\LecturerRepository;
use App\Service\ActionResult;
use App\Service\LecturerAccountService;
use App\Service\LecturerDirectoryService;
use Throwable;

/**
 * admin-lecturers.php – browse, filter, create and delete lecturer accounts.
 */
final class LecturersController extends Controller
{
    /** Shared with admin-add-lecturer.php. */
    public const CSRF_KEY = 'csrf_add_lecturer';

    public function handle(): void
    {
        Auth::requireAdmin();
        Csrf::token(self::CSRF_KEY);

        $repo = new LecturerRepository($this->db());
        $accounts = new LecturerAccountService($repo);
        $directory = new LecturerDirectoryService($repo);

        $result = null;
        $old = $_POST;

        if ($this->isPost()) {
            if (!Csrf::isValid(self::CSRF_KEY, $_POST['csrf_token'] ?? '')) {
                $result = ActionResult::error('Security check failed. Please refresh the page and try again.');
            } elseif (($_POST['action'] ?? '') === 'delete_lecturer') {
                $result = $accounts->delete($_POST['lecturer_id'] ?? null);
                if ($result->isSuccess()) {
                    redirect('admin-lecturers.php?deleted=1');
                }
            } else {
                $result = $accounts->create($_POST, ['separate_duplicate_messages' => true]);
                if ($result->isSuccess()) {
                    $old = []; // Clear submitted values after successful creation.
                }
            }
        }

        try {
            $allLecturers = $repo->all();
        } catch (Throwable $ex) {
            $allLecturers = [];
        }

        try {
            $courseDetails = $directory->courseDetails();
        } catch (Throwable $ex) {
            $courseDetails = [];
        }

        $departmentFilter = trim($_GET['department_filter'] ?? '');
        $lecturerSearch = trim($_GET['lecturer_search'] ?? '');
        $messageType = $result ? $result->type : 'success';

        $this->render('admin/lecturers', [
            'adminName' => $_SESSION['full_name'] ?? 'Administrator',
            'message' => $result ? $result->message : '',
            'messageType' => $messageType,
            'showDeletedNotice' => ($_GET['deleted'] ?? '') === '1',
            'openAddModal' => $this->isPost() && $messageType === 'error' && ($_POST['action'] ?? '') !== 'delete_lecturer',
            'old' => $old,
            'csrfToken' => Csrf::token(self::CSRF_KEY),
            'allLecturers' => $allLecturers,
            'lecturers' => $directory->filter($allLecturers, $departmentFilter, $lecturerSearch),
            'departmentOptions' => $directory->departmentOptions($allLecturers),
            'departmentFilter' => $departmentFilter,
            'lecturerSearch' => $lecturerSearch,
            'lecturerCourseDetails' => $courseDetails,
        ]);
    }
}
