<?php
session_name("SDU_LECTURER_SESSION");
session_start();

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "Lecturer"
) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/db.php";

// Escape values before displaying them in the page.
function e($value): string {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

if (empty($_SESSION["profile_csrf_token"])) {
    $_SESSION["profile_csrf_token"] = bin2hex(random_bytes(32));
}

$successMessage = "";
$errorMessage = "";
$userId = (int) $_SESSION["user_id"];

// Handle password change.
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "change_password") {
    $csrfToken = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["profile_csrf_token"], $csrfToken)) {
        $errorMessage = "Your session check failed. Please refresh the page and try again.";
    } else {
        $currentPassword = $_POST["current_password"] ?? "";
        $newPassword = $_POST["new_password"] ?? "";
        $confirmPassword = $_POST["confirm_password"] ?? "";

        if ($currentPassword === "" || $newPassword === "" || $confirmPassword === "") {
            $errorMessage = "Please complete all password fields.";
        } elseif ($newPassword !== $confirmPassword) {
            $errorMessage = "The new password and confirmation do not match.";
        } elseif (strlen($newPassword) < 8) {
            $errorMessage = "Your new password must be at least 8 characters long.";
        } elseif ($newPassword === $currentPassword) {
            $errorMessage = "Your new password must be different from your current password.";
        } else {
            $passwordStmt = $pdo->prepare(
                "SELECT password_hash
                 FROM users
                 WHERE user_id = :user_id AND is_active = TRUE"
            );
            $passwordStmt->execute(["user_id" => $userId]);
            $account = $passwordStmt->fetch(PDO::FETCH_ASSOC);

            if (!$account || !password_verify($currentPassword, $account["password_hash"])) {
                $errorMessage = "Your current password is incorrect.";
            } else {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

                $updateStmt = $pdo->prepare(
                    "UPDATE users
                     SET password_hash = :password_hash
                     WHERE user_id = :user_id AND is_active = TRUE"
                );
                $updateStmt->execute([
                    "password_hash" => $newHash,
                    "user_id" => $userId
                ]);

                if ($updateStmt->rowCount() === 1) {
                    $successMessage = "Your password has been changed successfully.";
                    // Rotate the form token after a successful password update.
                    $_SESSION["profile_csrf_token"] = bin2hex(random_bytes(32));
                } else {
                    $errorMessage = "Your password could not be updated. Please try again.";
                }
            }
        }
    }
}

// Load the lecturer's profile details. Never retrieve or display password_hash here.
$profileStmt = $pdo->prepare(
    "SELECT
        u.user_id,
        u.full_name,
        u.username,
        u.email,
        u.department,
        u.is_active,
        u.created_at,
        r.role_name
     FROM users u
     LEFT JOIN roles r ON r.role_id = u.role_id
     WHERE u.user_id = :user_id"
);
$profileStmt->execute(["user_id" => $userId]);
$lecturer = $profileStmt->fetch(PDO::FETCH_ASSOC);

if (!$lecturer) {
    http_response_code(404);
    exit("Lecturer profile not found.");
}

