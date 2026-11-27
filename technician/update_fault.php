<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "technician") {
    header("Location: ../login.php");
    exit;
}

$technician_id = $_SESSION["user_id"];

$fault_id = $_GET["id"] ?? $_POST["fault_id"] ?? "";

if (!ctype_digit($fault_id)) {
    die("Invalid fault.");
}

/*
|--------------------------------------------------------------------------
| Verify that this fault is assigned to this technician
|--------------------------------------------------------------------------
*/

$faultSql = "SELECT
                faults.*,
                users.full_name AS reporter_name,
                users.staff_number AS reporter_staff_number
             FROM faults
             INNER JOIN fault_assignments
                ON faults.id = fault_assignments.fault_id
             INNER JOIN users
                ON faults.reported_by = users.id
             WHERE faults.id = :fault_id
             AND fault_assignments.technician_id = :technician_id
             LIMIT 1";

$faultStmt = $pdo->prepare($faultSql);

$faultStmt->execute([
    ":fault_id" => $fault_id,
    ":technician_id" => $technician_id
]);

$fault = $faultStmt->fetch(PDO::FETCH_ASSOC);

if (!$fault) {
    die("Fault not found or this fault is not assigned to you.");
}

$message = "";
$error = "";

/*
|--------------------------------------------------------------------------
| Handle Update
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $status = $_POST["status"] ?? "";
    $remarks = trim($_POST["remarks"] ?? "");
    $work_performed = trim($_POST["work_performed"] ?? "");

    $allowed_statuses = [
        "in_progress",
        "resolved"
    ];

    if (!in_array($status, $allowed_statuses, true)) {

        $error = "Invalid status selected.";
    } elseif (empty($remarks)) {

        $error = "Please enter remarks.";
    } elseif ($status === "resolved" && empty($work_performed)) {

        $error = "Please describe the work performed before resolving the fault.";
    } else {

        try {

            $pdo->beginTransaction();

            /*
            |--------------------------------------------------------------------------
            | Update Fault Status
            |--------------------------------------------------------------------------
            */

            $updateSql = "UPDATE faults
                          SET status = :status
                          WHERE id = :fault_id";

            $updateStmt = $pdo->prepare($updateSql);

            $updateStmt->execute([
                ":status" => $status,
                ":fault_id" => $fault_id
            ]);

            /*
            |--------------------------------------------------------------------------
            | Save Fault Update
            |--------------------------------------------------------------------------
            */

            $historySql = "INSERT INTO fault_updates
                           (
                               fault_id,
                               user_id,
                               status,
                               remarks,
                               work_performed
                           )
                           VALUES
                           (
                               :fault_id,
                               :user_id,
                               :status,
                               :remarks,
                               :work_performed
                           )";

            $historyStmt = $pdo->prepare($historySql);

            $historyStmt->execute([
                ":fault_id" => $fault_id,
                ":user_id" => $technician_id,
                ":status" => $status,
                ":remarks" => $remarks,
                ":work_performed" => $work_performed
            ]);

            /*
            |--------------------------------------------------------------------------
            | Notify the Staff Member
            |--------------------------------------------------------------------------
            */

            $notificationMessage = "Fault "
                . $fault["fault_number"]
                . " has been updated to "
                . str_replace("_", " ", $status)
                . ".";

            $notificationSql = "INSERT INTO notifications
                                (
                                    user_id,
                                    fault_id,
                                    message
                                )
                                VALUES
                                (
                                    :user_id,
                                    :fault_id,
                                    :message
                                )";

            $notificationStmt = $pdo->prepare($notificationSql);

            $notificationStmt->execute([
                ":user_id" => $fault["reported_by"],
                ":fault_id" => $fault_id,
                ":message" => $notificationMessage
            ]);

            $pdo->commit();

            $message = "Fault updated successfully.";

            /*
            |--------------------------------------------------------------------------
            | Refresh Fault Data
            |--------------------------------------------------------------------------
            */

            $faultStmt->execute([
                ":fault_id" => $fault_id,
                ":technician_id" => $technician_id
            ]);

            $fault = $faultStmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = "Unable to update the fault. Please try again.";
        }
    }
}

/*
|--------------------------------------------------------------------------
| Get Fault Update History
|--------------------------------------------------------------------------
*/

$historySql = "SELECT
                   fault_updates.*,
                   users.full_name,
                   users.role
               FROM fault_updates
               INNER JOIN users
                   ON fault_updates.user_id = users.id
               WHERE fault_updates.fault_id = :fault_id
               ORDER BY fault_updates.created_at DESC";

$historyStmt = $pdo->prepare($historySql);

$historyStmt->execute([
    ":fault_id" => $fault_id
]);

