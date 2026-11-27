<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "technician") {
    header("Location: ../login.php");
    exit;
}

$technician_id = $_SESSION["user_id"];

/*
|--------------------------------------------------------------------------
| Mark notification as read when opened
|--------------------------------------------------------------------------
*/

if (isset($_GET["read"]) && ctype_digit($_GET["read"])) {

    $notification_id = $_GET["read"];

    $updateSql = "UPDATE notifications
                  SET is_read = 1
                  WHERE id = :id
                  AND user_id = :user_id";

    $updateStmt = $pdo->prepare($updateSql);

    $updateStmt->execute([
        ":id" => $notification_id,
        ":user_id" => $technician_id
    ]);

    $faultSql = "SELECT fault_id
                 FROM notifications
                 WHERE id = :id
                 AND user_id = :user_id";

    $faultStmt = $pdo->prepare($faultSql);

    $faultStmt->execute([
        ":id" => $notification_id,
        ":user_id" => $technician_id
    ]);

    $notification = $faultStmt->fetch(PDO::FETCH_ASSOC);

    if ($notification && $notification["fault_id"]) {
        header("Location: fault_details.php?id=" . (int)$notification["fault_id"]);
        exit;
    }

    header("Location: notifications.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| Get Technician Notifications
|--------------------------------------------------------------------------
*/

$sql = "SELECT
            notifications.*,
            faults.fault_number,
            faults.title
        FROM notifications
        LEFT JOIN faults
            ON notifications.fault_id = faults.id
        WHERE notifications.user_id = :user_id
        ORDER BY notifications.created_at DESC";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ":user_id" => $technician_id
]);

$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

$unreadSql = "SELECT COUNT(*)
              FROM notifications
              WHERE user_id = :user_id
              AND is_read = 0";

$unreadStmt = $pdo->prepare($unreadSql);

$unreadStmt->execute([
    ":user_id" => $technician_id
]);

$unread_count = $unreadStmt->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Notifications | KENGEN ICT Fault Tracking System</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #F8F5FC;
            color: #374151;
        }

        .container {
            width: 92%;
            max-width: 1100px;
            margin: 35px auto;
            position: relative;
            z-index: 2;
        }

        .staff-background {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100vh;
            overflow: hidden;
            z-index: -1;
        }

        .staff-background img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .staff-background::after {
            content: "";
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
        }

        .header {
            background: linear-gradient(120deg, #5B21B6, #9333EA, #F97316);
            color: #FFFFFF;
            padding: 25px 30px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .header h1 {
            margin-top: 0;
        }

        .back {
            display: inline-block;
            padding: 10px 18px;
            background: #F97316;
            color: #FFFFFF;
            text-decoration: none;
            border-radius: 7px;
            font-weight: 600;
        }

        .back:hover {
            background: #5B21B6;
        }

        .card {
            background: rgba(255, 255, 255, 0.97);
            padding: 25px;
            border-radius: 12px;
            border: 2px solid #9333EA;
            box-shadow: 0 8px 25px rgba(91, 33, 182, 0.18);
        }

        .notification {
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 8px;
            border-left: 5px solid #9333EA;
            background: #F3E8FF;
        }

        .notification.unread {
            border-left-color: #F97316;
            background: #FFF7ED;
        }

        .notification p {
            line-height: 1.6;
        }

        .notification a {
            display: inline-block;
            padding: 9px 15px;
            background: #F97316;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
        }

        .notification a:hover {
            background: #5B21B6;
        }

        .empty {
            padding: 25px;
            text-align: center;
            background: #F3E8FF;
            color: #5B21B6;
            border-radius: 8px;
        }

        .count {
            display: inline-block;
            background: #F97316;
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: bold;
        }
    </style>

</head>

<body>

    <div class="staff-background">
        <img src="../images/server.jpeg" alt="Technician background">
    </div>

    <div class="container">

        <div class="header">

            <h1>Technician Notifications</h1>

            <p>
                You have <?= (int)$unread_count ?> unread notification(s).
            </p>

            <a href="dashboard.php" class="back">
                ← Back to Dashboard
            </a>

        </div>

        <div class="card">

            <h2>All Notifications</h2>

            <?php if (empty($notifications)): ?>

                <div class="empty">
                    You have no notifications at the moment.
                </div>

            <?php else: ?>

                <?php foreach ($notifications as $notification): ?>

                    <div class="notification <?= $notification["is_read"] == 0 ? "unread" : "" ?>">

                        <p>
                            <strong>
                                <?= htmlspecialchars($notification["message"]) ?>
                            </strong>
                        </p>

                        <p>
                            <small>
                                <?= htmlspecialchars($notification["created_at"]) ?>
                            </small>
                        </p>

                        <?php if ($notification["is_read"] == 0): ?>
                            <span class="count">NEW</span>
                        <?php else: ?>
                            <span>Read</span>
                        <?php endif; ?>

                        <?php if (!empty($notification["fault_id"])): ?>

                            <p>
                                <a href="notifications.php?read=<?= (int)$notification["id"] ?>">
                                    View Fault
                                </a>
                            </p>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </div>

</body>

</html>