<?php
// includes/mailer.php
// Sends the site's emails through SMTP using PHPMailer.
//
// Interface:
//   mail_password_otp($toEmail, $toName, $code, $validMinutes) -> bool
//   mail_password_changed($toEmail, $toName)                   -> bool
//   mail_signup_otp($toEmail, $code, $validMinutes)            -> bool   (sign-up email verification)
//   mail_password_reset_otp($toEmail, $code, $validMinutes)    -> bool
//   mail_booking_receipt(...)                                   -> bool
//
// Settings live in includes/mail_config.php (copy mail_config.sample.php).
// With 'dev_log' => true no email is sent; the message is written to logs/mail.log instead.
// Emails are sent through PHPMailer over SMTP.

const MAIL_COMPANY = 'Madam Housekeeping Company';

/** Load the settings once. */
function mail__config(): array {
    static $config = null;
    if ($config === null) {
        $file   = __DIR__ . '/mail_config.php';          // fixed path, no user input
        $config = is_file($file) ? (array)(require $file) : [];
    }
    return $config;
}

/** Places where PHPMailer is looked for (fixed list, no user input). */
function mail__phpmailer_locations(): array {
    return [
        'autoload' => dirname(__DIR__) . '/vendor/autoload.php',        // Composer
        'src'      => [                                                  // manual copy of PHPMailer's src folder
            __DIR__ . '/PHPMailer/src',
            __DIR__ . '/PHPMailer-master/src',
            dirname(__DIR__) . '/PHPMailer/src',
            dirname(__DIR__) . '/PHPMailer-master/src',
        ],
    ];
}

/** Make PHPMailer available (Composer or a manual copy). Returns false if it cannot be found. */
function mail__load_phpmailer(): bool {
    $where = mail__phpmailer_locations();

    if (is_file($where['autoload'])) {
        require_once $where['autoload'];
        return true;
    }
    foreach ($where['src'] as $dir) {
        if (is_file($dir . '/PHPMailer.php') && is_file($dir . '/SMTP.php') && is_file($dir . '/Exception.php')) {
            require_once $dir . '/Exception.php';
            require_once $dir . '/PHPMailer.php';
            require_once $dir . '/SMTP.php';
            return true;
        }
    }
    return false;
}

/** Send one email. Returns true on success. Never throws. */
function mail__send(string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody): bool {
    $cfg = mail__config();

    // Only a plain valid address is accepted (also blocks header injection)
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $toName  = trim(str_replace(["\r", "\n"], ' ', $toName));
    $subject = str_replace(["\r", "\n"], ' ', $subject);

    // Development mode: write the message to a log file instead of sending it
    if (!empty($cfg['dev_log'])) {
        $dir = dirname(__DIR__) . '/logs';                // fixed path, no user input
        if (!is_dir($dir) && !mkdir($dir, 0750, true)) {
            return false;
        }
        $entry = '[' . date('Y-m-d H:i:s') . "] To: {$toEmail}\nSubject: {$subject}\n{$textBody}\n----\n";
        return file_put_contents($dir . '/mail.log', $entry, FILE_APPEND | LOCK_EX) !== false;
    }

    if (empty($cfg['host']) || empty($cfg['username']) || empty($cfg['password']) || empty($cfg['from_email'])) {
        error_log('Mailer: includes/mail_config.php is missing or incomplete.');
        return false;
    }
    if (!mail__load_phpmailer()) {
        error_log('Mailer: PHPMailer not found. Expected vendor/autoload.php in the project root, or includes/PHPMailer/src/PHPMailer.php.');
        return false;
    }

    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = (string)$cfg['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = (string)$cfg['username'];
        $mail->Password   = (string)$cfg['password'];
        // 'tls' (STARTTLS, port 587) is the default; 'ssl' (SMTPS, port 465) is the fallback
        $mail->SMTPSecure = (($cfg['secure'] ?? 'tls') === 'ssl')
            ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
            : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int)($cfg['port'] ?? 587);
        $mail->Timeout    = 10;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom((string)$cfg['from_email'], (string)($cfg['from_name'] ?? MAIL_COMPANY));
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = $textBody;

        $mail->send();
        return true;
    } catch (\Throwable $ex) {
        error_log('Mailer error: ' . $ex->getMessage());
        return false;
    }
}

