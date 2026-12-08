<?php
// Admin and lecturer sessions use separate cookie/session names.
// Destroy both so logout works from either side of the application.
$sessionNames = ["SDU_ADMIN_SESSION", "SDU_LECTURER_SESSION"];

foreach ($sessionNames as $name) {
    session_name($name);
    session_start();

    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            "",
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    session_destroy();
}

header("Location: login.php");
exit;
