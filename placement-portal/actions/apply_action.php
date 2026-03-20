<?php
/**
 * Placement Portal — Apply to Drive Action
 * File : actions/apply_action.php
 * Spec : Insert into applications; guard duplicate via UNIQUE constraint.
 *        Checks: drive is ongoing, deadline not passed, student has resume,
 *        student meets eligibility (CGPA, backlogs).
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../student/drives.php'); exit;
}
require_once '../auth_guard.php';
auth_guard('student');
require_once '../db.php';
require_once '../flash.php';

$uid      = (int) $_SESSION['user_id'];
$drive_id = (int) ($_POST['drive_id'] ?? 0);

if ($drive_id <= 0) {
    set_flash('error', 'Invalid drive selection.');
    header('Location: ../student/drives.php'); exit;
}

// 1. Fetch student profile
$stmt = $conn->prepare('SELECT cgpa, backlogs, resume_path FROM students WHERE user_id = ?');
$stmt->bind_param('i', $uid);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    set_flash('error', 'Student profile not found.');
    header('Location: ../student/drives.php'); exit;
}
if (empty($student['resume_path'])) {
    set_flash('error', 'Please upload your resume before applying.');
    header('Location: ../student/drives.php'); exit;
}

$cgpa     = (float) $student['cgpa'];
$backlogs = (int)   $student['backlogs'];

// 2. Fetch & validate drive
$stmt = $conn->prepare(
    'SELECT d.status, d.last_apply_date, c.min_cgpa, c.max_backlogs
     FROM drives d JOIN companies c ON c.id = d.company_id
     WHERE d.id = ?'
);
$stmt->bind_param('i', $drive_id);
$stmt->execute();
$drive = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$drive) {
    set_flash('error', 'Drive not found.');
    header('Location: ../student/drives.php'); exit;
}
if ($drive['status'] !== 'ongoing') {
    set_flash('error', 'This drive is not currently accepting applications.');
    header('Location: ../student/drives.php'); exit;
}
if ($drive['last_apply_date'] < date('Y-m-d')) {
    set_flash('error', 'The application deadline for this drive has passed.');
    header('Location: ../student/drives.php'); exit;
}
// Eligibility checks
if ($cgpa < (float) $drive['min_cgpa']) {
    set_flash('error', 'You do not meet the minimum CGPA requirement for this drive.');
    header('Location: ../student/drives.php'); exit;
}
if ($backlogs > (int) $drive['max_backlogs']) {
    set_flash('error', 'You have more backlogs than this drive allows.');
    header('Location: ../student/drives.php'); exit;
}

// 3. Insert application (UNIQUE constraint catches duplicates)
$stmt = $conn->prepare(
    "INSERT INTO applications (student_id, drive_id, status) VALUES (?, ?, 'applied')"
);
$stmt->bind_param('ii', $uid, $drive_id);

if ($stmt->execute()) {
    $stmt->close();
    set_flash('success', 'Application submitted successfully! Good luck. 🍀');
} else {
    // Duplicate entry (errno 1062) = already applied
    $errno = $conn->errno;
    $stmt->close();
    if ($errno === 1062) {
        set_flash('error', 'You have already applied to this drive.');
    } else {
        set_flash('error', 'Failed to submit application. Please try again.');
    }
}

header('Location: ../student/drives.php'); exit;