$displayName = $lecturer["full_name"] ?: $lecturer["username"];
$createdAt = $lecturer["created_at"]
    ? date("d M Y", strtotime($lecturer["created_at"]))
    : "Not available";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - SDU</title>
    <link rel="stylesheet" href="lecturer-sidebar.css">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            color: #263238;
        }
        .main {
            min-height: 100vh;
            padding: 38px;
        }
        .profile-wrap {
            width: 100%;
            max-width: 1050px;
            margin: 0 auto;
        }
        .page-heading { margin-bottom: 25px; }
        .page-heading h1 {
            margin: 0 0 8px;
            color: #003b5c;
            font-size: 30px;
        }
        .page-heading p { margin: 0; color: #64748b; }
        .profile-card {
            background: #fff;
            border-radius: 12px;
            padding: 26px;
            margin-bottom: 22px;
            box-shadow: 0 4px 15px rgba(0,0,0,.06);
        }
        .profile-card h2 {
            margin: 0 0 20px;
            color: #003b5c;
            font-size: 20px;
        }
        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }
        .detail {
            padding: 14px 15px;
            background: #f7fafc;
            border: 1px solid #e6edf2;
            border-radius: 8px;
            min-width: 0;
        }
        .detail-label {
            display: block;
            margin-bottom: 7px;
            color: #64748b;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .5px;
        }
        .detail-value {
            display: block;
            color: #243746;
            font-size: 15px;
            overflow-wrap: anywhere;
        }
        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            background: #e6f6ed;
            color: #187044;
            font-size: 13px;
            font-weight: 700;
        }
        .status.inactive { background: #fdecec; color: #a52b2b; }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 15px;
            max-width: 520px;
        }
        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-size: 14px;
            font-weight: 700;
            color: #34495e;
        }
        .form-group input {
            width: 100%;
            padding: 12px 13px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font: inherit;
        }
        .form-group input:focus {
            outline: 2px solid #8bd1d2;
            border-color: #087783;
        }
        .help-text { color: #64748b; font-size: 13px; margin: 5px 0 0; }
        .submit-button {
            border: 0;
            border-radius: 7px;
            padding: 12px 20px;
            background: #004b55;
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            justify-self: start;
        }
        .submit-button:hover { background: #087783; }
        .message {
            padding: 13px 15px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 14px;
        }
        .message.success { background: #e8f7ee; color: #176b3a; border: 1px solid #bce6cb; }
        .message.error { background: #fff0f0; color: #9c2525; border: 1px solid #f1c5c5; }
        @media (max-width: 760px) {
            .main { padding: 24px 16px; }
            .profile-wrap { margin-top: 5px; }
            .details-grid { grid-template-columns: 1fr; }
            .profile-card { padding: 20px; }
            .page-heading h1 { font-size: 26px; }
        }
    </style>
</head>
<body>

<?php require __DIR__ . "/lecturer-sidebar.php"; ?>

<main class="main">
    <div class="profile-wrap">
        <header class="page-heading">
            <h1>My Profile</h1>
            <p>View your lecturer account information and manage your password.</p>
        </header>

        <?php if ($successMessage !== ""): ?>
            <div class="message success" role="status"><?= e($successMessage) ?></div>
        <?php endif; ?>
        <?php if ($errorMessage !== ""): ?>
            <div class="message error" role="alert"><?= e($errorMessage) ?></div>
        <?php endif; ?>

        <section class="profile-card" aria-labelledby="profile-details-heading">
            <h2 id="profile-details-heading">Personal and Account Information</h2>
            <div class="details-grid">
                
                <div class="detail">
                    <span class="detail-label">Full Name</span>
                    <span class="detail-value"><?= e($displayName) ?></span>
                </div>
                <div class="detail">
                    <span class="detail-label">Username</span>
                    <span class="detail-value"><?= e($lecturer["username"]) ?></span>
                </div>
                <div class="detail">
                    <span class="detail-label">Email Address</span>
                    <span class="detail-value"><?= e($lecturer["email"] ?: "Not provided") ?></span>
                </div>
                <div class="detail">
                    <span class="detail-label">Department</span>
                    <span class="detail-value"><?= e($lecturer["department"] ?: "Not provided") ?></span>
                </div>
                
                <div class="detail">
                    <span class="detail-label">Account Status</span>
                    <span class="detail-value">
                        <?php if ($lecturer["is_active"]): ?>
                            <span class="status">Active</span>
                        <?php else: ?>
                            <span class="status inactive">Inactive</span>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="detail">
                    <span class="detail-label">Account Created</span>
                    <span class="detail-value"><?= e($createdAt) ?></span>
                </div>
            </div>
        </section>

        <section class="profile-card" aria-labelledby="change-password-heading">
            <h2 id="change-password-heading">Change Password</h2>
            <form method="POST" action="lecturer-profile.php" class="form-grid">
                <input type="hidden" name="action" value="change_password">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION["profile_csrf_token"]) ?>">

                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password"
                           autocomplete="current-password" required>
                </div>
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password"
                           minlength="8" autocomplete="new-password" required>
                    <p class="help-text">Use at least 8 characters.</p>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password"
                           minlength="8" autocomplete="new-password" required>
                </div>

                <button type="submit" class="submit-button">Update Password</button>
            </form>
        </section>
    </div>
</main>

</body>
</html>
