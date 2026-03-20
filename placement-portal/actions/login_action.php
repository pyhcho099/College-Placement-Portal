<?php
/**
 * Placement Portal — Login Action Handler
 * File : actions/login_action.php
 *
 * Validates credentials, creates session, routes by role.
 * Only accepts POST. All SQL via prepared statements.
 */

// Must be POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

require_once '../db.php';
require_once '../flash.php';

// ── 1. Read & sanitize inputs ──────────────────────────────
$email    = trim($_POST['email']    ?? '');
$password = $_POST['password'] ?? '';   // NOT trimmed before verify

// Basic presence check
if (empty($email) || empty($password)) {
    header('Location: ../login.php?error=1');
    exit;
}

// ── 2. Lookup user by email (prepared statement) ───────────
$stmt = $conn->prepare(
    'SELECT id, name, password, role FROM users WHERE email = ? LIMIT 1'
);
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // No such user — same message as wrong password (no enumeration)
    $stmt->close();
    header('Location: ../login.php?error=1');
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();

// ── 3. Verify password ─────────────────────────────────────
if (!password_verify($password, $user['password'])) {
    header('Location: ../login.php?error=1');
    exit;
}

// ── 4. Start session & regenerate ID (prevents fixation) ──
session_start();
session_regenerate_id(true);

// ── 5. Set session variables ───────────────────────────────
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['role']    = $user['role'];
$_SESSION['name']    = $user['name'];

// ── 6. Route to correct dashboard ─────────────────────────
switch ($user['role']) {
    case 'admin':   header('Location: ../admin/dashboard.php');   break;
    case 'tpo':     header('Location: ../tpo/dashboard.php');     break;
    default:        header('Location: ../student/dashboard.php'); break;
}
exit;
