<?php
session_name("SDU_ADMIN_SESSION");
session_start();
require_once "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
if (($_SESSION['role'] ?? '') !== 'Admin') {
    header("Location: login.php");
    exit;
}

date_default_timezone_set('Europe/Copenhagen');

$adminName = $_SESSION['full_name'] ?? 'Administrator';
$message = '';
$messageType = 'success';

if (empty($_SESSION['csrf_system_management'])) {
    $_SESSION['csrf_system_management'] = bin2hex(random_bytes(32));
}

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_system_management'], $token)) {
        $message = 'Security check failed. Please refresh and try again.';
        $messageType = 'error';
    } else {
        $action = $_POST['action'] ?? '';

        try {
            if ($action === 'save_deadline') {
                $rawDeadline = trim($_POST['requirements_deadline'] ?? '');

                if ($rawDeadline === '') {
                    $message = 'Please choose a deadline date and time.';
                    $messageType = 'error';
                } else {
                    $deadlineDate = DateTime::createFromFormat('Y-m-d\TH:i', $rawDeadline);
                    $dateErrors = DateTime::getLastErrors();

                    if (
                        !$deadlineDate ||
                        ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
                    ) {
                        $message = 'The deadline date or time is invalid.';
                        $messageType = 'error';
                    } else {
                        $value = $deadlineDate->format('Y-m-d H:i:s');

                        $pdo->beginTransaction();
                        $check = $pdo->prepare("SELECT 1 FROM system_settings WHERE setting_key = ? LIMIT 1");
                        $check->execute(['requirements_deadline']);

                        if ($check->fetchColumn()) {
                            $save = $pdo->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = ?");
                            $save->execute([$value, 'requirements_deadline']);
                        } else {
                            $save = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)");
                            $save->execute(['requirements_deadline', $value]);
                        }

                        $pdo->commit();
                        $message = 'Course requirements deadline saved.';
                        $messageType = 'success';
                    }
                }
            } elseif ($action === 'clear_deadline') {
                $delete = $pdo->prepare("DELETE FROM system_settings WHERE setting_key = ?");
                $delete->execute(['requirements_deadline']);
                $message = 'Course requirements deadline cleared. Lecturers can submit until a new deadline is set.';
                $messageType = 'success';
            } else {
                $message = 'Invalid action.';
                $messageType = 'error';
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = 'Could not save the deadline. Please check that the system_settings table exists.';
            $messageType = 'error';
        }
    }
}

$currentDeadline = null;
try {
    $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1");
    $stmt->execute(['requirements_deadline']);
    $currentDeadline = $stmt->fetchColumn();
} catch (Throwable $ex) {
    $currentDeadline = null;
}

$deadlineInput = '';
$deadlineText = 'No deadline set';
$deadlinePassed = false;
if ($currentDeadline) {
    $timestamp = strtotime((string)$currentDeadline);
    if ($timestamp !== false) {
        $deadlineInput = date('Y-m-d\TH:i', $timestamp);
        $deadlineText = date('l, d F Y \a\t H:i', $timestamp);
        $deadlinePassed = time() > $timestamp;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>System Management - SDU Timetable System</title>
<style>
*{box-sizing:border-box}
body{margin:0;font-family:Arial,sans-serif;background:#f4f6f9;color:#333}
.sidebar{width:240px;height:100vh;position:fixed;top:0;left:0;background:#183153;color:white;padding:25px 15px;overflow-y:auto}
.sidebar h2{font-size:20px;margin-bottom:30px;text-align:center}
.nav{display:block;padding:13px 15px;margin-bottom:8px;color:white;text-decoration:none;border-radius:6px}
.nav:hover,.nav.active{background:#294b75}
.main{margin-left:240px;padding:30px}
.topbar,.panel{background:white;padding:24px 30px;border-radius:8px;margin-bottom:25px;box-shadow:0 2px 6px rgba(0,0,0,.05)}
.topbar h1{margin:0 0 8px;font-size:26px}.topbar p{margin:0;color:#666}
.panel h2{margin:0 0 10px;color:#183153}
.hint{color:#666;line-height:1.55}
.deadline-current{margin:20px 0;padding:16px;border-radius:7px;background:#f2f5f9;border:1px solid #dce4ee}
.deadline-current strong{display:block;margin-bottom:6px;color:#183153}
.status{font-weight:bold}.status.passed{color:#b42318}.status.open{color:#18733d}
label{display:block;font-weight:700;margin:18px 0 8px}
input[type=datetime-local]{width:100%;max-width:480px;padding:12px;border:1px solid #cbd5e1;border-radius:6px;font:inherit}
.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:18px}
button,.button{border:0;border-radius:6px;padding:11px 17px;font:inherit;cursor:pointer;text-decoration:none;display:inline-block}
.primary{background:#183153;color:white}.primary:hover{background:#294b75}
.secondary{background:#e8eef5;color:#183153}
.message{padding:13px 16px;border-radius:6px;margin-bottom:20px}
.message.success{background:#e8f6ee;color:#176b3a}.message.error{background:#fdecec;color:#a52222}
@media(max-width:700px){.sidebar{width:100%;height:auto;position:relative}.main{margin-left:0;padding:15px}}
</style>
</head>
<body>
<?php include __DIR__ . '/admin-sidebar.php'; ?>
<main class="main">
<header class="topbar">
<h1>System Management</h1>
<p>Welcome, <?= e($adminName) ?>. Manage shared system settings.</p>
</header>

<?php if ($message !== ''): ?>
<div class="message <?= e($messageType) ?>"><?= e($message) ?></div>
<?php endif; ?>

<section class="panel">
<h2>Course Requirements Submission Deadline</h2>
<p class="hint">
Set the date and time by which lecturers must submit their course requirements.
The same deadline is shown to all lecturers when they open a course requirement form.
After the deadline, lecturers cannot submit a new form. Admin can still manage requirements.
</p>

<div class="deadline-current">
<strong>Current deadline</strong>
<?= e($deadlineText) ?>
<?php if ($currentDeadline && $deadlineInput !== ''): ?>
<div class="status <?= $deadlinePassed ? 'passed' : 'open' ?>">
<?= $deadlinePassed ? 'Deadline has passed' : 'Submission is currently open' ?>
</div>
<?php endif; ?>
</div>

<form method="post">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_system_management']) ?>">
<input type="hidden" name="action" value="save_deadline">
<label for="requirements_deadline">New deadline (date and time)</label>
<input type="datetime-local" id="requirements_deadline" name="requirements_deadline"
       value="<?= e($deadlineInput) ?>" required>
<div class="actions">
<button type="submit" class="primary">Save Deadline</button>
</div>
</form>

<form method="post" onsubmit="return confirm('Clear the current deadline? Lecturers will be allowed to submit until a new deadline is set.');">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_system_management']) ?>">
<input type="hidden" name="action" value="clear_deadline">
<div class="actions">
<button type="submit" class="secondary">Clear Deadline</button>
<a class="button secondary" href="admin_dashboard.php">Back to Dashboard</a>
</div>
</form>
</section>
</main>
</body>
</html>
