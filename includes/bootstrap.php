<?php
// Loaded first by every page: settings, session, security headers, database, helpers.
require_once __DIR__ . '/../config/config.php';
date_default_timezone_set(APP_TIMEZONE);

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; script-src 'self'; form-action 'self'; frame-ancestors 'none'");

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/icons.php';

// Used to keep login timing the same whether or not the email exists.
define('DUMMY_HASH', '$2y$10$.ae52eQaPUTIzKuJdn//d.RP4Dg6Xf1mp9/IdYNtRgoelpOWfu.VS');

// Every POST request must carry the CSRF token created by csrf_field().
if (is_post()) {
    verify_csrf();
}
