<?php
/**
 * Placement Portal — View Resume (Secure Proxy)
 * File : view_resume.php
 *
 * Serves the logged-in student's own resume as a PDF in a new tab.
 * The actual file path is never exposed in the URL.
 * Admins can view any student's resume via ?uid=X (auth_guard ensures role).
 */
require_once 'auth_guard.php';

// Allow both student (own resume) and admin (any student)
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: login.php'); exit;
}

require_once 'db.php';

$role = $_SESSION['role'];
$me   = (int) $_SESSION['user_id'];

// Determine whose resume to fetch
if ($role === 'admin' && isset($_GET['uid'])) {
    $target_uid = (int) $_GET['uid'];
} elseif ($role === 'student') {
    $target_uid = $me;
} else {
    http_response_code(403); exit('Access denied.');
}

// Fetch resume path
$stmt = $conn->prepare('SELECT resume_path FROM students WHERE user_id = ?');
$stmt->bind_param('i', $target_uid);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row || empty($row['resume_path'])) {
    http_response_code(404);
    exit('No resume found.');
}

$file_path = __DIR__ . '/' . $row['resume_path'];

// Security: ensure resolved path stays inside uploads/resumes/
$real      = realpath($file_path);
$allowed   = realpath(__DIR__ . '/uploads/resumes');
if (!$real || strpos($real, $allowed) !== 0) {
    http_response_code(403); exit('Access denied.');
}
if (!file_exists($real)) {
    http_response_code(404); exit('Resume file not found on server.');
}

// Stream the PDF
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="resume.pdf"');
header('Content-Length: ' . filesize($real));
header('Cache-Control: private, max-age=0, must-revalidate');
readfile($real);
exit;
