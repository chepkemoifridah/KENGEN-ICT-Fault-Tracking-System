<?php

session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "technician") {
    header("Location: ../login.php");
    exit;
}

require_once "../config/database.php";

$technician_id = $_SESSION["user_id"];

$notificationSql = "SELECT COUNT(*)
                    FROM notifications
                    WHERE user_id = :user_id
                    AND is_read = 0";

$notificationStmt = $pdo->prepare($notificationSql);

$notificationStmt->execute([
    ":user_id" => $technician_id
]);

$unread_notifications = $notificationStmt->fetchColumn();

?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Technician Dashboard - KENGEN ICT Fault Tracking System</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f8f5fc;
            margin: 0;
            color: #374151;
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
            object-position: center;
            display: block;
        }

        .staff-background::after {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.3);
        }

        .welcome {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            background: #F3E8FF;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .header {
            background: linear-gradient(120deg, #5B21B6, #9333EA, #F97316);
            color: white;
            padding: 25px 30px;
            text-align: center;
            position: relative;
            z-index: 2;
        }

        .header h1 {
            margin: 0;
        }

        .container {
            padding: 30px;
            position: relative;
            z-index: 2;
        }

        .welcome {
            background: rgba(255, 255, 255, 0.97);
            padding: 25px 30px;
            border-radius: 12px;
            margin-bottom: 25px;
            border: 2px solid #9333EA;
            box-shadow: 0 5px 15px rgba(91, 33, 182, 0.2);
            text-align: left;
        }

        .welcome h2 {
            color: #5B21B6;
            margin-top: 0;
            font-size: 25px;
        }

        .welcome p {
            color: #374151;
            font-size: 16px;
        }

        .welcome h2 .welcome p {
            text-align: left;
        }


        .logout {
            display: inline-block;
            margin-top: 10px;
            padding: 10px 18px;
            background: #5B21B6;
            color: #FFFFFF;
            text-decoration: none;
            border-radius: 7px;
            font-weight: 600;
            transition: background 0.3s ease;
        }

        .logout:hover {
            background: #F97316;
        }

        .cards {
            display: flex;
            flex-direction: row;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }

        .card {
            background: rgba(255, 255, 255, 0.97);
            padding: 30px;
            border-radius: 12px;
            flex: 1;
            min-width: 0;
            min-height: 190px;
            border: 2px solid #9333EA;
            box-shadow: 0 5px 15px rgba(91, 33, 182, 0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .card h3 {
            margin-top: 0;
            font-size: 23px;
            color: #5B21B6;

        }

        .card p {
            font-family: 17px;
            line-height: 1.6;
            color: #374151;
        }

        .card a {
            display: inline-block;
            margin-top: 10px;
            padding: 12px 18px;
            background: #F97316;
            color: #FFFFFF;
            text-decoration: none;
            border-radius: 7px;
            font-size: 16px;
            font-weight: 600;
            transition: background 0.3s ease;
        }

        .card a:hover {
            background: #5B21B6;
        }

        .notification-popup {
            display: none;
            position: fixed;
            top: 25px;
            right: 25px;
            width: 350px;
            max-width: calc(100% - 30px);
            background: #FFFFFF;
            padding: 22px;
            border-radius: 12px;
            border: 2px solid #9333EA;
            border-left: 6px solid #F97316;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
            z-index: 9999;
        }

        .notification-popup h3 {
            color: #5B21B6;
            margin-top: 0;
        }

        .notification-popup p {
            color: #374151;
            line-height: 1.6;
        }

        .notification-popup a,
        .notification-popup button {
            display: inline-block;
            padding: 10px 14px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
        }

        .notification-popup a {
            background: #F97316;
            color: #FFFFFF;
        }

        .notification-popup button {
            background: #5B21B6;
            color: #FFFFFF;
            margin-left: 8px;
        }
    </style>
</head>

<body>

    <div class="header">
        <h1>KENGEN ICT Fault Tracking System</h1>
        <p>Technician Dashboard</p>
    </div>

    <div class="staff-background">

        <img src="..//images/server.jpeg" alt="KenGen Geothermal Power Station">
    </div>

    <div class="container">

        <div class="welcome">

            <div class="welcome-text">

                <h2>Welcome, <?= htmlspecialchars($_SESSION["full_name"]) ?></h2>
                <p>You are logged in as a Technician.</p>

            </div>

            <a href="/ict_fault_tracking_system/logout.php" class="logout">
                Logout
            </a>
        </div>

        <div class="cards">

            <div class="card">
                <h3>Notifications</h3>

                <p>
                    You have <?= (int)$unread_notifications ?> unread notification(s).
                </p>

                <a href="notifications.php">View Notifications</a>
            </div>

            <div class="card">
                <h3>Assigned Faults</h3>

                <p>View faults assigned to you.</p>

                <a href="faults.php">View Faults</a>
            </div>

            <div class="card">
                <h3>In Progress</h3>
                <p>View faults currently being worked on.</p>
                <a href="faults.php? status=in_progress">
                    View In Progress
                </a>
            </div>

            <div class="card">
                <h3>Resolved Faults</h3>
                <p>View faults you have resolved.</p>
                <a href="faults.php? status=resolved">View Resolved Faults</a>
            </div>

        </div>

    </div>

    <div id="notification-popup" class="notification-popup" style="display: none;">

        <h3>🔔 New Fault Assigned!</h3>

        <p id="notification-message"></p>

        <a id="notification-link" href="#">
            View Fault
        </a>

        <button type="button" onclick="closeNotification()">
            Close
        </button>

    </div>

    <script>
        function closeNotification() {
            document.getElementById("notification-popup").style.display = "none";
        }


        let lastNotificationId = null;

        function checkNotifications() {

            fetch("check_notification.php", {
                    cache: "no-store"
                })
                .then(response => response.json())
                .then(data => {

                    if (data.notification && data.notification.id !== lastNotificationId) {

                        lastNotificationId = data.notification.id;

                        const popup = document.getElementById("notification-popup");

                        document.getElementById("notification-message").textContent =
                            data.notification.message;

                        document.getElementById("notification-link").href =
                            "notifications.php?read=" + data.notification.id;

                        popup.style.display = "block";
                    }

                })
                .catch(error => {
                    console.error("Notification check failed:", error);
                });

        }

        // Check immediately, then every 5 seconds.
        checkNotifications();

        setInterval(checkNotifications, 5000);
    </script>

</body>

</html>