<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "staff") {
    header("Location: ../login.php");
    exit;
}

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category = trim($_POST["category"]);
    $title = trim($_POST["title"]);
    $description = trim($_POST["description"]);
    $location = trim($_POST["location"]);
    $priority = $_POST["priority"];

    if (
        empty($category) ||
        empty($title) ||
        empty($description) ||
        empty($location)
    ) {

        $error = "Please fill in all required fields.";
    } else {

        try {

            // Generate a unique fault number
            $fault_number = "FLT-" . date("Y") . "-" . strtoupper(substr(uniqid(), -6));

            $sql = "INSERT INTO faults
                    (fault_number, reported_by, category, title, description, location, priority)
                    VALUES
                    (:fault_number, :reported_by, :category, :title, :description, :location, :priority)";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ":fault_number" => $fault_number,
                ":reported_by" => $_SESSION["user_id"],
                ":category" => $category,
                ":title" => $title,
                ":description" => $description,
                ":location" => $location,
                ":priority" => $priority
            ]);

            $message = "Fault reported successfully. Fault Number: " . $fault_number;
        } catch (PDOException $e) {

            $error = "Unable to report fault. Please try again.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Report Fault - KENGEN ICT Fault Tracking System</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f8;
            margin: 0;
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
            background: rgba(0, 0, 0, 0.3);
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
            margin: 0;
        }

        .container {
            width: 700px;
            max-width: 90%;
            margin: 40px auto;
            position: relative;
            z-index: 2;
        }

        .form-container {
            background: rgba(255, 255, 255, 0.97);
            padding: 35px;
            border-radius: 12px;
            border: 2px solid #9333EA;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
        }

        .form-container h2 {
            color: #5B21B2;
            font-size: 25px;
            margin-top: 0;
            margin-bottom: 25px;
        }

        .fo rm-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 700;
            color: #374151;
            font-size: 16px;
        }

        input,
        textarea,
        select {
            width: 100%;
            padding: 13px;
            border: 1px solid #D1D5DB;
            border-radius: 7px;
            font-size: 16px;
            box-sizing: border-box;
            background: #FFFFFF;
            color: #374151;
        }

        textarea {
            height: 120px;
            resize: vertical;
        }

        .submit-button {
            background: #F97316;
            color: white;
            border: none;
            padding: 13px 22px;
            border-radius: 7px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: background 0, 3s ease;
        }

        .submit-button:hover {
            background: #5B21B2;
        }

        .success {
            background: #e5f7e8;
            color: #176b2c;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .error {
            background: #ffe5e5;
            color: #b00020;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #F97316;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .back-link:hover {
            color: #5B21B2;
            text-decoration: underline;
        }
    </style>

</head>

<body>

    <div class="staff-background">

        <img src="..//images/main.jpeg" alt="KenGen Geothermal Power Station">
    </div>

    <div class="header">

        <h1>KENGEN ICT Fault Tracking System</h1>

        <p>Report ICT Fault</p>

    </div>

    <div class="container">

        <a href="dashboard.php" class="back-link">
            ← Back to Dashboard
        </a>

        <div class="form-container">

            <h2>Report a New ICT Fault</h2>

            <?php if (!empty($message)): ?>

                <div class="success">
                    <?= htmlspecialchars($message) ?>
                </div>

            <?php endif; ?>

            <?php if (!empty($error)): ?>

                <div class="error">
                    <?= htmlspecialchars($error) ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="">

                <div class="form-group">

                    <label for="category">
                        Fault Category
                    </label>

                    <select id="category" name="category" required>

                        <option value="">Select category</option>

                        <option value="Hardware">Hardware</option>

                        <option value="Software">Software</option>

                        <option value="Network">Network</option>

                        <option value="Printer">Printer</option>

                        <option value="Email">Email</option>

                        <option value="System Access">System Access</option>

                        <option value="Other">Other</option>

                    </select>

                </div>

                <div class="form-group">

                    <label for="title">
                        Fault Title
                    </label>

                    <input
                        type="text"
                        id="title"
                        name="title"
                        placeholder="e.g. Computer cannot connect to network"
                        required>

                </div>

                <div class="form-group">

                    <label for="description">
                        Fault Description
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        placeholder="Describe the problem in detail..."
                        required></textarea>

                </div>

                <div class="form-group">

                    <label for="location">
                        Location
                    </label>

                    <input
                        type="text"
                        id="location"
                        name="location"
                        placeholder="e.g. Geothermal Plaza, ICT Office"
                        required>

                </div>

                <div class="form-group">

                    <label for="priority">
                        Priority
                    </label>

                    <select id="priority" name="priority" required>

                        <option value="low">Low</option>

                        <option value="medium" selected>Medium</option>

                        <option value="high">High</option>

                        <option value="critical">Critical</option>

                    </select>

                </div>

                <button type="submit" class="submit-button">
                    Submit Fault
                </button>

            </form>

        </div>

    </div>

</body>

</html>