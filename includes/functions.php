
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';


/**
 * Escape output safely.
 */
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/**
 * Generate website URLs.
 */
function url(string $path = ''): string
{
    $baseUrl = '/Pajim/';

    return $baseUrl . ltrim($path, '/');
}


/**
 * Generate asset URLs.
 */
function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}


/**
 * Get the current page filename.
 */
function currentPage(): string
{
    return basename($_SERVER['PHP_SELF'] ?? '');
}


/**
 * Check whether a navigation link is active.
 */
function isActive(string $page): string
{
    return currentPage() === $page ? 'active' : '';
}


/**
 * Format Kenyan Shillings.
 */
function formatPrice($amount): string
{
    return 'KSh ' . number_format((float) $amount, 0);
}


/**
 * Maintain compatibility with existing money() calls.
 */
function money($amount): string
{
    return formatPrice($amount);
}


/**
 * Generate a URL-friendly property slug.
 */
function createSlug(string $value): string
{
    $value = strtolower(trim($value));

    $value = preg_replace('/[^a-z0-9]+/', '-', $value);

    return trim($value, '-');
}


/**
 * Check whether an administrator is logged in.
 */
function adminLoggedIn(): bool
{
    return isset($_SESSION['admin_id']);
}


/**
 * Protect admin pages.
 */
function requireAdmin(): void
{
    if (!adminLoggedIn()) {
        header('Location: ' . url('admin/login.php'));
        exit;
    }
}


/**
 * Generate a CSRF token.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}


/**
 * Verify a submitted CSRF token.
 */
function verifyCsrfToken(): bool
{
    $submittedToken = $_POST['csrf_token'] ?? '';

    return is_string($submittedToken)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $submittedToken);
}
