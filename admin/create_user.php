<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"]);
    $staff_number = trim($_POST["staff_number"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $password = $_POST["password"];
    $role = $_POST["role"];
    $department = trim($_POST["department"]);

    if (
        empty($full_name) ||
        empty($staff_number) ||
        empty($email) ||
        empty($password) ||
        empty($department)
    ) {

        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";
    } elseif (!in_array($role, ["staff", "technician"], true)) {

        $error = "Invalid user role selected.";
    } elseif (strlen($password) < 8) {

        $error = "Password must be at least 8 characters.";
    } else {

        try {

            // Check whether the staff number or email already exists
            $checkSql = "SELECT id
                         FROM users
                         WHERE staff_number = :staff_number
                         OR email = :email
                         LIMIT 1";

            $checkStmt = $pdo->prepare($checkSql);

            $checkStmt->execute([
                ":staff_number" => $staff_number,
                ":email" => $email
            ]);

            if ($checkStmt->fetch()) {

                $error = "A user with that staff number or email already exists.";
            } else {

                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $sql = "INSERT INTO users
                        (
                            full_name,
                            staff_number,
                            email,
                            phone,
                            password,
                            role,
                            department,
                            status
                        )
                        VALUES
                        (
                            :full_name,
                            :staff_number,
                            :email,
                            :phone,
                            :password,
                            :role,
                            :department,
                            'active'
                        )";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    ":full_name" => $full_name,
                    ":staff_number" => $staff_number,
                    ":email" => $email,
                    ":phone" => $phone,
                    ":password" => $hashed_password,
                    ":role" => $role,
                    ":department" => $department
                ]);

                $message = "User account created successfully.";
            }
        } catch (PDOException $e) {

            $error = "Unable to create user. Please try again.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create User - KENGEN ICT Fault Tracking System</title>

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
            width: 650px;
            max-width: 90%;
            margin: 35px auto;
        }

        .top-bar {
            margin-bottom: 20px;
        }

        .back-link {
            color: #5B21B6;
            text-decoration: none;
            font-weight: bold;
            transition: color 0.2s ease;
        }

        .back-link:hover {
            color: #F97316;
        }

        .form-container {
            background: #FFFFFF;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(91, 33, 182, 0.12);
            border-top: 4px solid #9333EA;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        input,
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        input:focus,
        select:focus {
            outline: none;
            border-color: #9333EA;
            box-shadow: 0 0 5px rgba(147, 51, 234, 0.3);
        }

        .submit-button {
            background: #5B21B6;
            color: #FFFFFF;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
            transition: background 0.3s ease;
        }

        .submit-button:hover {
            background: #F97316;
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

        .required {
            color: #b00020;
        }

        .form-container h2 {
            color: #5B21B6;
        }
    </style>

</head>

<body>

    <div class="header">

        <h1>KENGEN ICT Fault Tracking System</h1>

        <p>Administrator - Create User</p>

    </div>

    <div class="container">

        <div class="top-bar">

            <a href="users.php" class="back-link">
                ← Back to Users
            </a>

        </div>

        <div class="form-container">

            <h2>Create User Account</h2>

            <p>
                Create an account for a Staff member or Technician.
            </p>

            <br>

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

                    <label for="full_name">
                        Full Name <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        placeholder="Enter full name"
                        required>

                </div>

                <div class="form-group">

                    <label for="staff_number">
                        Staff Number <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        id="staff_number"
                        name="staff_number"
                        placeholder="e.g. KGN001"
                        required>

                </div>

                <div class="form-group">

                    <label for="email">
                        Email <span class="required">*</span>
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter email address"
                        required>

                </div>

                <div class="form-group">

                    <label for="phone">
                        Phone Number
                    </label>

                    <input
                        type="text"
                        id="phone"
                        name="phone"
                        placeholder="e.g. 0712345678">

                </div>

                <div class="form-group">

                    <label for="department">
                        Department <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        id="department"
                        name="department"
                        placeholder="e.g. ICT"
                        required>

                </div>

                <div class="form-group">

                    <label for="role">
                        User Role <span class="required">*</span>
                    </label>

                    <select id="role" name="role" required>

                        <option value="">Select role</option>

                        <option value="staff">
                            Staff
                        </option>

                        <option value="technician">
                            Technician
                        </option>

                    </select>

                </div>

                <div class="form-group">

                    <label for="password">
                        Password <span class="required">*</span>
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Minimum 8 characters"
                        minlength="8"
                        required>

                </div>

                <button type="submit" class="submit-button">
                    Create User
                </button>

            </form>

        </div>

    </div>

</body>

</html>