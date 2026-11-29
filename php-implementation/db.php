<?php
// Override with environment variables for local setups (see dev-db/README.md).
$host = getenv("DB_HOST") ?: "localhost";
$port = getenv("DB_PORT") ?: "5432";
$dbname = getenv("DB_NAME") ?: "sdu_timetable";
$user = getenv("DB_USER") ?: "postgres";
$password = getenv("DB_PASSWORD") !== false ? getenv("DB_PASSWORD") : "11110000";

try {
    $pdo = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname",
        $user,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    die("Database connection failed.");
}
?>