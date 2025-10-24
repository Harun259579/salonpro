<?php
// config/auth.php

// ✅ Start session with custom name if not already started
if (session_status() === PHP_SESSION_NONE) {
    if (defined('SESSION_NAME')) {
        session_name(SESSION_NAME);
    }
    session_start();
}

/**
 * Check if a user is logged in
 */
function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

/**
 * Check if the logged-in user is an admin
 */
function is_admin(): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Require login for protected pages
 */
function require_login(): void {
    if (!is_logged_in()) {
        $redirectUrl = defined('APP_URL') ? APP_URL . '/login.php' : '/login.php';
        header('Location: ' . $redirectUrl);
        exit;
    }
}

/**
 * Require admin role for admin-only pages
 */
function require_admin(): void {
    if (!is_admin()) {
        $redirectUrl = defined('ADMIN_URL') ? ADMIN_URL . '/index.php?redirect=1' : '/index.php';
        header('Location: ' . $redirectUrl);
        exit;
    }
}

/**
 * Get current logged-in user ID (or null if not logged in)
 */
function current_user_id(): ?int {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current logged-in user name (or null if not logged in)
 */
function current_user_name(): ?string {
    return $_SESSION['name'] ?? null;
}

/**
 * Get current logged-in user role (or null if not logged in)
 */
function current_user_role(): ?string {
    return $_SESSION['role'] ?? null;
}
