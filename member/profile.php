<?php
// UI-07 - Member Profile Page
// index.php already provides the session, header, footer, Bootstrap and CSS

// Database connection

if (!defined('APP_ENTRY')) {
    http_response_code(403);
    exit('Direct access not allowed.');
}
require_once __DIR__ . '/../includes/db_connect.php';

// Escape output to prevent XSS
if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

// Only logged-in member can view their profile. If not logged in, show a message and exit.
$customerId = isset($_SESSION['user_id']) ? (string)$_SESSION['user_id'] : null;
if ($customerId === null) {
    echo '<p class="text-center mt-5">Please log in to view your profile.</p>';
    return;
}

// Retrieve the registered member details from the database using a prepared statement
$sql = "
    SELECT
        rm.CUSTOMER_NAME,
        rm.CUSTOMER_PHONE,
        rm.CUSTOMER_ADDRESS,
        rm.CUSTOMER_EMAIL,
        rm.CUSTOMER_DOB,
        rm.CUSTOMER_GENDER,
        mpi.FILE_PATH AS CUSTOMER_PHOTO
    FROM registered_member rm
    LEFT JOIN member_profile_image mpi ON rm.CUSTOMER_ID = mpi.CUSTOMER_ID
    WHERE rm.CUSTOMER_ID = ?
    LIMIT 1";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("SQL Prepare Error: " . $conn->error);
}
$stmt->bind_param('s', $customerId);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$member) {
    echo '<p class="text-center mt-5">Your member account could not be found.</p>';
    return;
}

// Display values
$name    = $member['CUSTOMER_NAME'];      // =========================
$phone   = $member['CUSTOMER_PHONE'];     // filled during registration
$email   = $member['CUSTOMER_EMAIL'];     // =========================
$gender  = $member['CUSTOMER_GENDER']  ?? '';
$address = $member['CUSTOMER_ADDRESS'] ?? '';
$photo   = $member['CUSTOMER_PHOTO']   ?? '';

// Date of birth as dd-mm-yyyy format, blank if empty or invalid
$dob    = '';
$rawDob = $member['CUSTOMER_DOB'] ?? '';
if ($rawDob && $rawDob !== '0000-00-00') {
    $timestamp = strtotime($rawDob);

    if ($timestamp !== false) {
        $dob = date('d-m-Y', $timestamp);
    }
}

// Profile picture: FILE_PATH is relative to the project root
// (e.g. uploads/profile/abc.jpg). Use default icon if missing.
$projectRoot = dirname(__DIR__);
$photoPath   = ltrim($photo, '/');
$hasPhoto    = $photoPath !== '' && file_exists($projectRoot . '/' . $photoPath);

// One-time success message from edit_profile.php
$flash = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);
?>
<div class="profile-page">
    <h1>Your Profile</h1>

    <?php if ($flash !== ''): ?>
        <div class="profile-message" role="status"><?= e($flash) ?></div>
    <?php endif; ?>

    <div class="profile-layout">

        <!-- Left: profile picture and the two action buttons -->
        <section class="profile-left">
            <?php if ($hasPhoto): ?>
                <img class="avatar" src="<?= e($photoPath) ?>" alt="Profile picture of <?= e($name) ?>">
            <?php else: ?>
                <!-- Default avatar (no image file needed) -->
                <svg class="avatar" viewBox="0 0 100 100" role="img" aria-label="Default profile picture">
                    <circle cx="50" cy="50" r="50" fill="#E0F2FE"/>
                    <circle cx="50" cy="38" r="17" fill="#000000"/>
                    <path d="M18 88c4-20 18-28 32-28s28 8 32 28a50 50 0 0 1-64 0z" fill="#000000"/>
                </svg>
            <?php endif; ?>

            <a class="profile-btn profile-btn-primary" href="index.php?page=edit_profile">Edit Profile</a>
            <a class="profile-btn profile-btn-outline" href="index.php?page=change_password">Change Password</a>
        </section>

        <!-- Right: member details -->
        <section class="profile-right">
            <div class="field">
                <label>Name</label>
                <div class="value"><?= e($name) ?></div>
            </div>

            <div class="field">
                <label>Phone Number</label>
                <div class="value"><?= e($phone) ?></div>
            </div>

            <div class="field">
                <label>Email Address</label>
                <div class="value"><?= e($email) ?></div>
            </div>

            <div class="field">
                <label>Gender</label>
                <div class="value"><?= e($gender) ?></div>
            </div>

            <div class="field">
                <label>Date of Birth</label>
                <div class="value"><?= e($dob) ?></div>
            </div>

            <div class="field">
                <label>Address</label>
                <div class="value address"><?= e($address) ?></div>
            </div>
        </section>

    </div>
</div>
