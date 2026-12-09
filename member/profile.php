<?php
// UI-07 - Member Profile Page

session_start();

// Database connection
require_once __DIR__ . '/../includes/db_connect.php';

// Allow only logged-in members can see this page
if (empty($_SESSION['customer_email'])) {
    header('Location: login.php');
    exit;
}

// Column names in registered_members 
const COL_NAME    = 'CUSTOMER_NAME';
const COL_PHONE   = 'CUSTOMER_PHONE';
const COL_EMAIL   = 'CUSTOMER_EMAIL';
const COL_GENDER  = 'CUSTOMER_GENDER';
const COL_DOB     = 'CUSTOMER_DOB';
const COL_ADDRESS = 'CUSTOMER_ADDRESS';
const COL_PHOTO   = 'CUSTOMER_PHOTO';

// Retrieve the registered member from database 
$sql  = "
    SELECT 
    rm.CUSTOMER_NAME,
    rm.CUSTOMER_PHONE,
    rm.CUSTOMER_ADDRESS,
    rm.CUSTOMER_EMAIL,
    rm.CUSTOMER_DOB,
    rm.CUSTOMER_GENDER,
    mpi.FILE_PATH AS CUSTOMER_PHOTO
    FROM registered_member rm 
    LEFT JOIN member_profile_image mpi 
    ON rm.CUSTOMER_ID = mpi.CUSTOMER_ID 
    WHERE rm.CUSTOMER_EMAIL = ? LIMIT 1";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("SQL Prepare Error: " . $conn->error);
}
$stmt->bind_param('s', $_SESSION['customer_email']);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$member) {
    // Session points to a member that no longer exists
    session_destroy();
    header('Location: login.php');
    exit;
}
// Helper function for escaping output to prevent XSS
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Show a muted placeholder when empty
function optionalField($value, string $placeholder = 'Not provided'): string {
    $value = trim((string)$value);
    return $value === ''
        ? '<span class="empty">' . e($placeholder) . '</span>'
        : e($value);
}

// Display values
$name    = $member[COL_NAME];     // --------------------------------------------------
$phone   = $member[COL_PHONE];    // Filled during registration (never be empty) 
$email   = $member[COL_EMAIL];    // --------------------------------------------------
$gender  = $member[COL_GENDER]  ?? '';
$address = $member[COL_ADDRESS] ?? '';
$photo   = $member[COL_PHOTO]   ?? '';

// Date of birth show in 27-April-2004 format; blank if empty or invalid
$dob = '';
$rawDob = $member[COL_DOB] ?? '';
if ($rawDob && $rawDob !== '0000-00-00' && strtotime($rawDob)) {
    $dob = date('d-F-Y', strtotime($rawDob));
}

// Profile picture: use uploaded file only if it exists, otherwise default icon
$ProjectRoot = dirname(__DIR__);
$hasPhoto = $photo !== '' && file_exists($ProjectRoot . '/' . $photo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your Profile</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .profile-layout {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 20px;
            align-items: start;
        }
        @media (max-width: 768px) {
            .profile-layout { grid-template-columns: 1fr; }
        }

        /* Reuse .card but grid can resize by itself */
        .profile-layout .card { max-width: none; margin: 0; }

        .profile-card { text-align: center; }
        .avatar {
            width: 150px; height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--secondary-color);
            background: var(--light-blue);
        }
        .profile-name {
            font-size: 1.6rem;
            font-weight: 600;
            color: var(--dark-blue);
            margin: 16px 0 20px;
            word-break: break-word;
        }
        .profile-actions { display: flex; flex-direction: column; gap: 12px; }
        .profile-actions .button { text-align: center; }

        /* Outlined variant for the secondary action */
        .button-outline {
            background-color: var(--white);
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
            padding: 10px 24px;
        }
        .button-outline:hover {
            background-color: var(--light-blue);
        }

        .field { margin-bottom: 18px; }
        .field:last-child { margin-bottom: 0; }
        .field label {
            display: block;
            font-weight: 600;
            color: var(--dark-blue);
            margin-bottom: 6px;
        }
        .field .value {
            min-height: 44px;
            padding: 10px 12px;
            background-color: var(--background-color);
            border: 1px solid #BAE6FD;
            border-radius: 8px;
            color: var(--text-color);
            word-break: break-word;
        }
        .field .value.address { min-height: 80px; white-space: pre-line; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <main class="container">
        <h1>Your Profile</h1>

        <div class="profile-layout">

            <!-- Left: picture, name, buttons -->
            <section class="card profile-card">
                <?php if ($hasPhoto): ?>
                    <img class="avatar" src="../<?= e($photo) ?>" alt="Profile picture of <?= e($name) ?>">
                <?php else: ?>
                    <!-- Default avatar (no image file needed) -->
                    <svg class="avatar" viewBox="0 0 100 100" role="img" aria-label="Default profile picture">
                        <circle cx="50" cy="50" r="50" fill="#E0F2FE"/>
                        <circle cx="50" cy="38" r="17" fill="#0284C7"/>
                        <path d="M18 88c4-20 18-28 32-28s28 8 32 28a50 50 0 0 1-64 0z" fill="#0284C7"/>
                    </svg>
                <?php endif; ?>

                <div class="profile-name"><?= e($name) ?></div>

                <div class="profile-actions">
                    <a class="button" href="edit_profile.php">Edit Profile</a>
                    <a class="button button-outline" href="change_password.php">Change Password</a>
                </div>
            </section>

            <!-- Right: details -->
            <section class="card">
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
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
