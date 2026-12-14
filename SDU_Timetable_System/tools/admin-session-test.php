<?php
/**
 * Development helper: shows what is stored in the admin session.
 */
require_once dirname(__DIR__) . '/src/bootstrap.php';

App\Core\Session::start(App\Core\Session::ADMIN);

echo "<h2>Admin Session Test</h2>";

echo "<p>Session name: " . e(session_name()) . "</p>";

echo "<p>User ID: ";
echo isset($_SESSION["user_id"]) ? e($_SESSION["user_id"]) : "NOT FOUND";
echo "</p>";

echo "<p>Role: ";
echo isset($_SESSION["role"]) ? e($_SESSION["role"]) : "NOT FOUND";
echo "</p>";
