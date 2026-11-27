<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "staff") {
    header("Location: ../login.php");
    exit;
}

$staff_id = $_SESSION["user_id"];

/*
|--------------------------------------------------------------------------
| Get faults reported by the logged-in staff member
|--------------------------------------------------------------------------
*/

$sql = "SELECT
            faults.id,
            faults.fault_number,
            faults.category,
            faults.title,
            faults.description,
            faults.location,
            faults.priority,
            faults.status,
            faults.created_at,
            faults.updated_at,
            technician.full_name AS technician_name,
            technician.staff_number AS technician_staff_number
        FROM faults

        LEFT JOIN fault_assignments
            ON faults.id = fault_assignments.fault_id

        LEFT JOIN users AS technician
            ON fault_assignments.technician_id = technician.id

        WHERE faults.reported_by = :staff_id

        ORDER BY faults.created_at DESC";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ":staff_id" => $staff_id
]);

$faults = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        My Faults | KENGEN ICT Fault Tracking System
    </title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f8f5fC;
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
            background: rgba(0, 0, 0, 0.45);
        }

        .container {
            width: 92%;
            max-width: 1200px;
            margin: 35px auto;
        }

        .header {
            background: linear-gradient(120deg, #6726d1, #9333EA, #F97316);
            color: white;
            padding: 25px 30px;
            text-align: center;
            position: relative;
            z-index: 10;
        }

        .header h1 {
            margin: 0 0 8px;
        }

        .header p {
            margin: 0;
        }

        .back {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 18px;
            background: #F97316;
            color: #FFFFFF;
            text-decoration: none;
            border-radius: 7px;
            font-weight: 600;
            transition: background 0.3s ease;
        }

        .back:hover {
            background: #5B21B6;
        }

        .card {
            background: rgba(255, 255, 255, 0.97);
            padding: 30px;
            border-radius: 2px solid #9333EA;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.02);
            position: relative;
            z-index: 2;
        }

        .card h2 {
            color: #5B2156;
            font-size: 25px;
            margin-top: 0;
            margin-bottom: 2opx;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            padding: 13px;
            border-bottom: 1px solid #E9D5FF;
            text-align: left;
            vertical-align: top;
            font-size: 14px;
        }

        tbody tr:hover {
            background: #F3E8FF;
            transition: background 0.2s ease;

        }


        th {
            background: #5B21B6;
            color: #FFFFFF;
            font-size: 15px;
            font-weight: 700;
            padding: 15px 13px;
        }

        .badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 4px;
            font-size: 13px;
            font-weight: bold;
        }

        .reported {
            background: #e2e3e5;
            color: #383d41;
        }

        .assigned {
            background: #cce5ff;
            color: #004085;
        }

        .in_progress {
            background: #fff3cd;
            color: #856404;
        }

        .resolved {
            background: #d4edda;
            color: #155724;
        }

        .closed {
            background: #d1ecf1;
            color: #0c5460;
        }

        .low {
            color: #155724;
            font-weight: bold;
        }

        .medium {
            color: #856404;
            font-weight: bold;
        }

        .high {
            color: #c0392b;
            font-weight: bold;
        }

        .critical {
            color: #721c24;
            font-weight: bold;
        }

        .empty {
            padding: 30px;
            font-size: 16px;
            background: #F3E8FF;
            border: 1px solid #D8B4FE;
            border-radius: 8px;
            text-align: center;
            color: #5B21B6;
            font-weight: 600;
        }
    </style>

</head>

<body>

    <div class="staff-background">

        <img src="..//images/main.jpeg" alt="KenGen Geothermal Power Station">
    </div>

    <div class="container">

        <div class="header">

            <h1>My Faults</h1>

            <p>
                Faults you have reported to the ICT department.
            </p>

            <a href="dashboard.php" class="back">
                ← Back to Dashboard
            </a>

        </div>


        <div class="card">

            <h2>My Reported Faults</h2>

            <?php if (empty($faults)): ?>

                <div class="empty">

                    You have not reported any faults yet.

                </div>

            <?php else: ?>

                <div class="table-container">

                    <table>

                        <thead>

                            <tr>

                                <th>Fault No.</th>

                                <th>Title</th>

                                <th>Category</th>

                                <th>Location</th>

                                <th>Priority</th>

                                <th>Status</th>

                                <th>Technician</th>

                                <th>Date Reported</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($faults as $fault): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($fault["fault_number"]) ?>
                                    </td>

                                    <td>

                                        <strong>
                                            <?= htmlspecialchars($fault["title"]) ?>
                                        </strong>

                                        <br>

                                        <small>
                                            <?= htmlspecialchars($fault["description"]) ?>
                                        </small>

                                    </td>

                                    <td>
                                        <?= htmlspecialchars($fault["category"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($fault["location"]) ?>
                                    </td>

                                    <td>

                                        <span class="<?= htmlspecialchars($fault["priority"]) ?>">

                                            <?= ucfirst(
                                                htmlspecialchars($fault["priority"])
                                            ) ?>

                                        </span>

                                    </td>

                                    <td>

                                        <span class="badge <?= htmlspecialchars($fault["status"]) ?>">

                                            <?= ucfirst(
                                                str_replace(
                                                    "_",
                                                    " ",
                                                    htmlspecialchars($fault["status"])
                                                )
                                            ) ?>

                                        </span>

                                    </td>

                                    <td>

                                        <?php if (!empty($fault["technician_name"])): ?>

                                            <?= htmlspecialchars($fault["technician_name"]) ?>

                                            <br>

                                            <small>
                                                <?= htmlspecialchars(
                                                    $fault["technician_staff_number"]
                                                ) ?>
                                            </small>

                                        <?php else: ?>

                                            <span>
                                                Not yet assigned
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <?= htmlspecialchars($fault["created_at"]) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>

</body>

</html>