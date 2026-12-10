<?php
// One-time password (OTP) module for changing a password.
// Used ONLY by member/change_password.php. The sign-up email OTP is a separate flow
//
// Interface (everything a caller needs to know):
//   password_otp_issue($conn, $customerId, $deliver) -> ['status' => 'sent'|'too_soon'|'limit'|'delivery_failed', 'wait' => seconds]
//   password_otp_verify($conn, $customerId, $code)   -> 'ok'|'invalid'|'expired'|'locked'|'none'
//   password_otp_pending($conn, $customerId)         -> ['expires_in' => s, 'resend_in' => s] or null
//
// Hidden inside: code generation, hashing, expiry, attempt limit, resend delay,
// hourly send cap and single use. All SQL uses prepared statements, and all times
// come from the database clock (NOW()) so PHP/MySQL time zones can never disagree.

const PASSWORD_OTP_VALID_MINUTES       = 10;   // a code works for 10 minutes
const PASSWORD_OTP_RESEND_SECONDS      = 60;   // minimum wait between two codes
const PASSWORD_OTP_MAX_ATTEMPTS        = 5;    // wrong guesses before the code is locked
const PASSWORD_OTP_MAX_SENDS_PER_HOUR  = 5;    // codes per member per hour

/** Run a SELECT with bound parameters and return the first row (or null). */
function password_otp__fetch(mysqli $conn, string $sql, string $types, array $params): ?array {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('Prepare failed: ' . $conn->error);
    }
    $stmt->bind_param($types, ...$params);
    if (!$stmt->execute()) {
        $err = $stmt->error;
        $stmt->close();
        throw new RuntimeException('Execute failed: ' . $err);
    }
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/** Run an INSERT/UPDATE/DELETE with bound parameters and return the affected row count. */
function password_otp__exec(mysqli $conn, string $sql, string $types, array $params): int {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('Prepare failed: ' . $conn->error);
    }
    $stmt->bind_param($types, ...$params);
    if (!$stmt->execute()) {
        $err = $stmt->error;
        $stmt->close();
        throw new RuntimeException('Execute failed: ' . $err);
    }
    $affected = $stmt->affected_rows;
    $stmt->close();
    return (int)$affected;
}

/**
 * Create a new 6-digit code for the member and hand it to $deliver (e.g. the mailer).
 * $deliver(string $code): bool must return true when the email was sent.
 * If delivery fails the code is cancelled again.
 */
function password_otp_issue(mysqli $conn, string $customerId, callable $deliver): array {

    // 1. Throttle: resend delay and hourly cap
    $row = password_otp__fetch(
        $conn,
        "SELECT TIMESTAMPDIFF(SECOND, LAST_SENT_AT, NOW())  AS since_last,
                TIMESTAMPDIFF(MINUTE, WINDOW_START, NOW())  AS window_age,
                SEND_COUNT
           FROM password_otp
          WHERE CUSTOMER_ID = ?",
        's',
        [$customerId]
    );
    if ($row) {
        $sinceLast = (int)$row['since_last'];
        if ($sinceLast < PASSWORD_OTP_RESEND_SECONDS) {
            return ['status' => 'too_soon', 'wait' => PASSWORD_OTP_RESEND_SECONDS - $sinceLast];
        }
        $windowAge = (int)$row['window_age'];
        if ($windowAge < 60 && (int)$row['SEND_COUNT'] >= PASSWORD_OTP_MAX_SENDS_PER_HOUR) {
            return ['status' => 'limit', 'wait' => (60 - $windowAge) * 60];
        }
    }

    // 2. Generate and store only a hash of the code (replaces any older code)
    $code = (string)random_int(100000, 999999);
    password_otp__exec(
        $conn,
        "INSERT INTO password_otp
                (CUSTOMER_ID, OTP_HASH, EXPIRES_AT, ATTEMPTS, LAST_SENT_AT, WINDOW_START, SEND_COUNT)
         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE), 0, NOW(), NOW(), 1)
         ON DUPLICATE KEY UPDATE
                OTP_HASH     = VALUES(OTP_HASH),
                EXPIRES_AT   = VALUES(EXPIRES_AT),
                ATTEMPTS     = 0,
                LAST_SENT_AT = NOW(),
                SEND_COUNT   = IF(TIMESTAMPDIFF(MINUTE, WINDOW_START, NOW()) >= 60, 1, SEND_COUNT + 1),
                WINDOW_START = IF(TIMESTAMPDIFF(MINUTE, WINDOW_START, NOW()) >= 60, NOW(), WINDOW_START)",
        'ssi',
        [$customerId, password_hash($code, PASSWORD_DEFAULT), PASSWORD_OTP_VALID_MINUTES]
    );

    // 3. Deliver it; if that fails, cancel the code so it cannot be used
    $delivered = false;
    try {
        $delivered = (bool)$deliver($code);
    } catch (Throwable $ex) {
        error_log('OTP delivery error: ' . $ex->getMessage());
    }
    if (!$delivered) {
        password_otp__exec(
            $conn,
            "UPDATE password_otp
                SET EXPIRES_AT   = DATE_SUB(NOW(), INTERVAL 1 SECOND),
                    LAST_SENT_AT = DATE_SUB(NOW(), INTERVAL 1 HOUR)
              WHERE CUSTOMER_ID = ?",
            's',
            [$customerId]
        );
        return ['status' => 'delivery_failed', 'wait' => 0];
    }

    return ['status' => 'sent', 'wait' => PASSWORD_OTP_RESEND_SECONDS];
}

