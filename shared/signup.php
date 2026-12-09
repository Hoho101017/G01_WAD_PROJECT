
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db_connect.php';

// Generate CSRF Token
if (empty($_SESSION['signup_csrf'])) {
    $_SESSION['signup_csrf'] = bin2hex(random_bytes(32));
}

$errorMessage = "";
$successMessage = "";

// Preserve form values when validation fails
$formData = [
    'full_name' => '',
    'phone' => '',
    'email' => '',
    'address' => ''
];


// ========================================
// PROCESS SIGNUP FORM
// ========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $otp = trim($_POST['otp'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $formData = [
        'full_name' => $fullName,
        'phone' => $phone,
        'email' => $email,
        'address' => $address
    ];

    $csrfToken = $_POST['csrf_token'] ?? '';

    // Validate CSRF token
    if (
        empty($_SESSION['signup_csrf']) ||
        !hash_equals($_SESSION['signup_csrf'], $csrfToken)
    ) {

        $errorMessage = "Invalid request. Please refresh the page.";

    }

    // Check required fields
    elseif (
        $fullName === '' ||
        $phone === '' ||
        $email === '' ||
        $otp === '' ||
        $address === '' ||
        $password === '' ||
        $confirmPassword === ''
    ) {

        $errorMessage = "Please fill in all required fields.";

    }

    // Validate Full Name
    elseif (strlen($fullName) > 100) {

        $errorMessage = "Full name must not exceed 100 characters.";

    }

    // Validate Phone Number
    elseif (
        strlen($phone) > 15 ||
        !preg_match('/^[0-9+\-\s()]{8,15}$/', $phone)
    ) {

        $errorMessage = "Please enter a valid phone number.";

    }

    // Validate Email
    elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 50
    ) {

        $errorMessage = "Please enter a valid email address.";

    }

    // Validate Address
    elseif (strlen($address) > 100) {

        $errorMessage = "Address must not exceed 100 characters.";

    }

    // Validate Password Length
    elseif (strlen($password) < 8) {

        $errorMessage = "Password must contain at least 8 characters.";

    }

    // Confirm Password
    elseif ($password !== $confirmPassword) {

        $errorMessage = "Passwords do not match.";

    }

    else {

        // Check whether email already exists
        $checkStmt = $conn->prepare(
            "SELECT CUSTOMER_ID
             FROM registered_member
             WHERE CUSTOMER_EMAIL = ?
             LIMIT 1"
        );

        $checkStmt->bind_param("s", $email);
        $checkStmt->execute();

        $existingUser = $checkStmt->get_result()->fetch_assoc();

        $checkStmt->close();

        if ($existingUser) {

            $errorMessage = "This email is already registered. Please log in.";

        } else {

            // ========================================
            // VERIFY EMAIL OTP
            // ========================================

            $otpData = $_SESSION['signup_otp'] ?? null;

            if (
                !is_array($otpData) ||
                !isset(
                    $otpData['email'],
                    $otpData['hash'],
                    $otpData['expires_at'],
                    $otpData['attempts']
                ) ||
                strcasecmp($otpData['email'], $email) !== 0
            ) {

                $errorMessage = "Please request an OTP for this email first.";

            }

            elseif (time() > $otpData['expires_at']) {

                unset($_SESSION['signup_otp']);

                $errorMessage = "OTP has expired. Please request a new one.";

            }

            elseif ($otpData['attempts'] >= 5) {

                unset($_SESSION['signup_otp']);

                $errorMessage = "Too many incorrect attempts. Please request a new OTP.";

            }

            elseif (!password_verify($otp, $otpData['hash'])) {

                $_SESSION['signup_otp']['attempts']++;

                if ($_SESSION['signup_otp']['attempts'] >= 5) {

                    unset($_SESSION['signup_otp']);

                    $errorMessage = "Too many incorrect attempts. Please request a new OTP.";

                } else {

                    $remaining = 5 - $_SESSION['signup_otp']['attempts'];

                    $errorMessage = "Incorrect OTP. You have {$remaining} attempts remaining.";

                }

            }

            else {

                // ========================================
                // HASH PASSWORD
                // ========================================

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Generate Customer ID
                $customerId = 'C' . strtoupper(bin2hex(random_bytes(6)));

                // ========================================
                // INSERT CUSTOMER INTO DATABASE
                // ========================================

                $insertStmt = $conn->prepare(
                    "INSERT INTO registered_member
                    (
                        CUSTOMER_ID,
                        CUSTOMER_NAME,
                        CUSTOMER_PHONE,
                        CUSTOMER_ADDRESS,
                        CUSTOMER_EMAIL,
                        CUSTOMER_PASSWORD
                    )
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                $insertStmt->bind_param(
                    "ssssss",
                    $customerId,
                    $fullName,
                    $phone,
                    $address,
                    $email,
                    $hashedPassword
                );

                if ($insertStmt->execute()) {

                    $successMessage = "Your account has been created successfully! You can now log in.";

                    // Remove OTP after successful registration
                    unset(
                        $_SESSION['signup_otp'],
                        $_SESSION['signup_otp_last_sent_at']
                    );

                    // Generate new CSRF token
                    $_SESSION['signup_csrf'] = bin2hex(random_bytes(32));

                    // Clear form values
                    $formData = [
                        'full_name' => '',
                        'phone' => '',
                        'email' => '',
                        'address' => ''
                    ];

                } else {

                    $errorMessage = "Unable to create your account. Please try again.";

                }

                $insertStmt->close();

            }
        }
    }
}


