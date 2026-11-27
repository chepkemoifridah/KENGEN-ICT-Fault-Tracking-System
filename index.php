<?php
session_start();

if (isset($_SESSION["user_id"])) {
    if ($_SESSION["role"] === "admin") {
        header("Location: admin/dashboard.php");
        exit;
    } elseif ($_SESSION["role"] === "technician") {
        header("Location: technician/dashboard.php");
        exit;
    } elseif ($_SESSION["role"] === "staff") {
        header("Location: staff/dashboard.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KENGEN ICT Fault Tracking System</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f3ff;
            color: #1f2937;
        }

        header {
            background: linear-gradient(120deg, #5B21B6, #9333EA, #F97316);
            color: white;
            padding: 50px;
        }

        header h2 {
            margin: 0;
        }

        main {
            min-height: 75vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px;
            text-align: center;
        }

        .welcome {
            max-width: 650px;
        }

        .welcome h1 {
            color: #5B21B6;
            font-size: 38px;
        }

        .welcome p {
            font-size: 17px;
            line-height: 1.7;
        }

        .login-btn {
            display: inline-block;
            background: #9333EA;
            color: white;
            padding: 14px 35px;
            margin-top: 20px;
            border-radius: 7px;
            text-decoration: none;
            font-weight: bold;
        }

        .login-btn:hover {
            background: #5B21B6;
        }

        footer {
            text-align: center;
            padding: 20px;
            background: white;
        }
    </style>
</head>

<body>

    <header>
        <h2>KENGEN ICT Fault Tracking System</h2>
    </header>

    <main>
        <div class="welcome">
            <h1>Welcome to the ICT Fault Tracking System</h1>

            <p>
                A centralized platform for reporting, assigning,
                tracking and resolving ICT-related faults.
            </p>

            <p>
                Staff can report faults, administrators can manage
                assignments, and technicians can track and resolve
                assigned issues.
            </p>

            <a href="login.php" class="login-btn">Login to System</a>
        </div>
    </main>

    <footer>
        KENGEN ICT Fault Tracking System
    </footer>

</body>

</html>