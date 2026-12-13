<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db_connect.php';

$errorMessage = '';
$successMessage = '';
$passwordResetSuccess = '';

// DISPLAY LOGIN ERROR
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    $errorMessage = $_SESSION['login_error'] ?? '';
    unset($_SESSION['login_error']);
    $successMessage = $_SESSION['signup_success'] ?? '';
    unset($_SESSION['signup_success']);
    $passwordResetSuccess = $_SESSION['password_reset_success'] ?? '';
    unset($_SESSION['password_reset_success']);

}

// PROCESS LOGIN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {

        $errorMessage = 'Please fill in all fields.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $errorMessage = 'Please enter a valid email address.';

    } else {

        // STEP 1: CHECK ADMINISTRATOR TABLE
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

        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // ADMIN FOUND
        if ($admin) {

            if (password_verify($password, $admin['ADMIN_PASSWORD'])) {

                session_regenerate_id(true);

                // Clear Member Session
                unset(
                    $_SESSION['user_id'],
                    $_SESSION['email'],
                    $_SESSION['customer_email'],
                    $_SESSION['name'],
                    $_SESSION['edit_booking_data'],
                    $_SESSION['edit_cart_item_id'],
                    $_SESSION['edit_cart_key']
                );

                // Set Admin Session
                $_SESSION['admin_id'] = $admin['ADMIN_ID'];
                $_SESSION['admin_username'] = $admin['ADMIN_USERNAME'];
                $_SESSION['role'] = 'admin';
                $_SESSION['user_type'] = 'admin';

                header("Location: /G01_WAD_PROJECT/index.php?page=dashboard");
                exit();

            } else {

                $errorMessage = 'Invalid email or password.';

            }

        }

        // STEP 2: IF NOT ADMIN, CHECK REGISTERED MEMBER TABLE
        else {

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

            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($user && password_verify($password, $user['CUSTOMER_PASSWORD'])) {

                session_regenerate_id(true);

                // Clear Admin Session
                unset(
                    $_SESSION['admin_id'],
                    $_SESSION['admin_username'],
                    $_SESSION['edit_booking_data'],
                    $_SESSION['edit_cart_item_id'],
                    $_SESSION['edit_cart_key']
                );

                // Set Member Session
                $_SESSION['user_id'] = $user['CUSTOMER_ID'];
                $_SESSION['email'] = $user['CUSTOMER_EMAIL'];
                $_SESSION['customer_email'] = $user['CUSTOMER_EMAIL'];
                $_SESSION['name'] = $user['CUSTOMER_NAME'];
                $_SESSION['role'] = 'member';
                $_SESSION['user_type'] = 'member';

                header("Location: /G01_WAD_PROJECT/index.php?page=services");
                exit();

            } else {

                $errorMessage = 'Invalid email or password.';

            }

        }

    }

    // REDIRECT AFTER FAILED LOGIN
    if ($errorMessage !== '') {

        $_SESSION['login_error'] = $errorMessage;

        header("Location: /G01_WAD_PROJECT/index.php?page=login");
        exit();

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Log In</title>

    <script src="/G01_WAD_PROJECT/assets/js/login.js?v=<?= filemtime(__DIR__ . '/../assets/js/login.js') ?>" defer></script>

</head>

<body>

    <form action="/G01_WAD_PROJECT/index.php?page=login"
          method="POST"
          id="loginForm">

        <div class="card loginCard" main class="login-main">

            <h3 class="loginTitle">Log In</h3>
            <p align="center" style="color: #666;">
                Welcome back! Start your journey with us.
            </p>
            <?php if ($successMessage !== ''): ?>
                <div class="alert alert-success" role="status">
                    <?php echo htmlspecialchars($successMessage); ?>
                </div>
            <?php endif; ?>
            <?php if ($passwordResetSuccess !== ''): ?>
                <div class="alert alert-success" role="status">
                    <?php echo htmlspecialchars($passwordResetSuccess); ?>
                </div>
            <?php endif; ?>
            <label>Email *</label>
            <input type="email" name="email" id="email"  placeholder="example@gmail.com" required>
             <small id="emailError" style="color:red;"></small>


            <label>Password *</label>
            <input type="password" name="password" id="password" placeholder="Enter your password" required>
            <small id="passwordError" style="color:red;"></small>
            <p>
                <a href="/G01_WAD_PROJECT/index.php?page=password_reset">Forgot password?</a>
            </p>

            <p id="errorMessage" style="color:red;">
                <?php echo htmlspecialchars($errorMessage); ?>
            </p>

            <input type="submit" value="Log in">

            <p align="center">
                <br>No account?
                <a href="/G01_WAD_PROJECT/index.php?page=signup">Sign Up</a>
            </p>

        </div>

        <p align="center">or</p>

        <div style="text-align:center;">

            <a href="/G01_WAD_PROJECT/index.php?page=services"
               class="button">
                Continue as Public User
            </a>

        </div>

    </form>

</body>
</html>

