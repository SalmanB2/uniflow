<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Logging out changes state, so it only works as a POST with a valid CSRF token (a plain link/image cannot log you out).
if (is_post()) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    redirect('login.php');
}
redirect(is_logged_in() ? 'dashboard.php' : 'login.php');
