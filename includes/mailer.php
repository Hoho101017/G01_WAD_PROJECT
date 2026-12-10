<?php
// Sends the site's emails through SMTP using PHPMailer.
//
// Interface:
//   mail_password_otp($toEmail, $toName, $code, $validMinutes) -> bool
//   mail_password_changed($toEmail, $toName)                   -> bool
//   mail_signup_otp($toEmail, $code, $validMinutes)            -> bool   (sign-up email verification)
//
// Settings live in includes/mail_config.php (copy mail_config.sample.php).
// With 'dev_log' => true no email is sent; the message is written to logs/mail.log instead.
// 'transport' => 'smtp' (default) uses PHPMailer; 'transport' => 'mail' uses PHP's mail()
// (for machines where XAMPP's sendmail is already configured).

const MAIL_COMPANY = 'Madam Housekeeping Company';

/** Load the settings once. */
function mail__config(): array {
    static $config = null;
    if ($config === null) {
        $file   = __DIR__ . '/mail_config.php';         
        $config = is_file($file) ? (array)(require $file) : [];
    }
    return $config;
}

/** Make PHPMailer available (Composer or a manual copy in includes/PHPMailer/). */
function mail__load_phpmailer(): bool {
    $autoload = dirname(__DIR__) . 'vendor/autoload.php';
    if (is_file($autoload)){
        require_once $autoload;
        return true;
    }
    return false;

    $manual   = __DIR__ . '/../PHPMailer/src/PHPMailer.php';

    if (is_file($autoload)) {
        require_once $autoload;
        return true;
    }
    if (is_file($manual)) {
        require_once __DIR__ . 'PHPMailer/src/Exception.php';
        require_once __DIR__ . 'PHPMailer/src/PHPMailer.php';
        require_once __DIR__ . 'PHPMailer/src/SMTP.php';
        return true;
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

    // PHP mail() transport (uses the server's own sendmail configuration)
    if (($cfg['transport'] ?? 'smtp') === 'mail') {
        $fromEmail = (string)($cfg['from_email'] ?? '');
        if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            error_log('Mailer: from_email is missing or invalid in includes/mail_config.php.');
            return false;
        }
        $fromName = trim(str_replace(["\r", "\n", '"', '<', '>'], ' ', (string)($cfg['from_name'] ?? MAIL_COMPANY)));
        $headers  = "From: {$fromName} <{$fromEmail}>\r\n"
                  . "Reply-To: {$fromEmail}\r\n"
                  . "MIME-Version: 1.0\r\n"
                  . "Content-Type: text/plain; charset=UTF-8\r\n";
        return @mail($toEmail, $subject, $textBody, $headers);
    }

    if (empty($cfg['host']) || empty($cfg['username']) || empty($cfg['password']) || empty($cfg['from_email'])) {
        error_log('Mailer: includes/mail_config.php is missing or incomplete.');
        return false;
    }
    if (!mail__load_phpmailer()) {
        error_log('Mailer: PHPMailer is not installed (run: composer require phpmailer/phpmailer).');
        return false;
    }

    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->SMTPDebug = 2;                               // temp debug
        $mail->Debugoutput = funtion ($str, $level){        
            error_log("SMTP Debug [$level]: $str");
        };
        $mail->isSMTP();
        $mail->Host       = (string)$cfg['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = (string)$cfg['username'];
        $mail->Password   = (string)$cfg['password'];
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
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