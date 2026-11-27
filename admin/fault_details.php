<?php
session_start();

require_once "../config/database.php";

// Admin access protection
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

// Validate fault ID
if (!isset($_GET["id"]) || !ctype_digit($_GET["id"])) {
    die("Invalid fault ID.");
}

$fault_id = (int) $_GET["id"];

// Fetch fault and reporter details
$stmt = $pdo->prepare("
    SELECT
        f.*,
        u.full_name AS reporter_name,
        u.staff_number AS reporter_staff_number
    FROM faults f
    INNER JOIN users u ON f.reported_by = u.id
    WHERE f.id = :fault_id
");

$stmt->execute(["fault_id" => $fault_id]);
$fault = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$fault) {
    die("Fault not found.");
}

// Fetch technician assignment details
$assignment_stmt = $pdo->prepare("
    SELECT
        fa.assigned_at,
        t.full_name AS technician_name,
        t.staff_number AS technician_staff_number,
        a.full_name AS assigned_by_name
    FROM fault_assignments fa
    INNER JOIN users t ON fa.technician_id = t.id
    INNER JOIN users a ON fa.assigned_by = a.id
    WHERE fa.fault_id = :fault_id
    ORDER BY fa.assigned_at DESC
");

$assignment_stmt->execute(["fault_id" => $fault_id]);
$assignments = $assignment_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch fault update history
$history_stmt = $pdo->prepare("
    SELECT
        fu.*,
        u.full_name,
        u.role
    FROM fault_updates fu
    INNER JOIN users u ON fu.user_id = u.id
    WHERE fu.fault_id = :fault_id
    ORDER BY fu.created_at DESC
");

$history_stmt->execute(["fault_id" => $fault_id]);
$history = $history_stmt->fetchAll(PDO::FETCH_ASSOC);

// Escape output
function e($value)
{
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

$status_class = strtolower($fault["status"]);
$priority_class = strtolower($fault["priority"] ?? "medium");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Fault Details | KenGen ICT</title>

    <style>
        :root {
            --purple: #57236f;
            --purple-dark: #38134c;
            --purple-light: #f3eaf7;
            --orange: #f28c28;
            --background: #f5f5f8;
            --text: #292633;
            --muted: #777482;
            --border: #e9e5ed;
            --white: #ffffff;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: var(--background);
            color: var(--text);
            font-size: 17px;
        }

        /* TOP HEADER */

        .top-header {
            background: var(--purple-dark);
            color: white;
            padding: 20px 35px;
            border-bottom: 5px solid var(--orange);
        }

        .header-content {
            max-width: 1200px;
            margin: auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .brand {
            font-size: 30px;
            font-weight: bold;
        }

        .brand span {
            color: var(--orange);
        }

        .header-subtitle {
            font-size: 21px;
            color: #ddd2e5;
            margin-top: 5px;
        }

        .back-btn {
            background: var(--orange);
            color: white;
            text-decoration: none;
            padding: 11px 18px;
            border-radius: 6px;
            font-size: 18px;
            font-weight: bold;
        }

        .back-btn:hover {
            background: #dc7412;
        }

        /* MAIN CONTAINER */

        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .page-heading {
            margin-bottom: 24px;
        }

        .page-heading h1 {
            font-size: 28px;
            color: var(--purple-dark);
            margin: 0 0 7px;
        }

        .page-heading p {
            color: var(--muted);
            font-size: 18px;
            margin: 0;
        }

        /* FAULT SUMMARY */

        .summary-card {
            background: var(--white);
            border-radius: 10px;
            padding: 24px;
            margin-bottom: 24px;
            border-left: 6px solid var(--orange);
            box-shadow: 0 3px 12px rgba(40, 20, 50, 0.05);
        }

        .summary-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .fault-number {
            color: var(--purple);
            font-size: 18px;
            font-weight: bold;
        }

        .fault-title {
            font-size: 26px;
            margin: 10px 0;
            color: var(--purple-dark);
        }

        .summary-meta {
            color: var(--muted);
            font-size: 16px;
        }

        .badges {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .badge {
            display: inline-block;
            padding: 7px 13px;
            border-radius: 20px;
            font-size: 16px;
            font-weight: bold;
            text-transform: capitalize;
        }

        .status-reported {
            background: #eee9f5;
            color: var(--purple);
        }

        .status-assigned {
            background: #fff0d9;
            color: #a75b00;
        }

        .status-in_progress {
            background: #e5edff;
            color: #2452a0;
        }

        .status-resolved {
            background: #e2f5e9;
            color: #217346;
        }

        .status-closed {
            background: #e8e8e8;
            color: #555;
        }

        .priority-low {
            background: #e7f4eb;
            color: #267346;
        }

        .priority-medium {
            background: #fff3d9;
            color: #996000;
        }

        .priority-high {
            background: #ffe6d5;
            color: #bb5100;
        }

        .priority-critical {
            background: #ffe0e0;
            color: #b00020;
        }

        /* CONTENT CARDS */

        .card {
            background: var(--white);
            border-radius: 10px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 3px 12px rgba(40, 20, 50, 0.05);
        }

        .card-heading {
            display: flex;
            align-items: center;
            gap: 11px;
            border-bottom: 1px solid var(--border);
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .heading-line {
            width: 5px;
            height: 25px;
            background: var(--orange);
            border-radius: 5px;
        }

        .card-heading h2 {
            color: var(--purple-dark);
            font-size: 21px;
            margin: 0;
        }

        /* DETAILS GRID */

        .details-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 28px 25px;
        }

        .detail-item {
            background: #faf8fc;
            padding: 16px;
            border-radius: 8px;
            border-left: 3px solid var(--orange);
        }

        .detail-label {
            display: block;
            font-size: 15px;
            font-weight: 600;
            color: #66616d;
            margin-bottom: 10px;
        }

        .detail-value {
            font-size: 17px;
            font-weight: 600;
            color: #292633;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .description-box {
            background: #faf8fc;
            border: 1px solid var(--border);
            padding: 17px;
            border-radius: 7px;
            margin-top: 24px;
        }

        .description-box strong {
            display: block;
            color: var(--purple);
            margin-bottom: 10px;
            font-size: 17px;
        }

        .description-box p {
            font-size: 21px;
            line-height: 1.7;
            margin: 0;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        /* ASSIGNMENT TABLE */

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        th {
            background: var(--purple-light);
            color: var(--purple-dark);
            font-size: 18px;
            text-align: left;
            padding: 14px;
        }

        td {
            padding: 15px 14px;
            border-bottom: 1px solid var(--border);
            font-size: 18px;
        }

        tbody tr:hover {
            background: #fcf9fd;
        }

        .empty-state {
            background: #faf8fc;
            padding: 18px;
            border-radius: 7px;
            color: var(--muted);
            font-size: 17px;
        }

        /* UPDATE HISTORY TIMELINE */

        .timeline {
            position: relative;
            padding-left: 27px;
        }

        .timeline::before {
            content: "";
            position: absolute;
            left: 7px;
            top: 5px;
            bottom: 5px;
            width: 2px;
            background: #e7d8ed;
        }

        .timeline-item {
            position: relative;
            background: #faf9fc;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 19px;
            margin-bottom: 20px;
        }

        .timeline-item::before {
            content: "";
            position: absolute;
            left: -27px;
            top: 23px;
            width: 13px;
            height: 13px;
            border-radius: 50%;
            background: var(--orange);
            border: 3px solid white;
            box-shadow: 0 0 0 2px var(--orange);
        }

        .timeline-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 13px;
        }

        .timeline-top h3 {
            margin: 0;
            color: var(--purple);
            font-size: 20px;
            text-transform: capitalize;
        }

        .timeline-date {
            color: var(--muted);
            font-size: 18px;
        }

        .update-info {
            font-size: 17px;
            color: var(--muted);
            margin-bottom: 15px;
        }

        .update-content {
            border-top: 1px solid var(--border);
            padding-top: 12px;
        }

        .update-content strong {
            display: block;
            font-size: 18px;
            color: var(--purple-dark);
            margin-bottom: 6px;
        }

        .update-content p {
            margin: 0 0 14px;
            font-size: 17px;
            line-height: 1.7;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .footer {
            text-align: center;
            color: var(--muted);
            font-size: 18px;
            padding: 20px;
        }

        /* RESPONSIVE DESIGN */

        @media (max-width: 850px) {
            .details-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 550px) {
            .top-header {
                padding: 18px;
            }

            .container {
                padding: 0 12px;
            }

            .details-grid {
                grid-template-columns: 1fr;
            }

            .card {
                padding: 17px;
            }

            .fault-title {
                font-size: 19px;
            }
        }
    </style>
</head>

<body>

    <!-- HEADER -->

    <header class="top-header">
        <div class="header-content">

            <div>
                <div class="brand">KenGen <span>ICT</span></div>
                <div class="header-subtitle">
                    Fault Tracking and Management System
                </div>
            </div>

            <a href="faults.php" class="back-btn">
                Back to Manage Faults
            </a>

        </div>
    </header>

    <main class="container">

        <div class="page-heading">
            <h1>Fault Details</h1>
            <p>View reported fault information, technician assignments and maintenance updates.</p>
        </div>

        <!-- FAULT SUMMARY -->

        <section class="summary-card">

            <div class="summary-top">

                <div>
                    <div class="fault-number">
                        FAULT REFERENCE: <?= e($fault["fault_number"]) ?>
                    </div>

                    <h2 class="fault-title">
                        <?= e($fault["title"]) ?>
                    </h2>

                    <div class="summary-meta">
                        Reported on: <?= e($fault["created_at"]) ?>
                    </div>
                </div>

                <div class="badges">

                    <span class="badge status-<?= e($status_class) ?>">
                        <?= e(str_replace("_", " ", $fault["status"])) ?>
                    </span>

                    <span class="badge priority-<?= e($priority_class) ?>">
                        <?= e($fault["priority"] ?? "medium") ?> Priority
                    </span>

                </div>

            </div>

        </section>

        <!-- REPORTED FAULT INFORMATION -->

        <section class="card">

            <div class="card-heading">
                <div class="heading-line"></div>
                <h2>Reported Fault Information</h2>
            </div>

            <div class="details-grid">

                <div class="detail-item">
                    <span class="detail-label">Fault Number</span>
                    <div class="detail-value">
                        <?= e($fault["fault_number"]) ?>
                    </div>
                </div>

                <div class="detail-item">
                    <span class="detail-label">Category</span>
                    <div class="detail-value">
                        <?= e($fault["category"]) ?>
                    </div>
                </div>

                <div class="detail-item">
                    <span class="detail-label">Location</span>
                    <div class="detail-value">
                        <?= e($fault["location"]) ?>
                    </div>
                </div>

                <div class="detail-item">
                    <span class="detail-label">Reported By</span>
                    <div class="detail-value">
                        <?= e($fault["reporter_name"]) ?>
                    </div>
                </div>

                <div class="detail-item">
                    <span class="detail-label">Staff Number</span>
                    <div class="detail-value">
                        <?= e($fault["reporter_staff_number"]) ?>
                    </div>
                </div>

                <div class="detail-item">
                    <span class="detail-label">Last Updated</span>
                    <div class="detail-value">
                        <?= e($fault["updated_at"]) ?>
                    </div>
                </div>

            </div>

            <div class="description-box">
                <strong>Fault Description</strong>
                <p><?= e($fault["description"]) ?></p>
            </div>

        </section>

        <!-- TECHNICIAN ASSIGNMENT -->

        <section class="card">

            <div class="card-heading">
                <div class="heading-line"></div>
                <h2>Technician Assignment</h2>
            </div>

            <?php if (count($assignments) > 0): ?>

                <div class="table-wrapper">

                    <table>
                        <thead>
                            <tr>
                                <th>Technician Name</th>
                                <th>Staff Number</th>
                                <th>Assigned By</th>
                                <th>Assignment Date</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($assignments as $assignment): ?>

                                <tr>
                                    <td>
                                        <?= e($assignment["technician_name"]) ?>
                                    </td>

                                    <td>
                                        <?= e($assignment["technician_staff_number"]) ?>
                                    </td>

                                    <td>
                                        <?= e($assignment["assigned_by_name"]) ?>
                                    </td>

                                    <td>
                                        <?= e($assignment["assigned_at"]) ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>
                    </table>

                </div>

            <?php else: ?>

                <div class="empty-state">
                    No technician has been assigned to this fault yet.
                </div>

            <?php endif; ?>

        </section>

        <!-- FAULT UPDATE HISTORY -->

        <section class="card">

            <div class="card-heading">
                <div class="heading-line"></div>
                <h2>Fault Update History</h2>
            </div>

            <?php if (count($history) > 0): ?>

                <div class="timeline">

                    <?php foreach ($history as $update): ?>

                        <div class="timeline-item">

                            <div class="timeline-top">

                                <h3>
                                    <?= e(str_replace("_", " ", $update["status"])) ?>
                                </h3>

                                <span class="timeline-date">
                                    <?= e($update["created_at"]) ?>
                                </span>

                            </div>

                            <div class="update-info">
                                Updated by:
                                <strong><?= e($update["full_name"]) ?></strong>
                                (<?= e($update["role"]) ?>)
                            </div>

                            <div class="update-content">

                                <strong>Technician Remarks</strong>

                                <p><?= e($update["remarks"]) ?></p>

                                <?php if (!empty($update["work_performed"])): ?>

                                    <strong>Work Performed</strong>

                                    <p><?= e($update["work_performed"]) ?></p>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="empty-state">
                    No updates have been recorded for this fault yet.
                </div>

            <?php endif; ?>

        </section>

    </main>

    <footer class="footer">
        KenGen ICT Fault Tracking System
    </footer>

</body>

</html>