<?php
// Change Password Page - loaded by index.php?page=change_password (member/change_password.php)
//
// Step 1: the member asks for a 6-digit code, which is emailed to them.
// Step 2: the member enters the code + new password + confirmation.
// index.php already provides the session, header, footer, Bootstrap and CSS.

// Direct-access guard: this file must only run when included by index.php
if (!defined('APP_ENTRY')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

// Fixed include paths only (no user input in any path)
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/password_otp.php';
require_once __DIR__ . '/../includes/mailer.php';

// ---------------------------------------------------------------
// Page helpers
// ---------------------------------------------------------------

/** j***9@gmail.com style mask, so the full address is not shown on screen. */
function cp_mask_email(string $email): string {
    $parts  = explode('@', $email, 2);
    $local  = $parts[0];
    $domain = $parts[1] ?? '';
    $length = mb_strlen($local);
    $masked = ($length <= 2)
        ? mb_substr($local, 0, 1) . '***'
        : mb_substr($local, 0, 1) . '***' . mb_substr($local, -1);
    return $masked . '@' . $domain;
}

/** Password rules: 6-8 characters, one uppercase letter, one number, one special character, no spaces. */
function cp_password_errors(string $password): array {
    $errors = [];
    $length = mb_strlen($password, 'UTF-8');
    if ($length < 6 || $length > 8) {
        $errors[] = 'Password must be 6 to 8 characters long.';
    }
    if (preg_match('/\s/', $password)) {
        $errors[] = 'Password must not contain spaces.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number.';
    }
    if (!preg_match('/[^A-Za-z0-9\s]/', $password)) {
        $errors[] = 'Password must contain at least one special character.';
    }
    return $errors;
}

/** Store a one-time message for the next page load (post/redirect/get). */
function cp_flash(string $type, string $text): void {
    $_SESSION['cp_notice'] = ['type' => $type, 'text' => $text];
}

// ---------------------------------------------------------------
// Logged-in member (index.php already blocks guests and non-members)
// ---------------------------------------------------------------
$customerId = isset($_SESSION['user_id']) ? (string)$_SESSION['user_id'] : null;
if ($customerId === null) {
    echo '<p class="text-center mt-5">Please log in to change your password.</p>';
    return;
}

$stmt = $conn->prepare(
    "SELECT CUSTOMER_NAME, CUSTOMER_EMAIL, CUSTOMER_PASSWORD
       FROM registered_member
      WHERE CUSTOMER_ID = ?
      LIMIT 1"
);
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

$name        = $member['CUSTOMER_NAME'];
$email       = $member['CUSTOMER_EMAIL'];
$currentHash = $member['CUSTOMER_PASSWORD'];
$maskedEmail = cp_mask_email($email);

$errors = [];

// Message left by the previous request (shown once)
$notice = $_SESSION['cp_notice'] ?? null;
unset($_SESSION['cp_notice']);

// ---------------------------------------------------------------
// Handle form submissions
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $action = (string)($_POST['action'] ?? '');

        // ---- Step 1: email a new code --------------------------
        if ($action === 'send_code') {
            try {
                $result = password_otp_issue(
                    $conn,
                    $customerId,
                    fn(string $code): bool => mail_password_otp($email, $name, $code, PASSWORD_OTP_VALID_MINUTES)
                );
            } catch (Throwable $ex) {
                error_log('change_password send_code: ' . $ex->getMessage());
                $result = ['status' => 'error', 'wait' => 0];
            }

            switch ($result['status']) {
                case 'sent':
                    cp_flash('success', 'The code has been sent. Please check your email, including the spam folder.');
                    break;
                case 'too_soon':
                    cp_flash('error', 'Please wait ' . (int)$result['wait'] . ' seconds before requesting a new code.');
                    break;
                case 'limit':
                    cp_flash('error', 'Too many codes requested. Please try again later.');
                    break;
                default:
                    cp_flash('error', 'We could not send the code right now. Please try again later.');
            }
            redirect_to_page('change_password');
            return;
        }

        // ---- Step 2: verify the code and change the password ---
        if ($action === 'change_password') {
            $otp     = trim((string)($_POST['otp'] ?? ''));
            $new     = (string)($_POST['new_password'] ?? '');      // passwords are never trimmed or escaped
            $confirm = (string)($_POST['confirm_password'] ?? '');

            if (!preg_match('/^\d{6}$/', $otp)) {
                $errors[] = 'Please enter the 6-digit code from your email.';
            }
            foreach (cp_password_errors($new) as $msg) {
                $errors[] = $msg;
            }
            if ($new !== $confirm) {
                $errors[] = 'The two passwords do not match.';
            }
            if (!$errors && password_verify($new, $currentHash)) {
                $errors[] = 'Your new password must be different from your current password.';
            }

            // Only spend a code attempt once everything else is valid
            if (!$errors) {
                try {
                    $status = password_otp_verify($conn, $customerId, $otp);
                } catch (Throwable $ex) {
                    error_log('change_password verify: ' . $ex->getMessage());
                    $status = 'error';
                }

                if ($status === 'ok') {
                    try {
                        $upd = $conn->prepare("UPDATE registered_member SET CUSTOMER_PASSWORD = ? WHERE CUSTOMER_ID = ?");
                        if (!$upd) {
                            throw new RuntimeException($conn->error);
                        }
                        $newHash = password_hash($new, PASSWORD_DEFAULT);
                        $upd->bind_param('ss', $newHash, $customerId);
                        if (!$upd->execute()) {
                            throw new RuntimeException($upd->error);
                        }
                        $upd->close();

                        // Fresh session ID and CSRF token after a security-sensitive change
                        session_regenerate_id(true);
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                        // Best effort: tell the member by email (failure must not undo the change)
                        mail_password_changed($email, $name);

                        $_SESSION['flash_success'] = 'Your password has been changed successfully.';
                        redirect_to_page('profile');
                        return;
                    } catch (Throwable $ex) {
                        error_log('change_password update: ' . $ex->getMessage());
                        $errors[] = 'Your password could not be saved. Please request a new code and try again.';
                    }
                } elseif ($status === 'invalid') {
                    $errors[] = 'The code is incorrect.';
                } elseif ($status === 'expired') {
                    $errors[] = 'This code has expired. Please request a new one.';
                } elseif ($status === 'locked') {
                    $errors[] = 'Too many incorrect attempts. Please request a new code.';
                } elseif ($status === 'none') {
                    $errors[] = 'There is no active code. Please request a new one.';
                } else {
                    $errors[] = 'Something went wrong. Please try again.';
                }
            }
        }
    }
}

