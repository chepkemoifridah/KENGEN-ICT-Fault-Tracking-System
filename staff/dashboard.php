<?php

session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "staff") {
    header("Location: ../login.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Staff Dashboard - KENGEN ICT Fault Tracking System</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f8f5fc;
            margin: 0;
        }

        .header {
            background: linear-gradient(120deg, #6726d1, #9333EA, #F97316);
            color: white;
            padding: 25px 30px;
        }

        .header h1 {
            margin: 0;
        }

        .container {
            padding: 25px 30px;
            min-height: calc(100vh - 100px);
            box-sizing: border-box;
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

        .welcome h2 {
            color: #5B21B6;
            margin-bottom: 8px;
        }

        .welcome p {
            color: #4B5563;
            margin: 0;
        }

        .welcome a {
            background: #6D28D9;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 6px;
        }

        .welcome a:hover {
            background: #F97316;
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
            gap: 25px;
            width: 100%;
            flex-wrap: nowrap;
        }

        .card {
            background: #FFFFFF;
            padding: 30px;
            border-radius: 12px;
            min-width: 0px;
            flex: 1;
            min-height: 180px;
            box-sizing: border-box;
            border: 2px solid #9333EA;
            box-shadow: 0 5px 15px rgba(91, 33, 182, 0.12);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .card h3 {
            margin-top: 0;
            color: #5B21B6;
            font-size: 24px;
        }

        .card p {
            font-size: 17px;
            color: #374151;
            line-height: 1.6;
        }

        .card a {
            font-weight: 600;
            font-size: 17px;
            display: inline-block;
            margin-top: 10px;
            padding: 10px 15px;
            background: #F97316;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            transition: backgroud 0.3s ease;
        }

        .card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 25px rgba(91, 33, 182, 0.25);
        }

        .card a:hover {
            background: #5B21B6;
        }
    </style>
</head>

<body>

    <div class="header">
        <h1>KENGEN ICT Fault Tracking System</h1>
        <p>Staff Dashboard</p>
    </div>

    <div class="staff-background">

        <img src="..//images/main.jpeg" alt="KenGen Geothermal Power Station">
    </div>

    <div class="container">

        <div class="welcome">

            <div class="welcome-text">
                <h2>Welcome, <?= htmlspecialchars($_SESSION["full_name"]) ?></h2>
                <p>You are logged in as a Staff User.</p>
            </div>

            <a href="/ict_fault_tracking_system/logout.php">
                Logout
            </a>
        </div>

        <div class="cards">

            <div class="card">
                <h3>Report Fault</h3>
                <p>Report a new ICT fault.</p>
                <a href="report_fault.php">Report Now</a>
            </div>

            <div class="card">
                <h3>My Faults</h3>
                <p>View faults you have reported.</p>

                <a href="my_faults.php">View My Faults</a>
            </div>

            <div class="card">
                <h3>Fault Status</h3>
                <p>Track the progress of your reported faults.</p>
                <a href="my_faults.php">Check Status</a>
            </div>

        </div>

    </div>

</body>

</html>