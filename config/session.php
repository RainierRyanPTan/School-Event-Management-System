
<?php

/**
 * SESSION CONFIGURATION
 * School Event Management System
 *
 * Configures secure PHP sessions.
 */

// ==========================================
// 1. CHECK SESSION STATUS
// ==========================================

if (session_status() === PHP_SESSION_NONE) {

    // Prevent session ID adoption.
    ini_set('session.use_strict_mode', '1');

    // Only allow cookies for session IDs.
    ini_set('session.use_only_cookies', '1');

    // Prevent JavaScript from accessing session cookies.
    ini_set('session.cookie_httponly', '1');

    // Prevent PHP from exposing session IDs in URLs.
    ini_set('session.use_trans_sid', '0');

    // ==========================================
    // 2. DETECT HTTPS
    // ==========================================

    $isSecure = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        ||
        (isset($_SERVER['HTTP_X_FORWARDED_PROTO'])
            && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
    );

    // ==========================================
    // 3. SESSION COOKIE SETTINGS
    // ==========================================

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    // ==========================================
    // 4. START SESSION
    // ==========================================

    if (headers_sent($file, $line)) {
        error_log(
            "Session initialization failed: output already started in "
            . $file . " on line " . $line
        );

        throw new RuntimeException(
            'Session initialization failed. Check application output order.'
        );
    }

    session_start();
}
