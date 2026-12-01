<?php
/**
 * Campus Online Help Desk Management System
 * Local configuration. Edit the database block to match your XAMPP setup.
 *
 * On a default XAMPP installation the user is "root" with an empty password,
 * which is what is set below. Change it before putting this anywhere public.
 */
return [
    // ------------------------------------------------------------- database
    // The defaults are XAMPP's: user "root" with an empty password. Any of
    // them can be overridden by an environment variable without editing this
    // file, which is how a host that does not let you edit files expects to
    // be configured, and how the credentials are kept out of version control.
    'db_host' => getenv('CHD_DB_HOST') ?: '127.0.0.1',
    'db_port' => (int) (getenv('CHD_DB_PORT') ?: 3306),
    'db_name' => getenv('CHD_DB_NAME') ?: 'campus_helpdesk',
    'db_user' => getenv('CHD_DB_USER') ?: 'root',
    'db_pass' => getenv('CHD_DB_PASS') !== false ? (string) getenv('CHD_DB_PASS') : '',

    // ----------------------------------------------------------- application
    'app_name'  => 'Campus Help Desk',
    'org_name'  => 'University of Ibadan',
    // Leave empty to detect automatically. Set it when deploying to a host.
    'app_url'   => '',
    // true on your laptop, false on a live server. Controls whether a PHP
    // error is printed to the screen or written only to the log.
    'debug'     => true,

    // ------------------------------------------------------------------ mail
    // With mail_enabled false, notification messages are written to
    // storage/logs/mail.log instead of being sent. That keeps the system
    // demonstrable on a laptop with no mail server, and the log doubles as
    // evidence that FR-10 fired. Set it true and fill the SMTP block to
    // send for real through PHPMailer (composer require phpmailer/phpmailer).
    'mail_enabled' => false,
    'mail_from'    => 'helpdesk@ui.edu.ng',
    'smtp_host'    => 'smtp.example.com',
    'smtp_port'    => 587,
    'smtp_user'    => '',
    'smtp_pass'    => '',

    // ---------------------------------------------------------------- limits
    'upload_max_bytes' => 2 * 1024 * 1024,          // 2 MB, per FR-05
    'upload_allowed'   => [
        'application/pdf'  => 'pdf',
        'image/jpeg'       => 'jpg',
        'image/png'        => 'png',
        'image/webp'       => 'webp',
    ],
    // ------------------------------------------------------------ staff signup
    // FR-01 keeps staff accounts out of open self registration. Rather than
    // requiring an existing administrator to be signed in before another can
    // be created, which leaves no way in if the last one is lost, the staff
    // registration page is protected by a code the institution holds.
    //
    // Set this to an empty string to switch staff registration off entirely:
    // the route then answers 404 and accounts can only be created from the
    // Staff accounts screen by a signed in administrator.
    'staff_signup_code' => 'UI-HELPDESK-2026',

    'login_max_attempts' => 5,                      // per NFR-05
    'login_lock_seconds' => 900,                    // fifteen minutes
    'page_size'          => 15,
    'poll_seconds'       => 60,                     // dashboard refresh
];
