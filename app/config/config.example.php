<?php
/* ==========================================================
   CoreCreationTech — configuration TEMPLATE
   Copy to app/config/config.php and fill in. Never commit real
   passwords. app/ is blocked from the browser by app/.htaccess.
   ========================================================== */
return [
    'app' => [
        'env'             => 'production',               // 'production' hides error details
        'url'             => 'https://corecreationtech.com/',
        'timezone'        => 'Asia/Kolkata',
        'install_key'     => '',                          // long random text (48+ chars, e.g. php -r "echo bin2hex(random_bytes(24));"). Creates the first admin AND encrypts the SMTP password saved in the admin — don't change it later (or re-enter the SMTP password)
        'session_minutes' => 120,                         // admin auto sign-out after inactivity
    ],
    'db' => [
        'driver'  => 'mysql',
        'host'    => 'localhost',
        'port'    => 3306,
        'name'    => '',                                  // e.g. u123456789_cct
        'user'    => '',
        'pass'    => '',
    ],
    'mail' => [
        'to'          => 'you@example.com',              // where enquiries are emailed
        'from_email'  => 'no-reply@example.com',         // used with PHP mail(); with SMTP the SMTP user is the sender
        'from_name'   => 'Website',
        'smtp_host'   => '',                              // e.g. smtp.hostinger.com / smtp.gmail.com — empty = PHP mail()
        'smtp_port'   => 465,
        'smtp_secure' => 'ssl',                           // 'ssl' (465) or 'tls' (587)
        'smtp_user'   => '',
        'smtp_pass'   => '',
    ],
    'uploads' => [
        'max_mb' => 4,
    ],
];
