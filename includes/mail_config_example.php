<!---------EXAMPLE FOR mail_config; ENTER OWN GMAIL CREDENTIALS--------->

<?php

// PHPMailer setup:
// 1. Create the file includes/mail_config.php and paste this example code; the mailer reads that filename.
// 2. Install PHPMailer with Composer so vendor/autoload.php is available.
// 3. For Gmail, use the account address and a Google App Password (not the
//    regular account password); set from_email to the same account address.
// 4. Keep dev_log false to send through SMTP. Set it true only for local
//    development; messages and verification codes will be written to logs/mail.log.
// Keep mail_config.php out of version control and do not commit real credentials.
return [
    // true  = do not send; write emails to logs/mail.log (for development only, the log shows the codes)
    // false = send through SMTP
    'dev_log'    => false,

    'host'       => 'smtp.gmail.com',
    'port'       => 587,                                   // STARTTLS
    'username'   => '',      // Gmail account address
    'password'   => '',      // Google "App password", not your normal password
    'from_email' => '',      // Gmail requires this to match the username
    'from_name'  => 'Madam Housekeeping Company',
];