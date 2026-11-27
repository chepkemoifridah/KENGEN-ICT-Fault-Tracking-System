<?php

session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");


if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - KENGEN ICT Fault Tracking System</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #F8F5FC;
            margin: 0;
        }

        .header {
            background: #222;
            color: white;
            padding: 20px;
            background: linear-gradient(120deg, #5b21b6, #9333ea, #f97316);
            text-align: center;
        }

        .header h1 {
            margin: 0;
        }

        .container {
            padding: 30px;
        }

        .welcome {
            background: #F3E8FF;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .welcome-text {
            text-align: left;
        }

        .welcome-text h2 {
            color: #5b21b6;
            margin-bottom: 8px;

        }

        .welcome-text p {
            color: #4B5563;
            margin: 0;

        }

        .logout-btn {
            background: #6D28D9;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 6px;
        }

        .cards {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .card {
            background: #FFFFFF;
            padding: 25px;
            border-radius: 10px;
            width: 220px;
            box-shadow: 0 3px 12px rgba(91, 33, 182, 0.12);
            border-top: 4px solid #9333EA;
            transition: transform 0.3ease;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 18px rgba(91. 33, 182, 0.2);
        }

        .card h3 {
            margin-top: 0;
        }

        .card a {
            display: inline-block;
            margin-top: 10px;
            padding: 9px 16px;
            background: #5B21B6;
            color: #FFFFFF;
            text-decoration: none;
            border-radius: 6px;
            transition: backgroud 0.3s ease;
        }

        .card a:hover {
            background: #F97316;
        }

        .dashboard-banner {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100vh;
            overflow: hidden;
            z-index: -1;
            margin: 0;

            border-radius: 0;
        }

        .dashboard-banner video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center center;
            transform: scale(2.0);
            display: block;
        }

        .plasa-banner {
            width: 100%;
            height: 260px;
            overflow: hidden;
            margin-bottom: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 18px rgba(0, 0, 0, 0.25);
        }

        .plasa-banner img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            display: block;
        }
    </style>
</head>

<body>

    <div class="header">
        <h1>KENGEN ICT Fault Tracking System</h1>
        <p>Administrator Dashboard</p>
    </div>

    <div class="dashboard-banner">

        <video autoplay muted loop playsinline>

            <source src="../images/power_plant.mp4" type="video/mp4">
            Your browser does not support this video>
        </video>


    </div>

    <div class="plasa-banner">

        <img src="../images/plasa.png" alt="Olkaria Geothermal Plaza">
    </div>

    <div class="container">

        <div class="welcome">

            <div class="Welcome-text">

                <h2>Welcome, <?= htmlspecialchars($_SESSION["full_name"]) ?></h2>
                <p>You are logged in as an Administrator.</p>

            </div>

            <a href="/ict_fault_tracking_system/logout.php">
                Logout
            </a>
        </div>



        <div class="cards">

            <div class="card">
                <h3>Users</h3>
                <p>Manage system users.</p>
                <a href="users.php">Manage Users</a>
            </div>

            <div class="card">
                <h3>Faults</h3>
                <p>View and manage reported ICT faults.</p>
                <a href="faults.php">Manage Faults</a>
            </div>

            <div class="card">
                <h3>Technicians</h3>
                <p>Manage technicians and assignments.</p>
                <a href="users.php? role=technician">
                    Manage Technicians
                </a>
            </div>

            <div class="card">
                <h3>Reports</h3>
                <p>View system reports.</p>
                <a href="reports.php">View Reports</a>
            </div>

        </div>

    </div>

</body>

</html>