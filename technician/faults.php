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
| Get faults assigned to the logged-in technician
|--------------------------------------------------------------------------
*/

$status_filter = $_GET["status"] ?? "";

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
            users.full_name AS reporter_name,
            users.staff_number AS reporter_staff_number
        FROM faults
        INNER JOIN fault_assignments
            ON faults.id = fault_assignments.fault_id
        INNER JOIN users
            ON faults.reported_by = users.id
        WHERE fault_assignments.technician_id = :technician_id";

if (
    $status_filter === "in_progress" ||
    $status_filter === "resolved"
) {
    $sql .= " AND faults.status = :status";
}

$sql .= " ORDER BY fault_assignments.assigned_at DESC";

$stmt = $pdo->prepare($sql);

$params = [
    ":technician_id" => $technician_id
];

if (
    $status_filter === "in_progress" ||
    $status_filter === "resolved"
) {
    $params[":status"] = $status_filter;
}

$stmt->execute($params);

$faults = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Assigned Faults | KENGEN ICT Fault Tracking System</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f8;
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
            max-width: 1500px;
            margin: 35px auto;
            position: relative;
            z-index: 2;
        }

        .header {
            background: linear-gradient(120deg, #5B21B6, #9333EA, #f97316);
            color: #FFFFFF;
            padding: 25px 30px;
            border-radius: 12px;
            margin-bottom: 25px;
            position: relative;
            z-index: 2;
            box-shadow: 0 5px 15px rgba(91, 33, 182, 0.2);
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
            background: #f97316;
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
            border-radius: 12px;
            margin-bottom: 25px;
            border: 2px solid #9333EA;
            box-shadow: 0 8px 25px rgba(91, 33, 182, 0.18);
        }

        .card h2 {
            margin-top: 0;
            color: #5B21B6;
            font-size: 24px;
            border-bottom: 2px solid #E9D5FF;
            padding: 12px;
            margin-bottom: 20px;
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
            padding: 15px 13px;
            border-bottom: 1px solid #E9D5FF;
            text-align: left;
            vertical-align: top;
            font-size: 18px;
        }

        tbody tr:hover {
            background: #F3E8FF;
        }

        tbody a {
            display: inline-block;
            background: #f97316;
            color: #FFFFFF;
            padding: 8px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            white-space: nowrap;
        }

        tbody a:hover {
            background: #5B21B6;
        }

        th {
            background: #5B21B6;
            color: #FFFFFF;
            font-size: 14px;
            padding: 15px 13px;
            white-space: nowrap;
        }

        .badge {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 4px;
            font-size: 13px;
            font-weight: bold;
        }

        .td small {
            display: inline-block;
            margin-top: 5px;
            color: #6B7280;
            font-size: 12px;
            line-height: 1.5;
        }

        .label {
            background: #e2e3e5;

            font-weight: 700;
            color: #5B21B6;
            font-size: 15px;
        }

        .assigned {
            background: #EDE9FE;
            color: #5B21B6;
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
            color: #166534;
            background: #DCFCE7;
            padding: 5px 9px;
            border-radius: 5px;
            font-weight: bold;
        }

        .medium {
            color: #856404;
            background: #FEF3C7;
            padding: 5px 9px;
            border-radius: 5px;
            font-weight: bold;
        }

        .high {
            color: #991B1B;
            background: #FEE2E2;
            border-radius: 5px;
            padding: 5px 9px;
            font-weight: bold;
        }

        .critical {
            color: #FFFFFF;
            background: #B91C1C;
            padding: 5px 9px;
            border-radius: 5px;
            font-weight: bold;
        }

        .empty {
            padding: 25px;
            background: #F3E8FF;
            border: 1px solid #9333EA;
            border-radius: 10px;
            text-align: center;
            color: #5B21B6;
            font-size: 16px;
            font-weight: 600;
        }
    </style>

</head>

<body>

    <div class="staff-background">

        <img src="..//images/server.jpeg" alt="KenGen Technician and Industrial Operation">
    </div>

    <div class="container">

        <div class="header">

            <h1>My Assigned Faults</h1>

            <p>
                Welcome,
                <?= htmlspecialchars($_SESSION["full_name"]) ?>
            </p>

            <a href="dashboard.php" class="back">
                ← Back to Dashboard
            </a>

        </div>


        <div class="card">

            <h2>Assigned ICT Faults</h2>

            <?php if (empty($faults)): ?>

                <div class="empty">

                    You currently have no faults assigned to you.

                </div>

            <?php else: ?>

                <div class="table-container">

                    <table>

                        <thead class="label">

                            <tr>

                                <th>Fault No.</th>

                                <th>Title</th>

                                <th>Category</th>

                                <th>Reporter</th>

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

                                        <?= htmlspecialchars($fault["reporter_name"]) ?>

                                        <br>

                                        <small>
                                            <?= htmlspecialchars($fault["reporter_staff_number"]) ?>
                                        </small>

                                    </td>

                                    <td>
                                        <?= htmlspecialchars($fault["location"]) ?>
                                    </td>

                                    <td>

                                        <span class="<?= htmlspecialchars($fault["priority"]) ?>">
                                            <?= ucfirst(htmlspecialchars($fault["priority"])) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <span class="badge <?= htmlspecialchars($fault["status"]) ?>">
                                            <?= ucfirst(str_replace("_", " ", htmlspecialchars($fault["status"]))) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <?= htmlspecialchars($fault["created_at"]) ?>

                                    </td>

                                    <td>

                                        <a href="fault_details.php?id=<?= (int)$fault["id"] ?>">
                                            View Details
                                        </a>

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