<?php
/**
 * Development helper: resets the "admin" user's password.
 * Usage: php tools/reset_admin_password.php   (or open it in the browser)
 */
require_once dirname(__DIR__) . '/src/bootstrap.php';

$pdo = App\Core\Database::connection();

$username = "admin";
$newPassword = "Admin@12345";

echo "Connected database: ";
echo htmlspecialchars($pdo->query("SELECT current_database()")->fetchColumn());
echo "<br>";

$passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("
    UPDATE users
    SET password_hash = ?
    WHERE username = ?
");

$stmt->execute([$passwordHash, $username]);

echo "Rows updated: " . $stmt->rowCount() . "<br>";

$check = $pdo->prepare("
    SELECT LENGTH(password_hash)
    FROM users
    WHERE username = ?
");

$check->execute([$username]);

echo "Password hash length: " . $check->fetchColumn() . "<br>";
