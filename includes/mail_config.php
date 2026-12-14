<?php

return [
    // true  = do not send; write emails to logs/mail.log (for development only, the log shows the codes)
    // false = send through SMTP
    'dev_log'    => true,

    // 'smtp' = PHPMailer (recommended, same settings on every teammate's PC)
    // 'mail' = PHP mail() with XAMPP's sendmail (only host/port/username/password below are then ignored)
    'transport'  => 'smtp',

    'host'       => 'smtp.gmail.com',
    'port'       => 587,                                   // STARTTLS
    'username'   => 'zhiyunloh@gmail.com',
    'password'   => 'yjnz vcts nlzn lofy',      // Google "App password", not your normal password
    'from_email' => 'zhiyunloh@gmail.com',              // Gmail requires this to match the username
    'from_name'  => 'Madam Housekeeping Company',
];