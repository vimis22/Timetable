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

$adminName = $_SESSION['full_name'] ?? 'Administrator';
$message = '';
$messageType = 'success';

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_add_lecturer'])) {
    $_SESSION['csrf_add_lecturer'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_add_lecturer'], $_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed. Please refresh the page and try again.';
        $messageType = 'error';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $allowedDepartments = [
            'CSE',
            'Department of Mathematics and Computer Science'
        ];

        if ($fullName === '' || $username === '' || $email === '' || $department === '' || $password === '') {
            $message = 'Please fill in all fields.';
            $messageType = 'error';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Please enter a valid email address.';
            $messageType = 'error';
        } elseif (!in_array($department, $allowedDepartments, true)) {
            $message = 'Please select a valid department.';
            $messageType = 'error';
        } elseif (strlen($password) < 8) {
            $message = 'Password must be at least 8 characters long.';
            $messageType = 'error';
        } elseif ($password !== $confirmPassword) {
            $message = 'The password and confirmation do not match.';
            $messageType = 'error';
        } else {
            try {
                // Detect the existing password column name in this project's users table.
                $columnStmt = $pdo->query("
                    SELECT column_name
                    FROM information_schema.columns
                    WHERE table_schema = current_schema()
                      AND table_name = 'users'
                ");
                $userColumns = $columnStmt->fetchAll(PDO::FETCH_COLUMN);
                $passwordColumn = in_array('password_hash', $userColumns, true)
                    ? 'password_hash'
                    : (in_array('password', $userColumns, true) ? 'password' : null);

                $requiredColumns = ['username', 'full_name', 'email', 'role_id', 'department'];
                $missingColumns = array_diff($requiredColumns, $userColumns);

                if (!$passwordColumn || !empty($missingColumns)) {
                    throw new RuntimeException('The users table does not have the expected lecturer account columns.');
                }

                $duplicateStmt = $pdo->prepare("
                    SELECT user_id
                    FROM users
                    WHERE LOWER(username) = LOWER(:username)
                       OR LOWER(email) = LOWER(:email)
                    LIMIT 1
                ");
                $duplicateStmt->execute([
                    'username' => $username,
                    'email' => $email
                ]);

                if ($duplicateStmt->fetchColumn()) {
                    $message = 'That username or email is already registered. Please choose another.';
                    $messageType = 'error';
                } else {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $insertSql = "
                        INSERT INTO users
                            (username, {$passwordColumn}, full_name, email, role_id, department)
                        VALUES
                            (:username, :password_value, :full_name, :email, 2, :department)
                    ";
                    $insertStmt = $pdo->prepare($insertSql);
                    $insertStmt->execute([
                        'username' => $username,
                        'password_value' => $hashedPassword,
                        'full_name' => $fullName,
                        'email' => $email,
                        'department' => $department
                    ]);

                    $message = 'Lecturer account created successfully.';
                    $messageType = 'success';

                    // Clear submitted values after successful creation.
                    $_POST = [];
                }
            } catch (Throwable $ex) {
                $message = 'Could not create the lecturer account. Please check the users table structure and try again.';
                $messageType = 'error';
            }
        }
    }
}

// Show existing lecturer accounts on this page as an admin-managed lecturer list.
$lecturers = [];
try {
    $lecturerStmt = $pdo->prepare("
        SELECT user_id, full_name, username, email, department
        FROM users
        WHERE role_id = 2
        ORDER BY full_name, username
    ");
    $lecturerStmt->execute();
    $lecturers = $lecturerStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $ex) {
    $lecturers = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Lecturer - SDU Timetable System</title>
<style>
*{box-sizing:border-box}
body{margin:0;font-family:Arial,sans-serif;background:#f4f6f9;color:#333}
.sidebar{width:240px;height:100vh;position:fixed;top:0;left:0;background:#183153;color:white;padding:25px 15px;overflow-y:auto}
.sidebar h2{font-size:20px;margin-bottom:30px;text-align:center}
.nav{display:block;padding:13px 15px;margin-bottom:8px;color:white;text-decoration:none;border-radius:6px}
.nav:hover,.nav.active{background:#294b75}
.main{margin-left:240px;padding:30px}
.topbar,.panel{background:white;padding:24px 28px;border-radius:8px;margin-bottom:24px;box-shadow:0 2px 6px rgba(0,0,0,.05)}
.topbar h1{margin:0 0 8px;font-size:26px}.topbar p{margin:0;color:#666}
.panel h2{margin:0 0 8px;color:#183153}
.hint{color:#666;line-height:1.5;margin-top:0}
.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:17px}
.field label{display:block;font-weight:700;margin-bottom:7px}
.field input,.field select{width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:6px;font:inherit;background:white}
.field input:focus,.field select:focus{outline:2px solid #9bb9dc;border-color:#183153}
.actions{margin-top:20px;display:flex;gap:10px;flex-wrap:wrap}
button,.button{border:0;border-radius:6px;padding:11px 17px;font:inherit;cursor:pointer;text-decoration:none;display:inline-block}
.primary{background:#183153;color:white}.primary:hover{background:#294b75}
.secondary{background:#e8eef5;color:#183153}
.message{padding:13px 16px;border-radius:6px;margin-bottom:20px}
.message.success{background:#e8f6ee;color:#176b3a}.message.error{background:#fdecec;color:#a52222}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:650px}
th,td{text-align:left;padding:13px 14px;border-bottom:1px solid #e5eaf0}
th{background:#f2f5f9;color:#183153}
.empty{text-align:center;color:#666;padding:25px}
@media(max-width:800px){.form-grid{grid-template-columns:1fr}}
@media(max-width:700px){.sidebar{width:100%;height:auto;position:relative}.main{margin-left:0;padding:15px}}
</style>
</head>
<body>
<?php include __DIR__ . '/admin-sidebar.php'; ?>

<main class="main">
<header class="topbar">
<h1>Add Lecturer</h1>
<p>Welcome, <?= e($adminName) ?>. Create lecturer accounts and manage the lecturer list.</p>
</header>

<?php if ($message !== ''): ?>
<div class="message <?= e($messageType) ?>"><?= e($message) ?></div>
<?php endif; ?>

<section class="panel">
<h2>Create Lecturer Account</h2>
<p class="hint">Lecturer accounts can only be created by an administrator. The password is securely hashed before it is stored.</p>

<form method="post" autocomplete="off">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_add_lecturer']) ?>">
<div class="form-grid">
<div class="field">
<label for="full_name">Full Name</label>
<input type="text" id="full_name" name="full_name" maxlength="150" required value="<?= e($_POST['full_name'] ?? '') ?>">
</div>
<div class="field">
<label for="username">Username</label>
<input type="text" id="username" name="username" maxlength="80" required value="<?= e($_POST['username'] ?? '') ?>">
</div>
<div class="field">
<label for="email">Email Address</label>
<input type="email" id="email" name="email" maxlength="254" required value="<?= e($_POST['email'] ?? '') ?>">
</div>
<div class="field">
<label for="department">Department</label>
<select id="department" name="department" required>
<option value="">Select department</option>
<option value="CSE" <?= (($_POST['department'] ?? '') === 'CSE') ? 'selected' : '' ?>>CSE</option>
<option value="Department of Mathematics and Computer Science" <?= (($_POST['department'] ?? '') === 'Department of Mathematics and Computer Science') ? 'selected' : '' ?>>Department of Mathematics and Computer Science</option>
</select>
</div>
<div class="field">
<label for="password">Password</label>
<input type="password" id="password" name="password" minlength="8" required autocomplete="new-password">
</div>
<div class="field">
<label for="confirm_password">Confirm Password</label>
<input type="password" id="confirm_password" name="confirm_password" minlength="8" required autocomplete="new-password">
</div>
</div>
<div class="actions">
<button type="submit" class="primary">Create Lecturer</button>
<a class="button secondary" href="admin_dashboard.php">Back to Dashboard</a>
</div>
</form>
</section>

<section class="panel">
<h2>Lecturers List (<?= count($lecturers) ?>)</h2>
<p class="hint">Lecturer accounts currently registered in the system.</p>
<div class="table-wrap">
<table>
<thead><tr><th>Full Name</th><th>Username</th><th>Email</th><th>Department</th></tr></thead>
<tbody>
<?php if (!$lecturers): ?>
<tr><td colspan="4" class="empty">No lecturer accounts found.</td></tr>
<?php else: ?>
<?php foreach ($lecturers as $lecturer): ?>
<tr>
<td><?= e($lecturer['full_name'] ?? '') ?></td>
<td><?= e($lecturer['username'] ?? '') ?></td>
<td><?= e($lecturer['email'] ?? '') ?></td>
<td><?= e($lecturer['department'] ?? 'Not assigned') ?></td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>
</div>
</section>
</main>
</body>
</html>
