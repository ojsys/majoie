<?php
/**
 * Admin authentication helpers.
 * Session-based login — no users table needed for MVP.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__DIR__) . '/config.php';

/** Redirect to admin login if not authenticated. */
function requireAdmin(): void
{
    if (empty($_SESSION['admin_logged_in'])) {
        header('Location: ' . APP_URL . '/admin/login.php');
        exit;
    }
}

/** Returns true if the admin is logged in. */
function isAdmin(): bool
{
    return !empty($_SESSION['admin_logged_in']);
}

/** Attempt login. Returns true on success. */
function attemptLogin(string $username, string $password): bool
{
    if ($username === ADMIN_USERNAME && $password === ADMIN_PASSWORD) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user']      = $username;
        return true;
    }
    return false;
}

/** Log out. */
function adminLogout(): void
{
    $_SESSION = [];
    session_destroy();
}