/** Email one or more booking receipt lines, including refunds when the amount is negative. */
function mail_booking_receipt(
    string $toEmail,
    string $toName,
    int $paymentId,
    string $paymentMethod,
    array $items,
    float $paymentAmount,
    array $timeSlots,
    ?int $refundBookingId = null,
    ?int $receiptId = null,
    ?string $paymentDateTime = null
): bool {
    $isRefund = $paymentAmount < 0;
    if ($isRefund && ($refundBookingId === null || $refundBookingId < 1)) {
        error_log('Mailer: a refund receipt requires a valid booking ID.');
        return false;
    }

    $name = htmlspecialchars($toName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safePaymentMethod = htmlspecialchars($paymentMethod, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $subject = $isRefund
        ? MAIL_COMPANY . ' - [REFUND] Receipt'
        : MAIL_COMPANY . ' - Booking Confirmation';

    if ($isRefund) {
        $html = '<p>Hi ' . $name . ',</p>'
              . '<p>Your booking has been refunded. This email is your refund receipt.</p>'
              . '<p><strong>[REFUND]</strong><br>'
              . '<strong>Refund for booking_id:</strong> ' . $refundBookingId . '<br>';
        $text = "Hi {$toName},\n\nYour booking has been refunded. This email is your refund receipt.\n\n"
              . "[REFUND]\nRefund for booking_id: {$refundBookingId}\n";
        if ($receiptId !== null) {
            $html .= '<strong>Receipt No.:</strong> ' . $receiptId . '<br>';
            $text .= "Receipt No.: {$receiptId}\n";
        }
        $html .= '<strong>Payment ID:</strong> ' . $paymentId . '<br>'
               . '<strong>Refunded on:</strong> '
               . htmlspecialchars(
                   $paymentDateTime !== null
                       ? date('j F Y, h:i A', strtotime($paymentDateTime))
                       : date('j F Y, h:i A'),
                   ENT_QUOTES | ENT_SUBSTITUTE,
                   'UTF-8'
               )
               . '<br><strong>Payment method:</strong> ' . $safePaymentMethod . '</p>';
        $text .= "Payment ID: {$paymentId}\nRefunded on: "
               . ($paymentDateTime !== null
                   ? date('j F Y, h:i A', strtotime($paymentDateTime))
                   : date('j F Y, h:i A'))
               . "\nPayment method: {$paymentMethod}\n";
    } else {
        $html = '<p>Hi ' . $name . ',</p>'
              . '<p>Thank you for your booking. Your payment has been received.</p>'
              . '<p><strong>Payment ID:</strong> ' . $paymentId . '<br>'
              . '<strong>Payment method:</strong> ' . $safePaymentMethod . '</p>';
        $text = "Hi {$toName},\n\nThank you for your booking. Your payment has been received.\n\n"
              . "Payment ID: {$paymentId}\nPayment method: {$paymentMethod}\n";
    }

    foreach ($items as $i => $item) {
        $date = !empty($item['service_date'])
            ? date('j-M-Y | l', strtotime($item['service_date']))
            : '-';
        $serviceTime = (string)($item['service_time'] ?? '');
        $time = $timeSlots[$serviceTime] ?? $serviceTime;
        $serviceName = (string)($item['service_name'] ?? 'Housekeeping Service');
        $address = (string)($item['service_address'] ?? '');
        $additionalNotes = (string)($item['additional_notes'] ?? '');

        $html .= '<hr><p><strong>'
              . ($isRefund ? '[REFUND] ' : '')
              . 'Service ' . ($i + 1) . ': '
              . htmlspecialchars($serviceName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</strong><br>'
              . 'Date: ' . htmlspecialchars($date, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '<br>'
              . 'Time: ' . htmlspecialchars((string)$time, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '<br>'
              . 'Address: ' . htmlspecialchars($address, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '<br>'
              . 'Additional notes: ' . htmlspecialchars($additionalNotes, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $text .= "\n" . ($isRefund ? '[REFUND] ' : '')
               . 'Service ' . ($i + 1) . ": {$serviceName}\n"
               . "Date: {$date}\nTime: {$time}\nAddress: {$address}\n"
               . "Additional notes: {$additionalNotes}";

        if ($isRefund) {
            $html .= '</p>';
            $text .= "\n";
        } else {
            $fee = number_format((float)($item['price'] ?? 0), 2);
            $html .= '<br>Cleaning fee: RM ' . $fee . '</p>';
            $text .= "\nCleaning fee: RM {$fee}\n";
        }
    }

    $amount = number_format(abs($paymentAmount), 2);
    if ($isRefund) {
        $html .= '<hr><p><strong>Refund amount: -RM ' . $amount . '</strong></p>'
               . '<p>' . MAIL_COMPANY . '</p>';
        $text .= "\nRefund amount: -RM {$amount}\n\n" . MAIL_COMPANY;
    } else {
        $html .= '<hr><p><strong>Total payment: RM ' . number_format($paymentAmount, 2) . '</strong></p>'
               . '<p>' . MAIL_COMPANY . '</p>';
        $text .= "\nTotal payment: RM " . number_format($paymentAmount, 2) . "\n\n" . MAIL_COMPANY;
    }

    return mail__send($toEmail, $toName, $subject, $html, $text);
}

/** Email the 6-digit password-change code. */
function mail_password_otp(string $toEmail, string $toName, string $code, int $validMinutes): bool {
    if (!preg_match('/^\d{6}$/', $code)) {
        return false;
    }
    $name = htmlspecialchars($toName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $html = '<p>Hi ' . $name . ',</p>'
          . '<p>Your verification code to change your password is:</p>'
          . '<p style="font-size:28px;font-weight:bold;letter-spacing:6px;">' . $code . '</p>'
          . '<p>This code is valid for ' . $validMinutes . ' minutes. '
          . 'If you did not request a password change, you can ignore this email.</p>'
          . '<p>' . MAIL_COMPANY . '</p>';

    $text = "Hi {$toName},\n\n"
          . "Your verification code to change your password is: {$code}\n\n"
          . "This code is valid for {$validMinutes} minutes. "
          . "If you did not request a password change, you can ignore this email.\n\n"
          . MAIL_COMPANY;

    return mail__send($toEmail, $toName, 'Your password change code', $html, $text);
}

/** Email a notice after the password was changed. */
function mail_password_changed(string $toEmail, string $toName): bool {
    $name = htmlspecialchars($toName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $html = '<p>Hi ' . $name . ',</p>'
          . '<p>Your password was changed successfully.</p>'
          . '<p>If this was not you, please contact us immediately.</p>'
          . '<p>' . MAIL_COMPANY . '</p>';

    $text = "Hi {$toName},\n\nYour password was changed successfully.\n"
          . "If this was not you, please contact us immediately.\n\n" . MAIL_COMPANY;

    return mail__send($toEmail, $toName, 'Your password was changed', $html, $text);
}

/** Email the 6-digit code that verifies a new member's email address at sign-up. */
function mail_signup_otp(string $toEmail, string $code, int $validMinutes): bool {
    if (!preg_match('/^\d{6}$/', $code)) {
        return false;
    }

    $html = '<p>Hello,</p>'
          . '<p>Your email verification code is:</p>'
          . '<p style="font-size:28px;font-weight:bold;letter-spacing:6px;">' . $code . '</p>'
          . '<p>This code is valid for ' . $validMinutes . ' minutes. Please do not share it with anyone.</p>'
          . '<p>' . MAIL_COMPANY . '</p>';

    $text = "Hello,\n\nYour email verification code is: {$code}\n\n"
          . "This code is valid for {$validMinutes} minutes.\n"
          . "Please do not share this code with anyone.\n\n"
          . MAIL_COMPANY;

    return mail__send($toEmail, '', MAIL_COMPANY . ' - Email Verification', $html, $text);
}

/** Email the 6-digit code used to reset a forgotten password. */
function mail_password_reset_otp(string $toEmail, string $code, int $validMinutes): bool {
    if (!preg_match('/^\d{6}$/', $code)) {
        return false;
    }

    $html = '<p>Hello,</p>'
          . '<p>Your password reset code is:</p>'
          . '<p style="font-size:28px;font-weight:bold;letter-spacing:6px;">' . $code . '</p>'
          . '<p>This code is valid for ' . $validMinutes . ' minutes. '
          . 'If you did not request a password reset, you can ignore this email.</p>'
          . '<p>' . MAIL_COMPANY . '</p>';

    $text = "Hello,\n\nYour password reset code is: {$code}\n\n"
          . "This code is valid for {$validMinutes} minutes. "
          . "If you did not request a password reset, you can ignore this email.\n\n"
          . MAIL_COMPANY;

    return mail__send($toEmail, '', MAIL_COMPANY . ' - Password Reset', $html, $text);
}