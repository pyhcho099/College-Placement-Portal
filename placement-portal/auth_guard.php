<?php
/**
 * Placement Portal — Auth Guard
 * File  : auth_guard.php
 * Usage : require_once '../auth_guard.php';   (from admin/, student/, tpo/)
 *         auth_guard('student');              // or 'admin' or 'tpo'
 *
 * Redirects immediately if:
 *   - Not logged in  → login.php
 *   - Wrong role     → 403.php
 */

function auth_guard(string $required_role): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $prefix = _portal_root_prefix();

    if (empty($_SESSION['user_id'])) {
        header('Location: ' . $prefix . 'login.php');
        exit;
    }

    if ($_SESSION['role'] !== $required_role) {
        header('Location: ' . $prefix . '403.php');
        exit;
    }
}

/**
 * Returns the relative path prefix to reach the project root
 * from the currently executing script.
 * e.g. admin/dashboard.php  → "../"
 *      login.php            → ""
 */
function _portal_root_prefix(): string {
    $root   = str_replace('\\', '/', realpath(__DIR__));
    $script = str_replace('\\', '/', realpath(dirname($_SERVER['SCRIPT_FILENAME'])));
    if ($root === $script) return '';
    $depth  = substr_count(
        ltrim(str_replace($root, '', $script), '/'),
        '/'
    ) + 1;
    return str_repeat('../', $depth);
}
