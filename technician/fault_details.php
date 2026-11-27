<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "technician") {
    header("Location: ../login.php");
    exit;
}

$technician_id = $_SESSION["user_id"];

$fault_id = $_GET["id"] ?? "";

if (!ctype_digit($fault_id)) {
    die("Invalid fault.");
}

/*
|--------------------------------------------------------------------------
| Get fault details
|--------------------------------------------------------------------------
*/

$sql = "SELECT
            faults.*,
            users.full_name AS reporter_name,
            users.staff_number AS reporter_staff_number,
            users.email AS reporter_email,
            users.phone AS reporter_phone
        FROM faults
        INNER JOIN fault_assignments
            ON faults.id = fault_assignments.fault_id
        INNER JOIN users
            ON faults.reported_by = users.id
        WHERE faults.id = :fault_id
        AND fault_assignments.technician_id = :technician_id
        LIMIT 1";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ":fault_id" => $fault_id,
    ":technician_id" => $technician_id
]);

$fault = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$fault) {
    die("Fault not found or this fault is not assigned to you.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        Fault Details | KENGEN ICT Fault Tracking System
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
            background: linear-gradient(120deg, #5B21B6, #9333EA, #f97316);
            color: white;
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
            padding-bottom: 12px;
            margin-bottom: 20px;
        }

        .detail {
            display: grid;
            grid-template-columns: 200px 1fr;
            gap: 15px;
            padding: 14px 0;
            border-bottom: 1px solid #E9D5FF;
            line-height: 1.6;
        }

        .label {
            font-weight: 700;
            color: #5B21B6;
            font-size: 15px;
        }

        .description {
            background: #F3E8FF;
            border-left: 5px solid #F97316;
            padding: 22px;
            border-radius: 8px;
            line-height: 1.9;
            color: #374151;
            font-size: 16px;
            min-height: 100px;
        }

        .badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 4px;
            font-size: 13px;
            font-weight: bold;
        }

        .assigned {
            background: #EDE9FE;
            color: #5B21B6;
        }

        .in_progress {
            background: #FFEDD5;
            color: #9A3412;
        }

        .resolved {
            background: #DCFCE7;
            color: #166534;
        }

        .closed {
            background: #E0E7FF;
            color: #3730A3;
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

        .action-button {
            display: inline-block;
            padding: 12px 20px;
            background: #F97316;
            color: #FFFFFF;
            text-decoration: none;
            border-radius: 7px;
            font-weight: 600;
            margin-right: 8px;
            margin-top: 10px;
            transition: background 0.3s ease;
        }

        .action-button:hover {
            background: #5B21B6;
            transform: translateY(-3px);
            box-shadow: 0 5px 12px rgba(91, 33, 182, 0.25);
        }

        @media (max-width: 600px) {

            .detail {
                grid-template-columns: 1fr;
            }

        }
    </style>

</head>

<body>

    <div class="staff-background">

        <img src="..//images/server.jpeg" alt="KenGen Technician and Industrial Operation">
    </div>

    <div class="container">

        <div class="header">

            <h1>
                Fault Details
            </h1>

            <p>
                <?= htmlspecialchars($fault["fault_number"]) ?>
            </p>

            <a href="faults.php" class="back">
                ← Back to My Faults
            </a>

        </div>


        <div class="card">

            <h2>Fault Information</h2>

            <div class="detail">

                <div class="label">
                    Fault Number
                </div>

                <div>
                    <?= htmlspecialchars($fault["fault_number"]) ?>
                </div>

            </div>


            <div class="detail">

                <div class="label">
                    Title
                </div>

                <div>
                    <?= htmlspecialchars($fault["title"]) ?>
                </div>

            </div>


            <div class="detail">

                <div class="label">
                    Category
                </div>

                <div>
                    <?= htmlspecialchars($fault["category"]) ?>
                </div>

            </div>


            <div class="detail">

                <div class="label">
                    Location
                </div>

                <div>
                    <?= htmlspecialchars($fault["location"]) ?>
                </div>

            </div>


            <div class="detail">

                <div class="label">
                    Priority
                </div>

                <div>

                    <span class="<?= htmlspecialchars($fault["priority"]) ?>">

                        <?= ucfirst(htmlspecialchars($fault["priority"])) ?>

                    </span>

                </div>

            </div>


            <div class="detail">

                <div class="label">
                    Status
                </div>

                <div>

                    <span class="badge <?= htmlspecialchars($fault["status"]) ?>">

                        <?= ucfirst(
                            str_replace(
                                "_",
                                " ",
                                htmlspecialchars($fault["status"])
                            )
                        ) ?>

                    </span>

                </div>

            </div>


            <div class="detail">

                <div class="label">
                    Date Reported
                </div>

                <div>
                    <?= htmlspecialchars($fault["created_at"]) ?>
                </div>

            </div>


            <div class="detail">

                <div class="label">
                    Last Updated
                </div>

                <div>
                    <?= htmlspecialchars($fault["updated_at"]) ?>
                </div>

            </div>

        </div>


        <div class="card">

            <h2>Fault Description</h2>

            <div class="description">

                <?= nl2br(htmlspecialchars($fault["description"])) ?>

            </div>

        </div>


        <div class="card">

            <h2>Reported By</h2>

            <div class="detail">

                <div class="label">
                    Name
                </div>

                <div>
                    <?= htmlspecialchars($fault["reporter_name"]) ?>
                </div>

            </div>


            <div class="detail">

                <div class="label">
                    Staff Number
                </div>

                <div>
                    <?= htmlspecialchars($fault["reporter_staff_number"]) ?>
                </div>

            </div>


            <div class="detail">

                <div class="label">
                    Email
                </div>

                <div>
                    <?= htmlspecialchars($fault["reporter_email"]) ?>
                </div>

            </div>


            <div class="detail">

                <div class="label">
                    Phone
                </div>

                <div>
                    <?= htmlspecialchars($fault["reporter_phone"]) ?>
                </div>

            </div>

        </div>


        <div class="card">

            <h2>Technician Actions</h2>

            <p>
                Use the actions below to work on this fault.
            </p>

            <a
                href="update_fault.php?id=<?= (int)$fault["id"] ?>"
                class="action-button">
                Update Fault
            </a>

        </div>

    </div>

</body>

</html>