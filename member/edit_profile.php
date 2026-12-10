<?php
// Edit Profile UI
//Prevent direct access to this file
if (!defined('APP_ENTRY')) {
    http_response_code(403);
    exit('Direct access not allowed.');
}

// Database connection
require_once __DIR__ . '/../includes/db_connect.php';

// Escape output to prevent XSS 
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
$customerId = isset($_SESSION['user_id']) ? (string)$_SESSION['user_id'] : null;
if ($customerId === null) {
    echo '<p class="text-center mt-5">Please log in to edit your profile.</p>';
    return;
}

// -------------------------
// Load the current member 
// -------------------------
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

$oldPhotoRel = ltrim($member['CUSTOMER_PHOTO'] ?? '', '/');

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

// -------------
// Form values 
// --------------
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

// ---------------------------
// Handle form submission
// ---------------------------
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

    // Gender 
    if (!in_array($form['gender'], ['', 'Male', 'Female'], true)) {
        $errors[] = 'Please select a valid gender.';
    }

    // Date of birth 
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

    // Address 
    if (mb_strlen($form['address']) > 100) {
        $errors[] = 'Address must not exceed 100 characters.';
    }

    // Profile photo 
    $removePhoto = isset($_POST['remove_photo']);
    $newTmp  = null;
    $newExt  = null;
    $newMime = null;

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
                $newTmp  = $f['tmp_name'];
                $newExt  = $allowedPhotos[$mime];
                $newMime = $mime;
            }
        }
    }

// ---------------
// Save Function 
// ---------------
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

            // Keep the values login.php stored in the session up to date
            $_SESSION['name']           = $form['name'];
            $_SESSION['email']          = $form['email'];
            $_SESSION['customer_email'] = $form['email'];

            $_SESSION['flash_success'] = 'Your profile has been updated.';
            $_SESSION['csrf_token']    = bin2hex(random_bytes(32));

            // Back to the profile page (inside the site layout)
            if (!headers_sent()) {
                header('Location: index.php?page=profile');
                exit;
            }
            // Fallback if output has already started 
            echo '<script>window.location.replace("index.php?page=profile");</script>';
            return;

        } catch (Throwable $ex) {
            $conn->rollback();
            if ($savedNewRel !== null) {
                @unlink($projectRoot . '/' . $savedNewRel);   // remove the orphaned new file
            }
            $errors[] = 'Sorry, your profile could not be saved. Please try again.';
            error_log($ex->getMessage());                   // enable while debugging
        }
    }
}

// Profile picture to display (URL is relative to index.php in the project root)
$hasPhoto = $oldPhotoRel !== '' && file_exists($projectRoot . '/' . $oldPhotoRel);
?>
<div class="profile-page">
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

    <form method="post" action="index.php?page=edit_profile" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <div class="profile-layout">

            <!-- Left: profile picture and photo controls -->
            <section class="profile-left">
                <img id="avatarImg" class="avatar"
                     src="<?= $hasPhoto ? e($oldPhotoRel) : '' ?>"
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
                    <a href="index.php?page=profile" class="profile-btn profile-btn-outline">Cancel</a>
                </div>
            </section>

        </div>
    </form>
</div>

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
