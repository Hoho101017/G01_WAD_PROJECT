<?php
// Edit Profile UI

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection
require_once __DIR__ . '/../includes/db_connect.php';

// Escape output to prevent XSS (skipped if header.php already defines e())
if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

// Run one prepared statement; throws on any failure
function run_stmt(mysqli $conn, string $sql, string $types, array $params): void {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException($conn->error);
    }
    $stmt->bind_param($types, ...$params);
    if (!$stmt->execute()) {
        $err = $stmt->error;
        $stmt->close();
        throw new RuntimeException($err);
    }
    $stmt->close();
}

// Only logged-in members can edit their profile
// TEST ONLY (no login page yet): uncomment and use a real email from registered_member
 $_SESSION['customer_email'] = '104511@siswa.unimas.my';
if (empty($_SESSION['customer_email'])) {
    header('Location: login.php');
    exit;
}

// ---------------------------------------------------------------
// Load the current member (same query as profile.php, plus the ID)
// ---------------------------------------------------------------
$sql = "
    SELECT
        rm.CUSTOMER_ID,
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

$customerId   = $member['CUSTOMER_ID'];
$oldPhotoRel  = $member['CUSTOMER_PHOTO'] ?? '';

// ---------------------------------------------------------------
// Settings
// ---------------------------------------------------------------
$projectRoot    = dirname(__DIR__);
$uploadDirRel   = 'uploads/profile';                       // stored in FILE_PATH
$uploadDirAbs   = $projectRoot . '/' . $uploadDirRel;
$maxPhotoBytes  = 2 * 1024 * 1024;                         // 2 MB
$allowedPhotos  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ---------------------------------------------------------------
// Form values (start with what is in the database)
// ---------------------------------------------------------------
$dobDb = $member['CUSTOMER_DOB'] ?? '';
$form = [
    'name'    => $member['CUSTOMER_NAME'],
    'phone'   => $member['CUSTOMER_PHONE'],
    'email'   => $member['CUSTOMER_EMAIL'],
    'gender'  => $member['CUSTOMER_GENDER']  ?? '',
    'dob'     => ($dobDb && $dobDb !== '0000-00-00') ? $dobDb : '',
    'address' => $member['CUSTOMER_ADDRESS'] ?? '',
];
$errors = [];

