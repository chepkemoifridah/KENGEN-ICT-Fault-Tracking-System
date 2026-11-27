<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

$message = "";
$error = "";

/*
|--------------------------------------------------------------------------
| Handle Fault Assignment
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fault_id = $_POST["fault_id"] ?? "";
    $technician_id = $_POST["technician_id"] ?? "";

    if (!ctype_digit($fault_id) || !ctype_digit($technician_id)) {

        $error = "Please select a valid fault and technician.";
    } else {

        try {

            $pdo->beginTransaction();

            /*
            |--------------------------------------------------------------------------
            | Get the selected fault
            |--------------------------------------------------------------------------
            */

            $faultSql = "SELECT *
                         FROM faults
                         WHERE id = :fault_id
                         FOR UPDATE";

            $faultStmt = $pdo->prepare($faultSql);

            $faultStmt->execute([
                ":fault_id" => $fault_id
            ]);

            $fault = $faultStmt->fetch(PDO::FETCH_ASSOC);

            if (!$fault) {

                throw new Exception("Fault not found.");
            }

            if ($fault["status"] !== "reported") {

                throw new Exception(
                    "This fault has already been assigned or processed."
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Check Technician
            |--------------------------------------------------------------------------
            */

            $technicianSql = "SELECT id, full_name
                              FROM users
                              WHERE id = :technician_id
                              AND role = 'technician'
                              AND status = 'active'
                              LIMIT 1";

            $technicianStmt = $pdo->prepare($technicianSql);

            $technicianStmt->execute([
                ":technician_id" => $technician_id
            ]);

            $technician = $technicianStmt->fetch(PDO::FETCH_ASSOC);

            if (!$technician) {

                throw new Exception(
                    "Selected technician is not available."
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Create Assignment
            |--------------------------------------------------------------------------
            */

            $assignmentSql = "INSERT INTO fault_assignments
                              (
                                  fault_id,
                                  technician_id,
                                  assigned_by
                              )
                              VALUES
                              (
                                  :fault_id,
                                  :technician_id,
                                  :assigned_by
                              )";

            $assignmentStmt = $pdo->prepare($assignmentSql);

            $assignmentStmt->execute([
                ":fault_id" => $fault_id,
                ":technician_id" => $technician_id,
                ":assigned_by" => $_SESSION["user_id"]
            ]);

            /*
            |--------------------------------------------------------------------------
            | Update Fault Status
            |--------------------------------------------------------------------------
            */

            $updateFaultSql = "UPDATE faults
                               SET status = 'assigned'
                               WHERE id = :fault_id";

            $updateFaultStmt = $pdo->prepare($updateFaultSql);

            $updateFaultStmt->execute([
                ":fault_id" => $fault_id
            ]);

            /*
            |--------------------------------------------------------------------------
            | Create Notification
            |--------------------------------------------------------------------------
            */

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
                ":user_id" => $technician_id,
                ":fault_id" => $fault_id,
                ":message" => "You have been assigned fault "
                    . $fault["fault_number"]
                    . ": "
                    . $fault["title"]
            ]);

            $pdo->commit();

            $message = "Fault " . $fault["fault_number"]
                . " assigned successfully to "
                . $technician["full_name"] . ".";
        } catch (Exception $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e->getMessage();
        }
    }
}

/*
|--------------------------------------------------------------------------
| Get Reported Faults
|--------------------------------------------------------------------------
*/

$faultSql = "SELECT
                faults.id,
                faults.fault_number,
                faults.category,
                faults.title,
                faults.description,
                faults.location,
                faults.priority,
                faults.created_at,
                users.full_name AS reporter_name,
                users.staff_number AS reporter_staff_number
             FROM faults
             INNER JOIN users
                ON faults.reported_by = users.id
             WHERE faults.status = 'reported'
             ORDER BY faults.created_at DESC";

$faultStmt = $pdo->query($faultSql);

$faults = $faultStmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Get Active Technicians
|--------------------------------------------------------------------------
*/

$technicianSql = "SELECT
                    id,
                    full_name,
                    staff_number,
                    department
                  FROM users
                  WHERE role = 'technician'
                  AND status = 'active'
                  ORDER BY full_name ASC";

$technicianStmt = $pdo->query($technicianSql);

