<?php
session_name("SDU_ADMIN_SESSION");
session_start();

echo "<h2>Admin Session Test</h2>";

echo "<p>Session name: " . htmlspecialchars(session_name()) . "</p>";

echo "<p>User ID: ";
echo isset($_SESSION["user_id"])
    ? htmlspecialchars((string)$_SESSION["user_id"])
    : "NOT FOUND";
echo "</p>";

echo "<p>Role: ";
echo isset($_SESSION["role"])
    ? htmlspecialchars($_SESSION["role"])
    : "NOT FOUND";
echo "</p>";