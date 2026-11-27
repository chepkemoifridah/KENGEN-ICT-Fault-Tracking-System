<?php

session_start();

require_once "config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $staff_number = trim($_POST["staff_number"]);
    $password = $_POST["password"];

    if (empty($staff_number) || empty($password)) {

        $error = "Please enter your staff number and password.";
    } else {

        $sql = "SELECT * FROM users
                WHERE staff_number = :staff_number
                AND status = 'active'
                LIMIT 1";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':staff_number' => $staff_number
        ]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user["password"])) {

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["staff_number"] = $user["staff_number"];
            $_SESSION["role"] = $user["role"];

            if ($user["role"] === "admin") {

                header("Location: admin/dashboard.php");
                exit;
            } elseif ($user["role"] === "technician") {

                header("Location: technician/dashboard.php");
                exit;
            } elseif ($user["role"] === "staff") {

                header("Location: staff/dashboard.php");
                exit;
            }
        } else {

            $error = "Invalid staff number or password.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>KENGEN ICT Fault Tracking System - Login</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background-image: url("images/Turbine.webp");
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            width: 400px;
            max-width: 100%;
            background: rgba(255, 255, 255, 0.96);

            padding: 35px;

            border-radius: 10px;
            border: 2px solid #9333EA;
            box-shadow: 0 8px 20px rgba(91, 33, 182, 0.25);
        }

        .logo-section {
            text-align: center;
            margin-bottom: 25px;
        }

        .logo-section h1 {
            font-size: 24px;
            margin-bottom: 8px;
            color: #5B21B6;
            font-weight: 800;
        }

        .logo-section p {
            color: #6B7280;
            font-size: 14px;
            line-height: 1.6;
        }

        .error-message {
            background: #ffe5e5;
            color: #b00020;

            padding: 10px;

            border-radius: 6px;

            margin-bottom: 18px;

            font-size: 14px;

            text-align: center;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;

            margin-bottom: 7px;

            font-weight: bold;

            font-size: 14px;
        }

        .form-group input {
            width: 100%;

            padding: 12px;

            border: 1px solid #ccc;

            border-radius: 6px;

            font-size: 15px;
        }

        .form-group input:focus {
            outline: none;

            border-color: #9333EA;

            box-shadow: 0 0 5px rgba(147, 51, 234, 0.3);
        }

        .login-button {
            width: 100%;

            padding: 12px;

            border: none;

            border-radius: 6px;

            background: #5B21B6;

            color: white;

            font-size: 16px;

            cursor: pointer;
        }

        .login-button:hover {
            background: #f97316;
        }

        .footer {
            text-align: center;

            margin-top: 20px;

            color: #5B21B6;

            font-size: 12px;
        }

        .logo {
            text-align: center;
            margin-bottom: 20px;
        }

        .logo img {
            width: 150px;
            height: auto;
            object-fit: contain;
        }

        .password-container {
            position: relative;
            display: flex;
            align-items: center;
        }

        .password-container input {
            width: 100%;
            padding: 10px 40px 10px 12px;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }
    </style>

</head>

<body>

    <div class="login-container">

        <div class="logo-section">

            <div class="logo">

                <img src="images/logo.jfif" alt="KenGen Logo">

            </div>

            <h1>ICT Fault Tracking System</h1>

        </div>


        <?php if (!empty($error)): ?>

            <div class="error-message">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>


        <form action="" method="POST">

            <div class="form-group">

                <label for="staff_number">
                    Staff Number
                </label>

                <input
                    type="text"
                    id="staff_number"
                    name="staff_number"
                    placeholder="Enter your staff number"
                    required>

            </div>


            <div class="form-group">

                <label for="password">
                    Password
                </label>

                <div class="password-container">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        required>

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword()"
                        aria-label="Show password">

                        👁
                    </button>

                </div>



            </div>


            <button
                type="submit"
                class="login-button">

                Login

            </button>

        </form>


        <div class="footer">

            KENGEN ICT Department

        </div>

    </div>

    <script>
        function togglePassword() {

            const password =
                document.getElementById("password");

            if (password.type === "password") {
                password.type = "text";
            } else {
                password.type = "password";
            }
        }
    </script>

</body>

</html>