// ---------------------------------------------------------------
// Handle form submission
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'Invalid form submission. Please try again.';
    }

    foreach (['name', 'phone', 'email', 'gender', 'dob', 'address'] as $key) {
        $form[$key] = trim((string)($_POST[$key] ?? ''));
    }

    // Name
    if ($form['name'] === '') {
        $errors[] = 'Name is required.';
    } elseif (mb_strlen($form['name']) > 100) {
        $errors[] = 'Name must not exceed 100 characters.';
    }

    // Phone
    if ($form['phone'] === '') {
        $errors[] = 'Phone number is required.';
    } elseif (!preg_match('/^[0-9+\-\s]{8,15}$/', $form['phone'])) {
        $errors[] = 'Phone number must be 8-15 characters and contain only digits, spaces, "+" or "-".';
    }

    // Email
    if ($form['email'] === '') {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || strlen($form['email']) > 50) {
        $errors[] = 'Please enter a valid email address (maximum 50 characters).';
    } else {
        // Email must not belong to another member
        $chk = $conn->prepare("SELECT 1 FROM registered_member WHERE CUSTOMER_EMAIL = ? AND CUSTOMER_ID <> ? LIMIT 1");
        if ($chk) {
            $chk->bind_param('ss', $form['email'], $customerId);
            $chk->execute();
            if ($chk->get_result()->num_rows > 0) {
                $errors[] = 'This email address is already used by another member.';
            }
            $chk->close();
        }
    }

    // Gender (optional)
    if (!in_array($form['gender'], ['', 'Male', 'Female'], true)) {
        $errors[] = 'Please select a valid gender.';
    }

    // Date of birth (optional)
    if ($form['dob'] !== '') {
        $d = DateTime::createFromFormat('Y-m-d', $form['dob']);
        if (!$d || $d->format('Y-m-d') !== $form['dob']) {
            $errors[] = 'Please enter a valid date of birth.';
        } elseif ($d > new DateTime('today')) {
            $errors[] = 'Date of birth cannot be in the future.';
        } elseif ($d < new DateTime('1900-01-01')) {
            $errors[] = 'Please enter a valid date of birth.';
        }
    }

    // Address (optional)
    if (mb_strlen($form['address']) > 100) {
        $errors[] = 'Address must not exceed 100 characters.';
    }

    // Profile photo (optional)
    $removePhoto = isset($_POST['remove_photo']);
    $newTmp = null;
    $newExt = null;

    if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $f = $_FILES['photo'];
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > $maxPhotoBytes) {
            $errors[] = 'Profile photo must not be larger than 2 MB.';
        } elseif ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            $errors[] = 'The profile photo could not be uploaded. Please try again.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            if (!isset($allowedPhotos[$mime]) || @getimagesize($f['tmp_name']) === false) {
                $errors[] = 'Profile photo must be a JPG, PNG or WEBP image.';
            } else {
                $newTmp = $f['tmp_name'];
                $newExt = $allowedPhotos[$mime];
                $newMime = $mime;
            }
        }
    }

    // -----------------------------------------------------------
    // Save
    // -----------------------------------------------------------
    if (!$errors) {
        $savedNewRel = null;

        try {
            $conn->begin_transaction();

            run_stmt(
                $conn,
                "UPDATE registered_member
                    SET CUSTOMER_NAME = ?, CUSTOMER_PHONE = ?, CUSTOMER_EMAIL = ?,
                        CUSTOMER_GENDER = ?, CUSTOMER_DOB = ?, CUSTOMER_ADDRESS = ?
                  WHERE CUSTOMER_ID = ?",
                'sssssss',
                [
                    $form['name'],
                    $form['phone'],
                    $form['email'],
                    $form['gender']  === '' ? null : $form['gender'],
                    $form['dob']     === '' ? null : $form['dob'],
                    $form['address'] === '' ? null : $form['address'],
                    $customerId,
                ]
            );

            if ($newTmp !== null) {
                // New photo uploaded: save file, then insert/replace the row
                if (!is_dir($uploadDirAbs) && !mkdir($uploadDirAbs, 0755, true)) {
                    throw new RuntimeException('Cannot create the upload folder.');
                }
                $fileName = bin2hex(random_bytes(12)) . '.' . $newExt;
                if (!move_uploaded_file($newTmp, $uploadDirAbs . '/' . $fileName)) {
                    throw new RuntimeException('Cannot save the uploaded photo.');
                }
                $savedNewRel = $uploadDirRel . '/' . $fileName;

                run_stmt(
                    $conn,
                    "INSERT INTO member_profile_image (CUSTOMER_ID, FILE_PATH, FILE_TYPE)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE
                         FILE_PATH = VALUES(FILE_PATH),
                         FILE_TYPE = VALUES(FILE_TYPE)",
                    'sss',
                    [$customerId, $savedNewRel, $newMime]
                );
            } elseif ($removePhoto && $oldPhotoRel !== '') {
                run_stmt($conn, "DELETE FROM member_profile_image WHERE CUSTOMER_ID = ?", 's', [$customerId]);
            }

            $conn->commit();

            // Delete the old photo file (only inside the upload folder)
            if (($savedNewRel !== null || $removePhoto) && $oldPhotoRel !== '') {
                $oldAbs = realpath($projectRoot . '/' . $oldPhotoRel);
                $base   = realpath($uploadDirAbs);
                if ($oldAbs && $base && strpos($oldAbs, $base . DIRECTORY_SEPARATOR) === 0) {
                    @unlink($oldAbs);
                }
            }

            // Keep the session in sync if the email changed
            $_SESSION['customer_email'] = $form['email'];
            $_SESSION['flash_success']  = 'Your profile has been updated.';
            $_SESSION['csrf_token']     = bin2hex(random_bytes(32));

            header('Location: profile.php');
            exit;

        } catch (Throwable $ex) {
            $conn->rollback();
            if ($savedNewRel !== null) {
                @unlink($projectRoot . '/' . $savedNewRel);   // remove the orphaned new file
            }
            $errors[] = 'Sorry, your profile could not be saved. Please try again.';
            // error_log($ex->getMessage());                   // enable while debugging
        }
    }
}

