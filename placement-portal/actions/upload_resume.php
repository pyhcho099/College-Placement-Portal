<?php
/**
 * Placement Portal — Upload Resume Action
 * File : actions/upload_resume.php
 * Spec : PDF only, max 2MB, stored as {user_id}_{timestamp}.pdf
 *        Old file deleted on replacement.
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../student/profile.php'); exit;
}
require_once '../auth_guard.php';
auth_guard('student');
require_once '../db.php';
require_once '../flash.php';

$uid = (int) $_SESSION['user_id'];

// 1. Check upload error code
if (!isset($_FILES['resume']) || $_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
    $code = $_FILES['resume']['error'] ?? -1;
    $msg  = match($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File exceeds maximum allowed size (2 MB).',
        UPLOAD_ERR_NO_FILE  => 'No file was selected.',
        default             => 'Upload failed. Please try again.',
    };
    set_flash('error', $msg);
    header('Location: ../student/profile.php'); exit;
}

// 2. Verify MIME type server-side
$tmp  = $_FILES['resume']['tmp_name'];
$mime = mime_content_type($tmp);
if ($mime !== 'application/pdf') {
    set_flash('error', 'Only PDF files are accepted.');
    header('Location: ../student/profile.php'); exit;
}

// 3. Verify size (2 MB = 2 097 152 bytes)
if ($_FILES['resume']['size'] > 2097152) {
    set_flash('error', 'File exceeds the 2 MB limit.');
    header('Location: ../student/profile.php'); exit;
}

// 4. Build destination path
$upload_dir = __DIR__ . '/../uploads/resumes/';
$filename   = $uid . '_' . time() . '.pdf';
$dest       = $upload_dir . $filename;
$db_path    = 'uploads/resumes/' . $filename;

// 5. Delete old resume if exists
$stmt = $conn->prepare('SELECT resume_path FROM students WHERE user_id = ?');
$stmt->bind_param('i', $uid);
$stmt->execute();
$old = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!empty($old['resume_path'])) {
    $old_file = __DIR__ . '/../' . $old['resume_path'];
    if (file_exists($old_file)) {
        @unlink($old_file);
    }
}

// 6. Move uploaded file
if (!move_uploaded_file($tmp, $dest)) {
    set_flash('error', 'Failed to save the file. Please try again.');
    header('Location: ../student/profile.php'); exit;
}

// 7. Update DB
$stmt = $conn->prepare('UPDATE students SET resume_path = ?, updated_at = NOW() WHERE user_id = ?');
$stmt->bind_param('si', $db_path, $uid);
$stmt->execute();
$stmt->close();

set_flash('success', 'Resume uploaded successfully.');
header('Location: ../student/profile.php'); exit;
