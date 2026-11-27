<?php

session_start();

require_once "../config/database.php";

if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "admin"
) {
    header("Location:../login.php");
    exit;
}

// Count all fault
$total_sql = "SELECT COUNT(*)FROM
faults";
$total_faults =
    $pdo->query($total_sql)->fetchColumn();


// Count faults by status
$status_sql = "SELECT status, COUNT(*)
AS total
        FROM faults
        GROUP BY status";
$status_stmt =
    $pdo->query($status_sql);
$status_results = $status_stmt->fetchAll(PDO::FETCH_ASSOC);

$status_counts = [];

foreach ($status_results as $row) {
    $status_counts[$row["status"]] = $row["total"];
}

// Fetch all reported faults
$sql = "SELECT
            faults.fault_number,
            faults.title,
            faults.category,
            faults.priority,
            faults.status,
            faults.created_at,
            users.full_name AS reporter_name
        FROM faults
        INNER JOIN users
            ON faults.reported_by=users.id
        ORDER BY faults.created_at DESC";

$stmt = $pdo->query($sql);
$faults =
    $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Reports - KENGEN</title>

    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #F8F5FC;
            margin: 0;
            padding: 20px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        h1,
        h2 {
            color: #7E22CE;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
            color: #5B21B6;
            text-decoration: none;
            font-weight: bold;
            transition: color 0.3s ease;
        }

        .back:hover {
            color: #F97316;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .card {
            background: #FFFFFF;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(249, 115, 22, 0.15);
            border-top: 4px solid #F97316;
            transition: transform 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .card h3 {
            margin-top: 0;
            color: #5B21B6;
        }

        .number {
            font-size: 28px;
            font-weight: bold;
            color: #A855F7;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th,
        td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #7E22CE;
            color: #FFFFFF;
        }

        tr:nth-child(even) {
            background: #F3E8FF;
        }

        .container>h1 {
            color: #5B21B6;
            font-size: 32px;
            font-weight: 800;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .container>h2:first-of-type {
            color: #F97316;
            font-size: 20px;
            margin-top: 0;
            margin-bottom: 20px;
        }

        .container>h2:last-of-type {
            color: #5B21B6;
            font-size: 26px;
            font-weight: 700;
            display: inline-block;
            padding-bottom: 8px;
            border-bottom: 4px solid #F97316;
            margin-top: 25px;
        }
    </style>
</head>

<body>

    <div class="container">

        <h1>KENGEN ICT Fault Tracking System</h1>
        <h2>Administrator - System Reports</h2>

        <a class="back"
            href="dashboard.php">
            ←Back to Dashboard
        </a>

        <h2>Fault Summary</h2>

        <div class="cards">

            <div class="card">

                <h3>Reported</h3>
                <p class="number"><?= $status_counts["reported"] ?? 0  ?></p>

            </div>

            <div class="card">

                <h3>Assigned</h3>
                <p class="number"><?= $status_counts["assigned"] ?? 0 ?></p>

            </div>

            <div class="card">

                <h3>In_progress</h3>
                <p class="number"><?= $status_counts["in_progress"] ?? 0 ?></p>

            </div>

            <div class="card">

                <h3>Resolved</h3>
                <p class="number"><?= $status_counts["resolved"] ?? 0 ?></p>

            </div>

            <div class="card">

                <h3>Closed</h3>
                <p class="number"><?= $status_counts["closed"] ?? 0 ?></p>

            </div>

        </div>

        <h2>All Reported Faults</h2>

        <table>

            <tr>

                <th>Fault Number</th>
                <th>Tittle</th>
                <th>Category</th>
                <th>Reporter</th>
                <th>Priority</th>
                <th>Status</th>
                <th>Date Reported</th>

            </tr>

            <?php if (count($faults) > 0): ?>

                <?php foreach ($faults as $fault): ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars($fault["fault_number"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($fault["title"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($fault["category"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($fault["reporter_name"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($fault["priority"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($fault["status"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($fault["created_at"]) ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>

                    <td colspan="7">
                        No faults habe been reported yet.
                    </td>

                </tr>

            <?php endif; ?>

        </table>

    </div>


</body>

</html>