// Check whether OTP is still valid for the displayed email
$otpData = $_SESSION['signup_otp'] ?? null;

$otpAvailable = (
    is_array($otpData) &&
    $formData['email'] !== '' &&
    strcasecmp($otpData['email'], $formData['email']) === 0 &&
    time() <= $otpData['expires_at'] &&
    $otpData['attempts'] < 5
);

?>

<div class="signup-page">

    <form action="index.php?page=signup"
          method="POST"
          class="signup-form"
          id="signupForm">

        <div class="card signup-card">

            <div class="text-center mb-4">

                <h1 class="signup-title">Create Account</h1>

                <p class="text-muted">
                    Register to enjoy our housekeeping services.
                </p>

            </div>


            <?php if ($errorMessage !== ''): ?>

                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($errorMessage); ?>
                </div>

            <?php endif; ?>


            <?php if ($successMessage !== ''): ?>

                <div class="alert alert-success">

                    <?php echo htmlspecialchars($successMessage); ?>

                    <div class="mt-2">
                        <a href="index.php?page=login">
                            Log in here
                        </a>
                    </div>

                </div>

            <?php endif; ?>


            <input type="hidden"
                   name="csrf_token"
                   id="signupCsrf"
                   value="<?php echo htmlspecialchars($_SESSION['signup_csrf']); ?>">


            <!-- FULL NAME -->

            <div class="mb-3">

                <label for="full_name" class="form-label">
                    Full Name *
                </label>

                <input type="text"
                       class="form-control"
                       id="full_name"
                       name="full_name"
                       placeholder="Enter your full name"
                       maxlength="100"
                       value="<?php echo htmlspecialchars($formData['full_name']); ?>"
                       required>

            </div>


            <!-- PHONE NUMBER -->

            <div class="mb-3">

                <label for="phone" class="form-label">
                    Phone Number *
                </label>

                <input type="tel"
                       class="form-control"
                       id="phone"
                       name="phone"
                       placeholder="e.g. 012-3456789"
                       maxlength="15"
                       value="<?php echo htmlspecialchars($formData['phone']); ?>"
                       required>

            </div>


            <!-- EMAIL + OTP BUTTON -->

            <div class="mb-3">

                <label for="email" class="form-label">
                    Email Address *
                </label>

                <div class="signup-email-row">

                    <input type="email"
                           class="form-control"
                           id="email"
                           name="email"
                           placeholder="Enter your email"
                           maxlength="50"
                           value="<?php echo htmlspecialchars($formData['email']); ?>"
                           required>

                    <button type="button"
                            id="sendOtpBtn"
                            class="btn btn-primary signup-otp-btn">

                        <span aria-hidden="true">✉</span>
                        OTP

                    </button>

                </div>

                <small id="otpMessage"
                       class="form-text"
                       role="status">

                </small>

            </div>


           <!-- VERIFICATION CODE -->

                <div class="mb-3">

                    <label for="otp" class="form-label">
                        Verification Code *
                    </label>

                    <div class="signup-email-row">

                        <input type="text"
                            class="form-control"
                            id="otp"
                            name="otp"
                            placeholder="Please send OTP first"
                            maxlength="6"
                            pattern="[0-9]{6}"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            <?php echo $otpAvailable ? '' : 'disabled'; ?>
                            required>

                        <button type="button"
                                id="verifyOtpBtn"
                                class="btn btn-primary"
                                disabled>
                            Verify OTP
                        </button>

                    </div>

                    <small id="otpVerifyMessage" class="form-text"></small>

                </div>

            <!-- ADDRESS -->

            <div class="mb-3">

                <label for="address" class="form-label">
                    Address *
                </label>

                <input type="text"
                       class="form-control"
                       id="address"
                       name="address"
                       placeholder="Enter your home address"
                       maxlength="100"
                       value="<?php echo htmlspecialchars($formData['address']); ?>"
                       required>

            </div>


            <!-- PASSWORD -->

            <div class="mb-3">

                <label for="password" class="form-label">
                    Password *
                </label>

                <input type="password"
                       class="form-control"
                       id="password"
                       name="password"
                       placeholder="Create a password"
                       minlength="8"
                       autocomplete="new-password"
                       required>

                <small class="text-muted">
                    Minimum 8 characters.
                </small>

            </div>


            <!-- CONFIRM PASSWORD -->

            <div class="mb-3">

                <label for="confirm_password" class="form-label">
                    Confirm Password *
                </label>

                <input type="password"
                       class="form-control"
                       id="confirm_password"
                       name="confirm_password"
                       placeholder="Re-enter your password"
                       minlength="8"
                       autocomplete="new-password"
                       required>

            </div>


            <!-- CREATE ACCOUNT BUTTON -->

            <button type="submit"
                    class="btn btn-primary w-100 signup-submit-btn">

                Create Account

            </button>


            <!-- LOGIN LINK -->

            <p class="text-center mt-4 mb-0">

                Already have an account?

                <a href="index.php?page=login">
                    Log In
                </a>

            </p>

        </div>

    </form>