$history = $historyStmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        Update Fault | KENGEN ICT Fault Tracking System
    </title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #F8F5FC;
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
            position: relative;
            z-index: 2;
        }

        .header {
            background: linear-gradient(120deg, #5B21B6, #9333EA, #F97316);
            color: #FFFFFF;
            padding: 25px 30px;
            border-radius: 12px;
            margin-bottom: 25px;

            box-shadow: 0 5px 15px rgba(91, 33, 182, 0.2);
        }

        .header h1 {
            margin: 0 0 8px;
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
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(91, 33, 182, 0.18);
        }

        .card h2 {
            margin-top: 0;
            color: #5B21B6;
            font-size: 24px;
            border-bottom: 2px solid #E9D5FF;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }

        .message {
            background: #DCFCE7;
            color: #166534;
            border-left: 5px solid #16A34A;
            padding: 15px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .error {
            background: #FEE2E2;
            color: #991B1B;
            border-left: 5px solid #DC2626;
            padding: 15px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .fault-summary {
            background: #F3E8FF;
            padding: 20px;
            border-left: 5px solid #F97316;
            border-radius: 8px;
            margin-bottom: 20px;
            line-height: 1.7;
        }

        .fault-summary p {
            margin: 8px 0;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
            color: #5B21B6;
            font-size: 16px;
        }

        select,
        textarea {
            width: 100%;
            padding: 14px;
            border: 1px solid #C4B5FD;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 15px;
            font-family: Arial, sans-serif;
            background: #FFFFFF;
            color: #374151;
            outline: none;
        }

        select:focus,
        textarea:focus {
            border-color: #9333EA;
            box-shadow: 0 0 0 3px rgba(147, 51, 234, 0.12);
        }

        button {
            padding: 13px 24px;
            background: #F97316;
            color: #FFFFFF;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: background 0.3s ease, transform 0.3s ease;
        }

        button:hover {
            background: #5B21B6;
            transform: translateY(-3px);
        }

        .history-item {
            border-left: 5px solid #F97316;
            background: #F3E8FF;
            padding: 20px;
            margin-bottom: 18px;
            border-radius: 8px;
            line-height: 1.7;
        }

        .history-item p {
            margin: 7px 0;
        }

        .status {
            display: inline-block;
            font-weight: bold;
            text-transform: capitalize;
            color: #5B21B6;
            background: #EDE9FE;
            padding: 7px 12px;
            border-radius: 6px;
        }

        .empty {
            padding: 22px;
            background: #F3E8FF;
            border: 1px solid #C4B5FD;
            border-radius: 8px;
            text-align: center;
            color: #5B21B6;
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

            <h1>Update Fault</h1>

            <p>
                <?= htmlspecialchars($fault["fault_number"]) ?>
            </p>

            <a href="fault_details.php?id=<?= (int)$fault["id"] ?>" class="back">
                ← Back to Fault Details
            </a>

        </div>


        <?php if (!empty($message)): ?>

            <div class="message">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>


        <?php if (!empty($error)): ?>

            <div class="error">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>


        <div class="card">

            <h2>Fault Summary</h2>

            <div class="fault-summary">

                <p>
                    <strong>Fault Number:</strong>
                    <?= htmlspecialchars($fault["fault_number"]) ?>
                </p>

                <p>
                    <strong>Title:</strong>
                    <?= htmlspecialchars($fault["title"]) ?>
                </p>

                <p>
                    <strong>Reporter:</strong>
                    <?= htmlspecialchars($fault["reporter_name"]) ?>
                </p>

                <p>
                    <strong>Location:</strong>
                    <?= htmlspecialchars($fault["location"]) ?>
                </p>

                <p>
                    <strong>Current Status:</strong>
                    <span class="status">
                        <?= htmlspecialchars(str_replace("_", " ", $fault["status"])) ?>
                    </span>
                </p>

            </div>

        </div>


        <div class="card">

            <h2>Update Fault</h2>

            <form method="POST">

                <input
                    type="hidden"
                    name="fault_id"
                    value="<?= (int)$fault["id"] ?>">


                <label for="status">
                    New Status
                </label>

                <select name="status" id="status" required>

                    <option value="">
                        -- Select Status --
                    </option>

                    <option value="in_progress">
                        In Progress
                    </option>

                    <option value="resolved">
                        Resolved
                    </option>

                </select>


                <label for="remarks">
                    Remarks
                </label>

                <textarea
                    name="remarks"
                    id="remarks"
                    placeholder="Enter your progress, findings, or remarks..."
                    required></textarea>


                <label for="work_performed">
                    Work Performed
                </label>

                <textarea
                    name="work_performed"
                    id="work_performed"
                    placeholder="Describe the work you performed..."></textarea>


                <button type="submit">
                    Save Update
                </button>

            </form>

        </div>


        <div class="card">

            <h2>Fault Update History</h2>

            <?php if (empty($history)): ?>

                <div class="empty">
                    No updates have been recorded yet.
                </div>

            <?php else: ?>

                <?php foreach ($history as $update): ?>

                    <div class="history-item">

                        <p>

                            <strong>Status:</strong>

                            <?= htmlspecialchars(
                                str_replace("_", " ", $update["status"])
                            ) ?>

                        </p>

                        <p>

                            <strong>Updated By:</strong>

                            <?= htmlspecialchars($update["full_name"]) ?>

                            (<?= htmlspecialchars($update["role"]) ?>)

                        </p>

                        <p>

                            <strong>Remarks:</strong>

                            <?= nl2br(
                                htmlspecialchars($update["remarks"])
                            ) ?>

                        </p>

                        <?php if (!empty($update["work_performed"])): ?>

                            <p>

                                <strong>Work Performed:</strong>

                                <?= nl2br(
                                    htmlspecialchars($update["work_performed"])
                                ) ?>

                            </p>

                        <?php endif; ?>

                        <p>

                            <strong>Date:</strong>

                            <?= htmlspecialchars($update["created_at"]) ?>

                        </p>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </div>

</body>

</html>