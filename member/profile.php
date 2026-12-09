<?php
// UI-07 - Member Profile Page

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection
require_once __DIR__ . '/../includes/db_connect.php';

// Only logged-in members can see this page
if (empty($_SESSION['customer_email'])) {
    header('Location: /G01_WAD_PROJECT/index.php?page=login');
    exit;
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
    WHERE rm.CUSTOMER_EMAIL = ?
    LIMIT 1";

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

// Escape output to prevent XSS
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Display values
$name    = $member['CUSTOMER_NAME'];      // =========================
$phone   = $member['CUSTOMER_PHONE'];     // filled during registration
$email   = $member['CUSTOMER_EMAIL'];     // =========================
$gender  = $member['CUSTOMER_GENDER']  ?? '';
$address = $member['CUSTOMER_ADDRESS'] ?? '';
$photo   = $member['CUSTOMER_PHOTO']   ?? '';

// Date of birth as 27-April-2004 format, blank if empty or invalid
$dob    = '';
$rawDob = $member['CUSTOMER_DOB'] ?? '';
if ($rawDob && $rawDob !== '0000-00-00' && strtotime($rawDob)) {
    $dob = date('d-F-Y', strtotime($rawDob));
}

// Profile picture: FILE_PATH is relative to the project root
// (e.g. uploads/profile/abc.jpg). Use default icon if missing.
$projectRoot = dirname(__DIR__);
$hasPhoto    = $photo !== '' && file_exists($projectRoot . '/' . $photo);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your Profile</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .profile-page {
            box-sizing: border-box;
            width: 100%;
            max-width: 1100px;
            margin: 0 auto;
            padding: 24px 20px 40px;
            font-family: system-ui, "Segoe UI", Arial, sans-serif;
        }
        .profile-page *, .profile-page *::before, .profile-page *::after {
            box-sizing: border-box;
        }
        .profile-page h1 { margin: 0 0 28px; }

        /* Left: Right, 3:7 */
        .profile-layout {
            display: grid;
            grid-template-columns: minmax(0, 3fr) minmax(0, 7fr);
            gap: 48px;
            align-items: start;
        }
        @media (max-width: 900px) {
            .profile-layout { grid-template-columns: 1fr; gap: 28px; }
        }

        /* Only Profile Picture and Action Buttons */
        .profile-left {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
        }
        .avatar {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #000;
            background: var(--light-blue, #E0F2FE);
            margin-bottom: 10px;
        }

        .profile-btn {
            display: block;
            width: 100%;
            max-width: 280px;
            padding: 11px 16px;
            text-align: center;
            font-size: 16px;
            font-weight: 500;
            text-decoration: none;
            border: 2px solid var(--primary-color, #0284C7);
            border-radius: 8px;
            cursor: pointer;
        }
        .profile-btn-primary {
            background-color: var(--primary-color, #0284C7);
            color: #fff;
        }
        .profile-btn-primary:hover {
            background-color: var(--dark-blue, #075985);
            border-color: var(--dark-blue, #075985);
        }
        .profile-btn-outline {
            background-color: transparent;
            color: var(--primary-color, #0284C7);
        }
        .profile-btn-outline:hover {
            background-color: var(--light-blue, #E0F2FE);
            color: var(--dark-blue, #075985);
        }

        /* Right: only the boxes are filled */
        .field { margin-bottom: 18px; }
        .field:last-child { margin-bottom: 0; }
        .field label {
            display: block;
            margin-bottom: 6px;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--dark-blue, #075985);
        }
        .field .value {
            min-height: 44px;
            padding: 11px 14px;
            background-color: var(--light-blue, #E0F2FE);
            border: 1px solid #BAE6FD;
            border-radius: 8px;
            color: var(--text-color, #334155);
            word-break: break-word;
        }
        .field .value.address { min-height: 90px; white-space: pre-line; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <main class="profile-page">
        <h1>Your Profile</h1>

        <div class="profile-layout">

            <!-- Left: profile picture and the two action buttons -->
            <section class="profile-left">
                <?php if ($hasPhoto): ?>
                    <img class="avatar" src="../<?= e($photo) ?>" alt="Profile picture of <?= e($name) ?>">
                <?php else: ?>
                    <!-- Default avatar (no image file needed) -->
                    <svg class="avatar" viewBox="0 0 100 100" role="img" aria-label="Default profile picture">
                        <circle cx="50" cy="50" r="50" fill="#E0F2FE"/>
                        <circle cx="50" cy="38" r="17" fill="#000000"/>
                        <path d="M18 88c4-20 18-28 32-28s28 8 32 28a50 50 0 0 1-64 0z" fill="#000000"/>
                    </svg>
                <?php endif; ?>

                <a class="profile-btn profile-btn-primary" href="edit_profile.php">Edit Profile</a>
                <a class="profile-btn profile-btn-outline" href="change_password.php">Change Password</a>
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
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>