// Profile picture to display: FILE_PATH is relative to the project root
$hasPhoto = $oldPhotoRel !== '' && file_exists($projectRoot . '/' . $oldPhotoRel);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Profile</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .profile-page {
            box-sizing: border-box;
            width: 100%;
            max-width: 1250px;
            margin: 0 auto;
            padding: 24px 20px 40px;
            font-family: system-ui, "Segoe UI", Arial, sans-serif;
        }
        .profile-page *, .profile-page *::before, .profile-page *::after {
            box-sizing: border-box;
        }
        .profile-page h1 { margin: 0 0 28px; }

        /* Left 4/10, right 6/10 */
        .profile-layout {
            display: grid;
            grid-template-columns: minmax(0, 4fr) minmax(0, 6fr);
            gap: 48px;
            align-items: start;
        }
        @media (max-width: 768px) {
            .profile-layout { grid-template-columns: 1fr; gap: 28px; }
        }

        /* Error box */
        .form-errors {
            margin: 0 0 24px;
            padding: 14px 18px;
            background: #FEE2E2;
            border: 1px solid #FCA5A5;
            border-radius: 8px;
            color: #991B1B;
        }
        .form-errors ul { margin: 0; padding-left: 20px; }

        /* Left: picture + photo controls */
        .profile-left {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 14px;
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
        .avatar[hidden] { display: none; }
        .photo-hint { margin: 0; font-size: 0.85rem; text-align: center; }
        .remove-photo { display: flex; align-items: center; gap: 8px; font-size: 0.95rem; }
        #photo { display: none; }

        /* Buttons (self-contained, same as profile.php) */
        .profile-btn {
            display: block;
            width: 100%;
            max-width: 280px;
            padding: 11px 16px;
            text-align: center;
            font-family: inherit;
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

        /* Right: form fields */
        .field { margin-bottom: 18px; }
        .field label {
            display: block;
            margin-bottom: 6px;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--dark-blue, #075985);
        }
        .req { color: #B91C1C; }
        .field input[type="text"],
        .field input[type="tel"],
        .field input[type="email"],
        .field input[type="date"],
        .field select,
        .field textarea {
            display: block;
            width: 100%;
            min-height: 44px;
            padding: 11px 14px;
            font-family: inherit;
            font-size: 1rem;
            background-color: var(--light-blue, #E0F2FE);
            border: 1px solid #BAE6FD;
            border-radius: 8px;
            color: var(--text-color, #334155);
        }
        .field textarea { min-height: 90px; resize: vertical; }
        .field input:focus,
        .field select:focus,
        .field textarea:focus {
            outline: 2px solid var(--primary-color, #0284C7);
            outline-offset: 1px;
            background-color: #fff;
        }

        .form-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 26px; }
        .form-actions .profile-btn { width: auto; flex: 1 1 160px; max-width: 220px; }
    </style>
</head>
<body>
    <main class="profile-page">
        <h1>Edit Profile</h1>

        <?php if ($errors): ?>
            <div class="form-errors" role="alert">
                <ul>
                    <?php foreach ($errors as $msg): ?>
                        <li><?= e($msg) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="edit_profile.php" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

            <div class="profile-layout">

                <!-- Left: profile picture and photo controls -->
                <section class="profile-left">
                    <img id="avatarImg" class="avatar"
                         src="<?= $hasPhoto ? '../' . e($oldPhotoRel) : '' ?>"
                         alt="Profile picture of <?= e($form['name']) ?>"
                         <?= $hasPhoto ? '' : 'hidden' ?>>

                    <svg id="avatarDefault" class="avatar" viewBox="0 0 100 100" role="img"
                         aria-label="Default profile picture" <?= $hasPhoto ? 'hidden' : '' ?>>
                        <circle cx="50" cy="50" r="50" fill="#E0F2FE"/>
                        <circle cx="50" cy="38" r="17" fill="#000000"/>
                        <path d="M18 88c4-20 18-28 32-28s28 8 32 28a50 50 0 0 1-64 0z" fill="#000000"/>
                    </svg>

                    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
                    <label for="photo" class="profile-btn profile-btn-outline">Choose Photo</label>
                    <p class="photo-hint">JPG, PNG or WEBP, up to 2 MB</p>

                    <?php if ($hasPhoto): ?>
                        <label class="remove-photo">
                            <input type="checkbox" name="remove_photo" value="1"> Remove current photo
                        </label>
                    <?php endif; ?>
                </section>

                <!-- Right: editable details -->
                <section class="profile-right">
                    <div class="field">
                        <label for="name">Name <span class="req">*</span></label>
                        <input type="text" id="name" name="name" maxlength="100" required
                               autocomplete="name" value="<?= e($form['name']) ?>">
                    </div>

                    <div class="field">
                        <label for="phone">Phone Number <span class="req">*</span></label>
                        <input type="tel" id="phone" name="phone" maxlength="15" required
                               autocomplete="tel" value="<?= e($form['phone']) ?>">
                    </div>

                    <div class="field">
                        <label for="email">Email Address <span class="req">*</span></label>
                        <input type="email" id="email" name="email" maxlength="50" required
                               autocomplete="email" value="<?= e($form['email']) ?>">
                    </div>

                    <div class="field">
                        <label for="gender">Gender</label>
                        <select id="gender" name="gender">
                            <option value="">Select gender</option>
                            <option value="Male"   <?= $form['gender'] === 'Male'   ? 'selected' : '' ?>>Male</option>
                            <option value="Female" <?= $form['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="dob">Date of Birth</label>
                        <input type="date" id="dob" name="dob" max="<?= date('Y-m-d') ?>"
                               value="<?= e($form['dob']) ?>">
                    </div>

                    <div class="field">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" maxlength="100"><?= e($form['address']) ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="profile-btn profile-btn-primary">Save Changes</button>
                        <a href="profile.php" class="profile-btn profile-btn-outline">Cancel</a>
                    </div>
                </section>

            </div>
        </form>
    </main>

    <script>
        // Live preview of the chosen photo + 2 MB check before upload
        document.getElementById('photo').addEventListener('change', function () {
            var file = this.files[0];
            if (!file) { return; }
            if (file.size > 2 * 1024 * 1024) {
                alert('Profile photo must not be larger than 2 MB.');
                this.value = '';
                return;
            }
            var img = document.getElementById('avatarImg');
            img.src = URL.createObjectURL(file);
            img.hidden = false;
            document.getElementById('avatarDefault').hidden = true;
        });
    </script>
</body>
</html>