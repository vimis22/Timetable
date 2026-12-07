
<?php
// Do not start the default session here.
// The session name will be selected after we verify the user's role.

// Database connection settings
$host = "localhost";
$port = "5432";
$dbname = "sdu_timetable";
$dbuser = "postgres";
$dbpassword = "11110000";

// Connect to PostgreSQL
try {
    $pdo = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname",
        $dbuser,
        $dbpassword
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Login processing
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare(
        "SELECT users.*, roles.role_name
         FROM users
         JOIN roles ON users.role_id = roles.role_id
         WHERE users.username = :username
         AND users.is_active = TRUE"
    );

    $stmt->execute(["username" => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        $user &&
        in_array($user["role_name"], ["Admin", "Lecturer"], true) &&
        password_verify($password, $user["password_hash"])
    ) {

        // Give Admin and Lecturer separate sessions in the same browser.
        if ($user["role_name"] === "Admin") {
            session_name("SDU_ADMIN_SESSION");
        } else {
            session_name("SDU_LECTURER_SESSION");
        }

        session_start();
        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["user_id"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["full_name"] = $user["full_name"] ?? $user["username"];
        $_SESSION["role"] = $user["role_name"];

        if ($user["role_name"] === "Admin") {
            header("Location: admin_dashboard.php");
        } else {
            header("Location: teacher_dashboard.php");
        }
        exit;

    } else {
        $error = "Invalid username or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDU Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="login-container">
    <h1>SDU</h1>
    <h2>Timetable Management System</h2>
    <p>Sign in to your account</p>

    <?php if ($error): ?>
        <p style="color:red;">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <label for="username">Username</label>
        <input type="text" id="username" name="username"
               placeholder="Enter your username" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password"
               placeholder="Enter your password" required>

        <button type="submit">Login</button>
    </form>
</div>

</body>
</html>
