<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db_connect.php';

$errorMessage = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {

        $errorMessage = "Please fill in all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $errorMessage = "Please enter a valid email address.";

    } else {

        $adminEmail = '/^\d+@siswa\.unimas\.my$/i';

        if (preg_match($adminEmail, $email)) {

            $stmt = $conn->prepare(
                "SELECT ADMIN_ID, ADMIN_PASSWORD, ADMIN_USERNAME
                 FROM administrator
                 WHERE ADMIN_ID = ?"
            );

            if (!$stmt) {
                die("Database error: " . $conn->error);
            }

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($result->num_rows === 1) {

                $admin = $result->fetch_assoc();

                if (password_verify($password, $admin['ADMIN_PASSWORD'])) {

                    session_regenerate_id(true);

                    unset(
                        $_SESSION['user_id'],
                        $_SESSION['email'],
                        $_SESSION['name']
                    );

                    $_SESSION['admin_id'] = $admin['ADMIN_ID'];
                    $_SESSION['admin_username'] = $admin['ADMIN_USERNAME'];
                    $_SESSION['user_type'] = 'admin';

                    header("Location: /G01_WAD_PROJECT/admin/dashboard.php");
                    exit();

                } else {

                    $errorMessage = "Invalid email or password.";

                }

            } else {

                $errorMessage = "Invalid email or password.";

            }

            $stmt->close();

        } else {

            $stmt = $conn->prepare(
                "SELECT CUSTOMER_ID,
                        CUSTOMER_NAME,
                        CUSTOMER_EMAIL,
                        CUSTOMER_PASSWORD
                 FROM registered_member
                 WHERE CUSTOMER_EMAIL = ?"
            );

            if (!$stmt) {
                die("Database error: " . $conn->error);
            }

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($result->num_rows === 1) {

                $user = $result->fetch_assoc();

                if (password_verify($password, $user['CUSTOMER_PASSWORD'])) {

                    session_regenerate_id(true);

                    unset(
                        $_SESSION['admin_id'],
                        $_SESSION['admin_username']
                    );

                    $_SESSION['user_id'] = $user['CUSTOMER_ID'];
                    $_SESSION['email'] = $user['CUSTOMER_EMAIL'];
                    $_SESSION['name'] = $user['CUSTOMER_NAME'];
                    $_SESSION['user_type'] = 'member';

                    header("Location: /G01_WAD_PROJECT/shared/services.php");
                    exit();

                } else {

                    $errorMessage = "Invalid email or password.";

                }

            } else {

                $errorMessage = "Invalid email or password.";

            }

            $stmt->close();

        }
    }
}

?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In</title>
    <script src="../assets/js/login.js" defer></script>
</head>
<body>

   <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>"
      method="POST"
      id="loginForm">

    <div class="card">

        <h1>Log In</h1>

        <label>Email*</label>
        <input type="email" name="email" id="email" required>

        <label>Password*</label>
        <input type="password" name="password" id="password" required>

        <p id="errorMessage" style="color:red;">
            <?php echo htmlspecialchars($errorMessage); ?>
        </p>

        <input type="submit" value="Log in">

        <p align="center">
            No account? <a href="signup.php">Sign Up</a>
        </p>

    </div>

    <p align="center">or</p>

    <div style="text-align:center;">
        <a href="services.php" class="button">
            Continue as Public User
        </a>
    </div>

</form>

</body>
</html>

