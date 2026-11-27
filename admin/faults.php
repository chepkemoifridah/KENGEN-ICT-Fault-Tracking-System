<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

/*
 * Get all reported faults.
 * We also get the name of the staff member who reported each fault.
 */

$sql = "SELECT 
            faults.*,
            users.full_name AS reporter_name,
            users.staff_number AS reporter_staff_number
        FROM faults
        INNER JOIN users
            ON faults.reported_by = users.id
        ORDER BY faults.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$faults = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Faults - KENGEN ICT Fault Tracking System</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #F8F5FC;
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
            font-weight: bold;
            transition: color 0.3s ease;
        }

        .back-link:hover {
            color: #F97316;
        }

        .table-container {
            background: #FFFFFF;
            padding: 20px;
            border-radius: 10px;
            overflow-x: auto;
            box-shadow: 0 3px 12px rgba(91, 33, 182, 0.12);
            border-top: 4px solid #9333EA;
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
            background: #F3E8FF;
        }

        .status {
            padding: 5px 9px;
            border-radius: 5px;
            font-size: 13px;
            display: inline-block;
        }

        .reported {
            background: #fff3cd;
        }

        .assigned {
            background: #cfe2ff;
        }

        .in_progress {
            background: #d1ecf1;
        }

        .resolved {
            background: #d4edda;
        }

        .closed {
            background: #e2e3e5;
        }

        .priority {
            font-weight: bold;
        }

        .critical {
            color: #b00020;
        }

        .high {
            color: #d35400;
        }

        .medium {
            color: #856404;
        }

        .low {
            color: #176b2c;
        }

        .no-faults {
            text-align: center;
            padding: 30px;
            color: #777;
        }

        h2 {
            color: #5B21B6;
        }
    </style>

</head>

<body>

    <div class="header">

        <h1>KENGEN ICT Fault Tracking System</h1>

        <p>Administrator - Fault Management</p>

    </div>

    <div class="container">

        <div class="top-bar">

            <h2>Reported ICT Faults</h2>

            <a href="dashboard.php" class="back-link">
                ← Back to Dashboard
            </a>

        </div>

        <div class="table-container">

            <?php if (count($faults) > 0): ?>

                <table>

                    <thead>

                        <tr>

                            <th>Fault No.</th>

                            <th>Reported By</th>

                            <th>Category</th>

                            <th>Title</th>

                            <th>Location</th>

                            <th>Priority</th>

                            <th>Status</th>

                            <th>Date Reported</th>

                            <th>Action</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($faults as $fault): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($fault["fault_number"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($fault["reporter_name"]) ?><br>
                                    <small>
                                        <?= htmlspecialchars($fault["reporter_staff_number"]) ?>
                                    </small>
                                </td>

                                <td>
                                    <?= htmlspecialchars($fault["category"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($fault["title"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($fault["location"]) ?>
                                </td>

                                <td class="priority <?= htmlspecialchars($fault["priority"]) ?>">
                                    <?= ucfirst(htmlspecialchars($fault["priority"])) ?>
                                </td>

                                <td>

                                    <span class="status <?= htmlspecialchars($fault["status"]) ?>">

                                        <?= ucfirst(str_replace("_", " ", htmlspecialchars($fault["status"]))) ?>

                                    </span>

                                </td>

                                <td>
                                    <?= htmlspecialchars($fault["created_at"]) ?>
                                </td>

                                <td>
                                    <?php if ($fault["status"] === "reported"): ?>

                                        <a href="assign_fault.php">
                                            Assign Technician
                                        </a>

                                    <?php else: ?>

                                        Not Available

                                    <?php endif; ?>
                                </td>


                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            <?php else: ?>

                <div class="no-faults">

                    <h3>No faults reported yet.</h3>

                    <p>When staff members report faults, they will appear here.</p>

                </div>

            <?php endif; ?>

        </div>

    </div>

</body>

</html>