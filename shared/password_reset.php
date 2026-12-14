
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db_connect.php';

// Generate CSRF token
if (empty($_SESSION['password_reset_csrf'])) {
    $_SESSION['password_reset_csrf'] = bin2hex(random_bytes(32));
}

$errorMessage = '';
$emailValue = '';

// Handle password reset form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $emailValue = strtolower(trim($_POST['email'] ?? ''));
    $otp = trim($_POST['otp'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    // 1. CSRF validation
    if (
        empty($_SESSION['password_reset_csrf']) ||
        !hash_equals($_SESSION['password_reset_csrf'], $csrfToken)
    ) {
        $errorMessage = 'Invalid request. Please refresh the page.';

    // 2. Email validation
    } elseif (
        !filter_var($emailValue, FILTER_VALIDATE_EMAIL) ||
        strlen($emailValue) > 50
    ) {
        $errorMessage = 'Please enter a valid email address.';

    // 3. OTP format validation
    } elseif (!preg_match('/^[0-9]{6}$/', $otp)) {
        $errorMessage = 'Enter the 6-digit password verification code.';

    // 4. Empty password validation
    } elseif ($password === '') {
        $errorMessage = 'Please enter your password.';

    // 5. Password strength validation
    } elseif (!preg_match(
        '/^(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s])\S{6,8}$/',
        $password
    )) {
        $errorMessage = 'Password must contain 6–8 characters, at least one uppercase letter, one number and one special character, without spaces.';

    // 6. Confirm password validation
    } elseif ($password !== $confirmPassword) {
        $errorMessage = 'Passwords do not match.';

    } else {

        // Retrieve OTP data from session
        $otpData = $_SESSION['password_reset_otp'] ?? null;

        // 7. Check OTP session data and email
        if (
            !is_array($otpData) ||
            !isset(
                $otpData['email'],
                $otpData['hash'],
                $otpData['expires_at'],
                $otpData['attempts']
            ) ||
            strcasecmp($otpData['email'], $emailValue) !== 0
        ) {
            $errorMessage = 'The verification code is invalid or expired. Request a new code.';

        // 8. Check OTP expiration
        } elseif (time() > $otpData['expires_at']) {

            unset($_SESSION['password_reset_otp']);

            $errorMessage = 'The verification code is invalid or expired. Request a new code.';

        // 9. Maximum OTP attempts validation
        } elseif ($otpData['attempts'] >= 5) {

            unset($_SESSION['password_reset_otp']);

            $errorMessage = 'Too many incorrect codes. Request a new code.';

        // 10. Verify OTP
        } elseif (!password_verify($otp, $otpData['hash'])) {

            $_SESSION['password_reset_otp']['attempts']++;

            if ($_SESSION['password_reset_otp']['attempts'] >= 5) {

                unset($_SESSION['password_reset_otp']);

                $errorMessage = 'Too many incorrect codes. Request a new code.';

            } else {

                $errorMessage = 'The verification code is incorrect.';

            }

        } else {

            // 11. Hash new password
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $updateStmt = null;
            $passwordUpdated = false;

            try {

                // Check whether the member exists first
                $checkStmt = $conn->prepare(
                    "SELECT CUSTOMER_EMAIL
                     FROM registered_member
                     WHERE CUSTOMER_EMAIL = ?
                     LIMIT 1"
                );

                if (!$checkStmt) {
                    throw new mysqli_sql_exception($conn->error);
                }

                $checkStmt->bind_param("s", $emailValue);
                $checkStmt->execute();

                $memberExists = $checkStmt->get_result()->num_rows === 1;

                $checkStmt->close();

                if (!$memberExists) {
                    throw new mysqli_sql_exception('Member account not found.');
                }

                // 12. Update password in database
                $updateStmt = $conn->prepare(
                    "UPDATE registered_member
                     SET CUSTOMER_PASSWORD = ?
                     WHERE CUSTOMER_EMAIL = ?"
                );

                if (!$updateStmt) {
                    throw new mysqli_sql_exception($conn->error);
                }

                if (
                    !$updateStmt->bind_param(
                        "ss",
                        $hashedPassword,
                        $emailValue
                    ) ||
                    !$updateStmt->execute()
                ) {
                    throw new mysqli_sql_exception($updateStmt->error);
                }

                // Successful SQL execution for an existing member
                $passwordUpdated = true;

            } catch (mysqli_sql_exception $exception) {

                error_log(
                    'Password reset update failed: ' .
                    $exception->getMessage()
                );

                $errorMessage = 'Unable to reset the password right now. Please try again.';

            } finally {

                if ($updateStmt instanceof mysqli_stmt) {
                    $updateStmt->close();
                }

            }

            // 13. Successful password reset
            if ($passwordUpdated) {

                // Remove used OTP and CSRF session data
                unset(
                    $_SESSION['password_reset_otp'],
                    $_SESSION['password_reset_otp_last_sent_at'],
                    $_SESSION['password_reset_csrf']
                );

                // Regenerate session ID
                session_regenerate_id(true);

                $_SESSION['password_reset_success'] =
                    'Your password has been reset. Sign in with your new password.';

                // Redirect to login page
                header('Location: /G01_WAD_PROJECT/index.php?page=login');
                exit();

            }

        }

    }

}

?>

<div class="signup-page">

    <form action="/G01_WAD_PROJECT/index.php?page=password_reset"
          method="POST"
          class="signup-form"
          id="passwordResetForm"
          novalidate>

        <div class="card signup-card">

            <div class="text-center mb-4">
                <h1 class="signup-title">Reset Password</h1>
                <p class="text-muted">
                    Verify your email and choose a new password.
                </p>
            </div>

            <!-- Display error message -->
            <?php if ($errorMessage !== ''): ?>

                <div class="alert alert-danger" role="alert">
                    <?php echo htmlspecialchars($errorMessage); ?>
                </div>

            <?php endif; ?>

            <!-- CSRF Token -->
            <input type="hidden"
                   name="csrf_token"
                   id="passwordResetCsrf"
                   value="<?php echo htmlspecialchars($_SESSION['password_reset_csrf']); ?>">

            <!-- Email Address -->
            <div class="mb-3">

                <label for="resetEmail" class="form-label">
                    Email Address
                </label>

                <div class="signup-email-row">

                    <input type="email"
                           class="form-control"
                           id="resetEmail"
                           name="email"
                           maxlength="50"
                           aria-describedby="resetEmailFeedback"
                           value="<?php echo htmlspecialchars($emailValue); ?>"
                           required>

                    <button type="button"
                            id="sendResetOtpBtn"
                            class="btn btn-primary signup-otp-btn">
                        Send code
                    </button>

                </div>

                <small id="resetEmailFeedback"
                       class="validation-error"
                       aria-live="polite"></small>

                <small id="resetOtpMessage"
                       class="form-text"
                       role="status"></small>

            </div>

            <!-- OTP -->
            <div class="mb-3">

                <label for="resetOtp" class="form-label">
                    Email verification code
                </label>

                <input type="text"
                       class="form-control"
                       id="resetOtp"
                       name="otp"
                       maxlength="6"
                       pattern="[0-9]{6}"
                       inputmode="numeric"
                       autocomplete="one-time-code"
                       aria-describedby="resetOtpFeedback"
                       required>

                <small id="resetOtpFeedback"
                       class="validation-error"
                       aria-live="polite"></small>

            </div>

            <!-- New Password -->
            <div class="mb-3">

                <label for="resetPassword" class="form-label">
                    New Password
                </label>

                <input type="password"
                       class="form-control"
                       id="resetPassword"
                       name="password"
                       minlength="6"
                       maxlength="8"
                       aria-describedby="resetPasswordFeedback"
                       autocomplete="new-password"
                       required>

                <small id="resetPasswordFeedback"
                       class="validation-error"
                       aria-live="polite"></small>

            </div>

            <!-- Confirm Password -->
            <div class="mb-3">

                <label for="confirmResetPassword" class="form-label">
                    Confirm New Password
                </label>

                <input type="password"
                       class="form-control"
                       id="confirmResetPassword"
                       name="confirm_password"
                       minlength="6"
                       maxlength="8"
                       aria-describedby="confirmResetPasswordFeedback"
                       autocomplete="new-password"
                       required>

                <small id="confirmResetPasswordFeedback"
                       class="validation-error"
                       aria-live="polite"></small>

            </div>

            <!-- Submit Button -->
            <button type="submit"
                    class="btn btn-primary w-100">
                Reset Password
            </button>

            <p class="text-center mt-4 mb-0">
                <a href="/G01_WAD_PROJECT/index.php?page=login">
                    Back to login
                </a>
            </p>

        </div>

    </form>

</div>
