
<?php

/**
 * CSRF PROTECTION
 * School Event Management System
 *
 * Generates and validates CSRF tokens
 * to protect application forms.
 */

// ==========================================
// 1. GENERATE CSRF TOKEN
// ==========================================

function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {

        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );

    }

    return $_SESSION['csrf_token'];
}


// ==========================================
// 2. VALIDATE CSRF TOKEN
// ==========================================

function validateCsrfToken(?string $token): bool
{
    if (
        empty($_SESSION['csrf_token']) ||
        $token === null ||
        $token === ''
    ) {
        return false;
    }

    return hash_equals(
        $_SESSION['csrf_token'],
        $token
    );
}


// ==========================================
// 3. GENERATE HIDDEN FORM FIELD
// ==========================================

function csrfTokenField(): string
{
    $token = generateCsrfToken();

    return '<input type="hidden" name="csrf_token" value="' .
        htmlspecialchars(
            $token,
            ENT_QUOTES,
            'UTF-8'
        ) .
        '">';
}


// ==========================================
// 4. VERIFY POST REQUEST
// ==========================================

function verifyCsrfRequest(): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }

    $token = $_POST['csrf_token'] ?? null;

    if (!is_string($token)) {
        return false;
    }

    return validateCsrfToken($token);
}

