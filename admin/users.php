<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

$role_filter = $_GET["role"] ?? "";

if ($role_filter == "technician") {

    $sql = "SELECT id, full_name, staff_number, email, phone, role, department, status, created_at
            FROM users
            WHERE role = 'technician'
            ORDER BY created_at DESC";
} else {

    $sql = "SELECT id, full_name, staff_number, email, phone, role, department, status, created_at
            FROM users
            ORDER BY created_at DESC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute();

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Users - KENGEN ICT Fault Tracking System</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f8f5f8;
            margin: 0;
        }

        .header {
            background: linear-gradient(120deg, #5B21B6, #9333EA, #F97316);
            color: #FFFFFF;
            padding: 20px 30px;
            text-align: center;
        }

        .header h1 {
            margin: 0;
        }

        .container {
            padding: 30px;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .back-link {
            color: #5B21B6;
            text-decoration: none;
            display: inline-block;
            margin: 20px;
            font-weight: bold;
            transition: color 0.3s ease;
        }

        .back-link:hover {
            color: #F97316;
        }

        .table-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            overflow-x: auto;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #5B21B6;
            color: #FFFFFF;
        }

        tr:hover {
            background: #fafafa;
        }

        .role {
            font-weight: bold;
        }

        .status {
            padding: 5px 9px;
            border-radius: 5px;
            font-size: 13px;
            display: inline-block;
        }

        .active {
            background: #d4edda;
            color: #176b2c;
        }

        .inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .admin {
            color: #6f42c1;
        }

        .technician {
            color: #0056b3;
        }

        .staff {
            color: #176b2c;
        }

        .no-users {
            text-align: center;
            padding: 30px;
            color: #777;
        }

        .create-button {
            display: inline-block;
            margin-right: 15px;
            padding: 10px 15px;
            background: #5B21B5;
            color: #FFFFFF;
            text-decoration: none;
            border-radius: 6px;
            transition: background 0.3s ease;
        }

        .create-button:hover {
            background: #F97316;
        }

        h2 {
            color: #5B21B6;
        }
    </style>

</head>

<body>

    <div class="header">

        <h1>KENGEN ICT Fault Tracking System</h1>

        <p>Administrator - User Management</p>

    </div>

    <div class="container">

        <div class="top-bar">

            <div>

                <h2>
                    <?= $role_filter === "technician" ? "Technician Management" : "System Users" ?>
                </h2>

            </div>

            <div>
                <a href="create_user.php" class="create-button">
                    + Create User
                </a>

                <a href="dashboard.php" class="back-link">
                    ← Dashboard
                </a>
            </div>

        </div>

        <div class="table-container">

            <?php if (count($users) > 0): ?>

                <table>

                    <thead>

                        <tr>

                            <th>Name</th>

                            <th>Staff Number</th>

                            <th>Email</th>

                            <th>Phone</th>

                            <th>Role</th>

                            <th>Department</th>

                            <th>Status</th>

                            <th>Date Created</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($users as $user): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($user["full_name"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($user["staff_number"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($user["email"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($user["phone"] ?? "") ?>
                                </td>

                                <td class="role <?= htmlspecialchars($user["role"]) ?>">
                                    <?= ucfirst(htmlspecialchars($user["role"])) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($user["department"] ?? "") ?>
                                </td>

                                <td>

                                    <span class="status <?= htmlspecialchars($user["status"]) ?>">

                                        <?= ucfirst(htmlspecialchars($user["status"])) ?>

                                    </span>

                                </td>

                                <td>
                                    <?= htmlspecialchars($user["created_at"]) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            <?php else: ?>

                <div class="no-users">

                    <h3>No users found.</h3>

                </div>

            <?php endif; ?>

        </div>

    </div>

</body>

</html>