/**
 * Check a code. A correct code is consumed (single use).
 * Every check spends one attempt BEFORE the code is compared, so parallel
 * requests cannot be used to guess more than PASSWORD_OTP_MAX_ATTEMPTS times.
 */
function password_otp_verify(mysqli $conn, string $customerId, string $code): string {

    $spent = password_otp__exec(
        $conn,
        "UPDATE password_otp
            SET ATTEMPTS = ATTEMPTS + 1
          WHERE CUSTOMER_ID = ? AND ATTEMPTS < ? AND EXPIRES_AT > NOW()",
        'si',
        [$customerId, PASSWORD_OTP_MAX_ATTEMPTS]
    );

    if ($spent === 0) {
        $row = password_otp__fetch(
            $conn,
            "SELECT ATTEMPTS, (EXPIRES_AT <= NOW()) AS expired
               FROM password_otp WHERE CUSTOMER_ID = ?",
            's',
            [$customerId]
        );
        if (!$row) {
            return 'none';
        }
        return ((int)$row['expired'] === 1) ? 'expired' : 'locked';
    }

    $row = password_otp__fetch(
        $conn,
        "SELECT OTP_HASH, ATTEMPTS FROM password_otp WHERE CUSTOMER_ID = ?",
        's',
        [$customerId]
    );
    if (!$row) {
        return 'none';
    }

    if (password_verify($code, $row['OTP_HASH'])) {
        // Deleting the row is the gate: only one request can ever succeed with this code
        $deleted = password_otp__exec($conn, "DELETE FROM password_otp WHERE CUSTOMER_ID = ?", 's', [$customerId]);
        return ($deleted === 1) ? 'ok' : 'none';
    }

    return ((int)$row['ATTEMPTS'] >= PASSWORD_OTP_MAX_ATTEMPTS) ? 'locked' : 'invalid';
}

/** Is there a usable code waiting? Returns seconds left, or null if the member must request one. */
function password_otp_pending(mysqli $conn, string $customerId): ?array {
    $row = password_otp__fetch(
        $conn,
        "SELECT TIMESTAMPDIFF(SECOND, NOW(), EXPIRES_AT)         AS expires_in,
                TIMESTAMPDIFF(SECOND, LAST_SENT_AT, NOW())      AS since_last,
                ATTEMPTS
           FROM password_otp
          WHERE CUSTOMER_ID = ? AND EXPIRES_AT > NOW()",
        's',
        [$customerId]
    );
    if (!$row || (int)$row['ATTEMPTS'] >= PASSWORD_OTP_MAX_ATTEMPTS) {
        return null;
    }
    return [
        'expires_in' => max(0, (int)$row['expires_in']),
        'resend_in'  => max(0, PASSWORD_OTP_RESEND_SECONDS - (int)$row['since_last']),
    ];
}