// Is a usable code waiting? (decides which step to show)
try {
    $pending = password_otp_pending($conn, $customerId);
} catch (Throwable $ex) {
    error_log('change_password pending: ' . $ex->getMessage());
    $pending = null;
}
?>
<div class="profile-page">
    <div class="narrow-form">
        <h1>Change Password</h1>

        <?php if ($notice): ?>
            <div class="<?= ($notice['type'] ?? '') === 'error' ? 'form-errors' : 'profile-message' ?>" role="status">
                <?= e($notice['text'] ?? '') ?>
            </div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="form-errors" role="alert">
                <ul>
                    <?php foreach ($errors as $msg): ?>
                        <li><?= e($msg) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($pending === null): ?>

            <!-- Step 1: ask for a code -->
            <p>For your security, we will email a 6-digit code to
                <strong><?= e($maskedEmail) ?></strong>.
                The code is valid for <?= (int)PASSWORD_OTP_VALID_MINUTES ?> minutes.</p>

            <form method="post" action="index.php?page=change_password">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="send_code">
                <div class="form-actions">
                    <button type="submit" class="profile-btn profile-btn-primary">Send Code</button>
                    <a href="index.php?page=profile" class="profile-btn profile-btn-outline">Cancel</a>
                </div>
            </form>

        <?php else: ?>

            <!-- Step 2: code + new password -->
            <p>Enter the 6-digit code we sent to <strong><?= e($maskedEmail) ?></strong>.
                It expires in about <?= max(1, (int)ceil($pending['expires_in'] / 60)) ?> minute(s).</p>

            <form method="post" action="index.php?page=change_password" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="change_password">

                <div class="field">
                    <label for="otp">Verification Code <span class="req">*</span></label>
                    <div class="code-row">
                        <input type="text" id="otp" name="otp" class="otp-input" required
                               inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                               autocomplete="one-time-code">
                        <!-- Belongs to the separate "resendForm" below (forms cannot be nested) -->
                        <button type="submit" form="resendForm" id="resendBtn"
                                class="profile-btn profile-btn-outline"
                                data-wait="<?= (int)$pending['resend_in'] ?>">Send a new code</button>
                    </div>
                </div>

                <div class="field">
                    <label for="new_password">New Password <span class="req">*</span></label>
                    <input type="password" id="new_password" name="new_password" required
                           minlength="6" maxlength="8"
                           pattern="(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s])\S{6,8}"
                           title="6 to 8 characters, with at least one uppercase letter, one number and one special character. No spaces."
                           autocomplete="new-password">
                    <div class="field-hint">6&ndash;8 characters, with at least one uppercase letter, one number and one special character. No spaces.</div>
                </div>

                <div class="field">
                    <label for="confirm_password">Retype New Password <span class="req">*</span></label>
                    <input type="password" id="confirm_password" name="confirm_password" required
                           minlength="6" maxlength="8" autocomplete="new-password">
                </div>

                <label class="show-pass">
                    <input type="checkbox" id="showPass"> Show passwords
                </label>

                <div class="form-actions">
                    <button type="submit" class="profile-btn profile-btn-primary">Change Password</button>
                    <a href="index.php?page=profile" class="profile-btn profile-btn-outline">Cancel</a>
                </div>
            </form>

            <!-- Request a new code -->
            <form id="resendForm" method="post" action="index.php?page=change_password">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="send_code">
            </form>

        <?php endif; ?>
    </div>
</div>

<script>
    (function () {
        // Count down the resend delay (the server enforces it as well)
        var btn = document.getElementById('resendBtn');
        if (btn) {
            var seconds = parseInt(btn.getAttribute('data-wait'), 10) || 0;
            var label = btn.textContent;
            if (seconds > 0) {
                btn.disabled = true;
                btn.textContent = label + ' (' + seconds + 's)';
                var timer = setInterval(function () {
                    seconds--;
                    if (seconds <= 0) {
                        clearInterval(timer);
                        btn.disabled = false;
                        btn.textContent = label;
                    } else {
                        btn.textContent = label + ' (' + seconds + 's)';
                    }
                }, 1000);
            }
        }

        // Show / hide both password boxes
        var toggle = document.getElementById('showPass');
        if (toggle) {
            toggle.addEventListener('change', function () {
                var type = toggle.checked ? 'text' : 'password';
                document.getElementById('new_password').type = type;
                document.getElementById('confirm_password').type = type;
            });
        }
    })();
</script>