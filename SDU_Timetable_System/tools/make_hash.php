<?php
/**
 * Development helper: prints a password hash for the given password.
 * Usage (CLI): php tools/make_hash.php [password]   (defaults to "teachers")
 */
$password = $argv[1] ?? 'teachers';
echo password_hash($password, PASSWORD_DEFAULT);
