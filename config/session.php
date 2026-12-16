<?php

/**
 * SESSION CONFIGURATION
 * School Event Management System
 *
 * Configures secure PHP sessions.
 */

// ==========================================
// 0. CHECK FOR EARLY OUTPUT (TEMPORARY)
// ==========================================

if (headers_sent($file, $line)) {
    die("Output started in $file on line $line");
}

// ==========================================
// 1. SESSION SECURITY SETTINGS
// ==========================================

// Prevent session ID adoption.
ini_set('session.use_strict_mode', '1');

// Only allow cookies for session IDs.
ini_set('session.use_only_cookies', '1');

// Prevent JavaScript from accessing session cookies.
ini_set('session.cookie_httponly', '1');

// Prevent PHP from exposing session IDs in URLs.
ini_set('session.use_trans_sid', '0');

// Detect whether the application is using HTTPS.
$isSecure = (
    isset($_SERVER['HTTPS']) &&
    $_SERVER['HTTPS'] !== 'off'
);

// ==========================================
// 2. SESSION COOKIE SETTINGS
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
// 3. START SESSION
// ==========================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