</div>


<script>


// OTP VERIFICATION FRONTEND


const emailInput = document.getElementById("email");

const sendOtpBtn = document.getElementById("sendOtpBtn");

const otpInput = document.getElementById("otp");

const otpMessage = document.getElementById("otpMessage");

const signupForm = document.getElementById("signupForm");

const passwordInput = document.getElementById("password");

const confirmPasswordInput = document.getElementById("confirm_password");

const csrfToken = document.getElementById("signupCsrf").value;

let otpSentTo = <?php
    echo json_encode(
        $otpAvailable ? strtolower($formData['email']) : ''
    );
?>;


// SEND OTP
sendOtpBtn.addEventListener("click", async function () {

    const email = emailInput.value.trim().toLowerCase();

    if (!emailInput.checkValidity()) {

        emailInput.reportValidity();

        return;

    }

    try {

        sendOtpBtn.disabled = true;

        sendOtpBtn.textContent = "Sending...";

        otpMessage.textContent = "";

        const formData = new FormData();

        formData.append("email", email);

        formData.append("csrf_token", csrfToken);


        const response = await fetch(
            "shared/send_otp.php",
            {
                method: "POST",
                body: formData
            }
        );


        const result = await response.json();


        if (!response.ok || !result.success) {

            throw new Error(
                result.message || "Unable to send OTP."
            );

        }


        // OTP successfully sent

        otpInput.disabled = false;

        otpInput.value = "";

        otpInput.placeholder = "Enter your 6-digit OTP";

        otpSentTo = email;

        otpInput.focus();

        otpMessage.textContent = "OTP sent successfully. Please check your email.";

        otpMessage.className = "text-success small";


        sendOtpBtn.textContent = "Resend OTP";


    } catch (error) {

        otpMessage.textContent = error.message;

        otpMessage.className = "text-danger small";

        sendOtpBtn.textContent = "✉ OTP";

    } finally {

        sendOtpBtn.disabled = false;

    }

});


// Disable OTP input if user changes email

emailInput.addEventListener("input", function () {

    const currentEmail = emailInput.value.trim().toLowerCase();

    if (otpSentTo !== "" && currentEmail !== otpSentTo) {

        otpInput.disabled = true;

        otpInput.value = "";

        otpInput.placeholder = "Please send OTP again";

        otpSentTo = "";

        otpMessage.textContent = "Email changed. Please request a new OTP.";

        otpMessage.className = "text-warning small";

    }

});


// Confirm password validation

signupForm.addEventListener("submit", function (event) {

    if (otpSentTo === "" ||
        emailInput.value.trim().toLowerCase() !== otpSentTo) {

        event.preventDefault();

        otpMessage.textContent = "Please send OTP and verify the correct email.";

        otpMessage.className = "text-danger small";

        return;

    }


    if (passwordInput.value !== confirmPasswordInput.value) {

        event.preventDefault();

        confirmPasswordInput.setCustomValidity("Passwords do not match.");

        confirmPasswordInput.reportValidity();

    } else {

        confirmPasswordInput.setCustomValidity("");

    }

});


confirmPasswordInput.addEventListener("input", function () {

    confirmPasswordInput.setCustomValidity("");

});

</script>