$technicians = $technicianStmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Assign Fault | KENGEN ICT Fault Tracking System</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f8f5fc;
            color: #222;
        }

        .container {
            width: 90%;
            max-width: 1100px;
            margin: 40px auto;
        }

        .header {
            background: linear-gradient(120deg, #5B21B6, #9333EA, #F97316);
            color: #FFFFFF;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            text-align: center;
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
            padding: 9px 14px;
            background: #FFFFFF;
            color: #5B21B6;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            transition: background 0.3s ease, color 0.3s ease;
        }

        .back:hover {
            background: #f97316;
            color: #FFFFFF;
        }

        .message {
            background: #d4edda;
            color: #155724;
            padding: 14px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 14px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .card {
            background: #FFFFFF;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 3px 12px rgba(91, 33, 182, 0.12);
            border-top: 4px solid #9333EA;
        }

        .card h2 {
            margin-top: 0;
            color: #5B21B6;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 15px;
            background: #FFFFFF;
        }

        select:focus {
            outline: none;
            border-color: #9333EA;
            box-shadow: 0 0 5px rgba(147, 51, 234, 0.3);
        }

        button {
            padding: 12px 20px;
            background: #5B21B6;
            color: #FFFFFF;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 15px;
            transition: background 0.3s ease;
        }

        button:hover {
            background: #F97316;
        }

        .fault-details {
            background: #F3E8FF;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #9333EA;
        }

        .fault-details p {
            margin: 8px 0;
        }

        .empty {
            padding: 20px;
            background: #F3E8FF;
            border-radius: 8px;
            text-align: center;
        }
    </style>

</head>

<body>

    <div class="container">

        <div class="header">

            <h1>Assign ICT Fault</h1>

            <p>
                Assign reported faults to available technicians.
            </p>

            <a href="dashboard.php" class="back">
                ← Back to Dashboard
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

            <h2>Assign Fault</h2>

            <?php if (empty($faults)): ?>

                <div class="empty">
                    There are currently no reported faults waiting for assignment.
                </div>

            <?php elseif (empty($technicians)): ?>

                <div class="empty">
                    There are currently no active technicians available.
                </div>

            <?php else: ?>

                <form method="POST">

                    <label for="fault_id">
                        Select Fault
                    </label>

                    <select name="fault_id" id="fault_id" required>

                        <option value="">
                            -- Select a reported fault --
                        </option>

                        <?php foreach ($faults as $fault): ?>

                            <option value="<?= (int)$fault["id"] ?>">

                                <?= htmlspecialchars($fault["fault_number"]) ?>
                                -
                                <?= htmlspecialchars($fault["title"]) ?>
                                -
                                <?= htmlspecialchars($fault["location"]) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>


                    <label for="technician_id">
                        Select Technician
                    </label>

                    <select name="technician_id" id="technician_id" required>

                        <option value="">
                            -- Select a technician --
                        </option>

                        <?php foreach ($technicians as $technician): ?>

                            <option value="<?= (int)$technician["id"] ?>">

                                <?= htmlspecialchars($technician["full_name"]) ?>
                                -
                                <?= htmlspecialchars($technician["staff_number"]) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>


                    <button type="submit">
                        Assign Fault
                    </button>

                </form>

            <?php endif; ?>

        </div>


        <?php if (!empty($faults)): ?>

            <div class="card">

                <h2>Reported Faults</h2>

                <?php foreach ($faults as $fault): ?>

                    <div class="fault-details">

                        <p>
                            <strong>Fault Number:</strong>
                            <?= htmlspecialchars($fault["fault_number"]) ?>
                        </p>

                        <p>
                            <strong>Title:</strong>
                            <?= htmlspecialchars($fault["title"]) ?>
                        </p>

                        <p>
                            <strong>Category:</strong>
                            <?= htmlspecialchars($fault["category"]) ?>
                        </p>

                        <p>
                            <strong>Reporter:</strong>
                            <?= htmlspecialchars($fault["reporter_name"]) ?>
                            (<?= htmlspecialchars($fault["reporter_staff_number"]) ?>)
                        </p>

                        <p>
                            <strong>Location:</strong>
                            <?= htmlspecialchars($fault["location"]) ?>
                        </p>

                        <p>
                            <strong>Priority:</strong>
                            <?= htmlspecialchars($fault["priority"]) ?>
                        </p>

                        <p>
                            <strong>Description:</strong>
                            <?= htmlspecialchars($fault["description"]) ?>
                        </p>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>

</body>

</html>