
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

function respond($success, $message, $status = 200) {
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message
    ]);

    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Invalid request.', 405);
}

// Check CSRF token
$csrfToken = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['signup_csrf']) ||
    !hash_equals($_SESSION['signup_csrf'], $csrfToken)
) {
    respond(false, 'Invalid request. Refresh the page.', 403);
}

$email = strtolower(trim($_POST['email'] ?? ''));
$otp = trim($_POST['otp'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(false, 'Invalid email address.', 400);
}

if (!preg_match('/^[0-9]{6}$/', $otp)) {
    respond(false, 'Please enter a valid 6-digit OTP.', 400);
}

$otpData = $_SESSION['signup_otp'] ?? null;

// Check whether OTP exists and belongs to this email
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
    respond(false, 'Please request an OTP first.', 400);
}

// Check expiry
if (time() > $otpData['expires_at']) {
    unset($_SESSION['signup_otp']);

    respond(false, 'OTP has expired. Request a new OTP.', 400);
}

// Maximum 5 attempts
if ($otpData['attempts'] >= 5) {
    unset($_SESSION['signup_otp']);

    respond(false, 'Too many attempts. Request a new OTP.', 429);
}

// Verify the actual OTP
if (!password_verify($otp, $otpData['hash'])) {

    $_SESSION['signup_otp']['attempts']++;

    $remaining = 5 - $_SESSION['signup_otp']['attempts'];

    if ($remaining <= 0) {
        unset($_SESSION['signup_otp']);

        respond(false, 'Too many incorrect attempts. Request a new OTP.', 429);
    }

    respond(
        false,
        "Incorrect OTP. {$remaining} attempts remaining.",
        400
    );
}

// OTP is correct
respond(true, 'Email verified successfully!');

?>
