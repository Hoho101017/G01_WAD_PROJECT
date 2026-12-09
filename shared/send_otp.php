
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db_connect.php';

header('Content-Type: application/json');


function sendResponse($success, $message, $statusCode = 200) {

    http_response_code($statusCode);

    echo json_encode([
        'success' => $success,
        'message' => $message
    ]);

    exit();
}


// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    sendResponse(false, "Invalid request.", 405);

}


// Check CSRF Token
$csrfToken = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['signup_csrf']) ||
    !hash_equals($_SESSION['signup_csrf'], $csrfToken)
) {

    sendResponse(false, "Invalid request. Please refresh the page.", 403);

}


// Get Email
$email = strtolower(trim($_POST['email'] ?? ''));


// Validate Email
if (
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 50
) {

    sendResponse(false, "Please enter a valid email address.", 400);

}


// Check whether Email already exists
$stmt = $conn->prepare(
    "SELECT CUSTOMER_ID
     FROM registered_member
     WHERE CUSTOMER_EMAIL = ?
     LIMIT 1"
);

$stmt->bind_param("s", $email);

$stmt->execute();

$existingUser = $stmt->get_result()->fetch_assoc();

$stmt->close();


if ($existingUser) {

    sendResponse(false, "This email is already registered. Please log in.", 409);

}


// OTP resend cooldown: 60 seconds

if (
    isset($_SESSION['signup_otp_last_sent_at']) &&
    time() - $_SESSION['signup_otp_last_sent_at'] < 60
) {

    sendResponse(false, "Please wait 60 seconds before requesting another OTP.", 429);

}


// Generate 6-digit OTP

$otp = str_pad(
    (string) random_int(0, 999999),
    6,
    '0',
    STR_PAD_LEFT
);


// Store OTP as a password hash

$otpHash = password_hash($otp, PASSWORD_DEFAULT);


// Email configuration
// IMPORTANT: Replace with your configured sender email.

$fromEmail = 'YOUR_CONFIGURED_GMAIL@gmail.com';

$subject = 'Madam Housekeeping - Email Verification';

$message = "Hello,\n\n";

$message .= "Your email verification code is: " . $otp . "\n\n";

$message .= "This OTP is valid for 5 minutes.\n";

$message .= "Please do not share this code with anyone.\n\n";

$message .= "Thank you,\nMadam Housekeeping Company";

$headers = "From: Madam Housekeeping <{$fromEmail}>\r\n";

$headers .= "Reply-To: {$fromEmail}\r\n";

$headers .= "MIME-Version: 1.0\r\n";

$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";


// Send Email

$mailSent = mail(
    $email,
    $subject,
    $message,
    $headers
);


if (!$mailSent) {

    sendResponse(
        false,
        "Unable to send OTP. Please check your email server configuration.",
        500
    );

}

// Invalidate previous verification when requesting a new OTP
unset($_SESSION['signup_otp_verified']);

// Save OTP information in PHP Session

$_SESSION['signup_otp'] = [

    'email' => $email,

    'hash' => $otpHash,

    'expires_at' => time() + 300,

    'attempts' => 0

];

$_SESSION['signup_otp_last_sent_at'] = time();


sendResponse(
    true,
    "OTP has been sent. Please check your email."
);

?>
