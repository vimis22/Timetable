
<?php
session_start();
require_once "db.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Check Admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

$adminName = $_SESSION['full_name'] ?? 'Administrator';
$message = "";
$messageType = "";

// Handle approve or reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestId = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
    $decision = $_POST['decision'] ?? '';
    $adminResponse = trim($_POST['admin_response'] ?? '');

    if (!$requestId || !in_array($decision, ['Approved', 'Rejected'], true)) {
        $message = "Invalid request.";
        $messageType = "error";
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE requirement_change_requests
                SET status = ?,
                    admin_response = ?,
                    reviewed_at = CURRENT_TIMESTAMP
                WHERE request_id = ?
                  AND status = 'Pending'
            ");

            $stmt->execute([
                $decision,
                $adminResponse,
                $requestId
            ]);

            if ($stmt->rowCount() > 0) {
                $message = "Request successfully " . strtolower($decision) . ".";
                $messageType = "success";
            } else {
                $message = "This request has already been reviewed or does not exist.";
                $messageType = "error";
            }
        } catch (PDOException $e) {
            $message = "Could not update the request. Please check the database.";
            $messageType = "error";
        }
    }
}

// Get all change requests
$stmt = $pdo->prepare("
    SELECT
        r.request_id,
        r.user_id,
        r.course_id,
        r.semester,
        r.request_type,
        r.reason,
        r.status,
        r.admin_response,
        r.submitted_at,
        r.reviewed_at,
        u.full_name,
        u.username,
        c.course_code,
        c.course_name
    FROM requirement_change_requests r
    JOIN users u ON r.user_id = u.user_id
    JOIN courses c ON r.course_id = c.course_id
    ORDER BY
        CASE WHEN r.status = 'Pending' THEN 0 ELSE 1 END,
        r.submitted_at DESC
");

$stmt->execute();
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count pending requests
$pendingCount = 0;
foreach ($requests as $request) {
    if ($request['status'] === 'Pending') {
        $pendingCount++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Requests - SDU Admin</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #333;
        }

        .sidebar {
            width: 240px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #183153;
            color: white;
            padding: 25px 15px;
        }

        .sidebar h2 {
            font-size: 20px;
            margin-bottom: 30px;
            text-align: center;
        }

        .nav {
            display: block;
            padding: 13px 15px;
            margin-bottom: 8px;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }

        .nav:hover,
        .nav.active {
            background: #294b75;
        }

        .main {
            margin-left: 240px;
            padding: 30px;
        }

        .topbar {
            background: white;
            padding: 20px 25px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        .topbar h1 {
            margin: 0 0 8px;
            font-size: 26px;
        }

        .topbar p {
            margin: 0;
            color: #666;
        }

        .summary {
            background: white;
            padding: 20px 25px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        .summary strong {
            font-size: 24px;
            color: #183153;
        }

        .message {
            padding: 14px 18px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .success {
            background: #e7f6ec;
            color: #216e39;
        }

        .error {
            background: #fdeaea;
            color: #a12626;
        }

        .request-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        .request-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 20px;
        }

        .request-header h3 {
            margin: 0 0 8px;
            color: #183153;
        }

        .status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 5px;
            font-size: 13px;
            font-weight: bold;
        }

        .status.pending {
            background: #fff2d6;
            color: #8a5a00;
        }

        .status.approved {
            background: #e7f6ec;
            color: #216e39;
        }

        .status.rejected {
            background: #fdeaea;
            color: #a12626;
        }

        .details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .detail {
            background: #f8f9fb;
            padding: 14px;
            border-radius: 6px;
        }

        .detail strong {
            display: block;
            font-size: 13px;
            color: #666;
            margin-bottom: 7px;
        }

        .detail span {
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .reason {
            margin-bottom: 20px;
            line-height: 1.6;
            white-space: pre-wrap;
        }

        .response {
            margin-bottom: 15px;
            line-height: 1.5;
        }

        textarea {
            width: 100%;
            min-height: 90px;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-family: Arial, sans-serif;
            font-size: 14px;
            resize: vertical;
        }

        .actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        button {
            padding: 11px 20px;
            border: none;
            border-radius: 6px;
            color: white;
            font-size: 14px;
            cursor: pointer;
        }

        .approve {
            background: #247a45;
        }

        .reject {
            background: #b83232;
        }

        button:hover {
            opacity: 0.9;
        }

        .empty {
            background: white;
            padding: 30px;
            border-radius: 8px;
            text-align: center;
            color: #666;
        }

        @media (max-width: 700px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main {
                margin-left: 0;
                padding: 15px;
            }

            .request-header {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<div class="sidebar">
    <h2>SDU Admin</h2>

    <a class="nav" href="admin_dashboard.php">Dashboard</a>
    <a class="nav active" href="admin-change-requests.php">Change Requests</a>
    <a class="nav" href="logout.php">Logout</a>
</div>

<div class="main">

    <div class="topbar">
        <h1>Lecturer Change Requests</h1>
        <p>Welcome, <?php echo htmlspecialchars($adminName); ?>.</p>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message <?php echo htmlspecialchars($messageType); ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="summary">
        Pending requests:
        <strong><?php echo $pendingCount; ?></strong>
    </div>

    <?php if (empty($requests)): ?>

        <div class="empty">
            <h3>No change requests found</h3>
            <p>Lecturers' submitted requests will appear here.</p>
        </div>

    <?php else: ?>

        <?php foreach ($requests as $request): ?>

            <div class="request-card">

                <div class="request-header">
                    <div>
                        <h3>
                            <?php echo htmlspecialchars($request['course_code']); ?>
                            -
                            <?php echo htmlspecialchars($request['course_name']); ?>
                        </h3>

                        <div>
                            Lecturer:
                            <?php echo htmlspecialchars($request['full_name']); ?>
                            (<?php echo htmlspecialchars($request['username']); ?>)
                        </div>
                    </div>

                    <span class="status <?php echo strtolower(htmlspecialchars($request['status'])); ?>">
                        <?php echo htmlspecialchars($request['status']); ?>
                    </span>
                </div>

                <div class="details">

                    <div class="detail">
                        <strong>Semester</strong>
                        <span><?php echo htmlspecialchars($request['semester']); ?></span>
                    </div>

                    <div class="detail">
                        <strong>Request Type</strong>
                        <span><?php echo htmlspecialchars($request['request_type']); ?></span>
                    </div>

                    <div class="detail">
                        <strong>Submitted</strong>
                        <span><?php echo htmlspecialchars($request['submitted_at']); ?></span>
                    </div>

                </div>

                <div class="reason">
                    <strong>Lecturer's Reason:</strong><br>
                    <?php echo nl2br(htmlspecialchars($request['reason'])); ?>
                </div>

                <?php if ($request['status'] !== 'Pending'): ?>

                    <div class="response">
                        <strong>Admin Response:</strong><br>
                        <?php
                        echo $request['admin_response'] !== null && $request['admin_response'] !== ''
                            ? nl2br(htmlspecialchars($request['admin_response']))
                            : 'No response provided.';
                        ?>
                    </div>

                    <?php if ($request['reviewed_at']): ?>
                        <div class="response">
                            <strong>Reviewed:</strong>
                            <?php echo htmlspecialchars($request['reviewed_at']); ?>
                        </div>
                    <?php endif; ?>

                <?php else: ?>

                    <form method="POST" onsubmit="return confirm('Are you sure you want to submit this decision?');">

                        <input
                            type="hidden"
                            name="request_id"
                            value="<?php echo (int)$request['request_id']; ?>"
                        >

                        <label for="response-<?php echo (int)$request['request_id']; ?>">
                            <strong>Admin Response (optional)</strong>
                        </label>

                        <textarea
                            id="response-<?php echo (int)$request['request_id']; ?>"
                            name="admin_response"
                            placeholder="Write a response to the lecturer..."
                        ></textarea>

                        <div class="actions">
                            <button
                                type="submit"
                                name="decision"
                                value="Approved"
                                class="approve"
                            >
                                Approve
                            </button>

                            <button
                                type="submit"
                                name="decision"
                                value="Rejected"
                                class="reject"
                            >
                                Reject
                            </button>
                        </div>

                    </form>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

</body>
</html>
