<?php
/**
 * Placement Portal — Update Profile Action
 * File : actions/update_profile.php
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../student/profile.php'); exit;
}
require_once '../auth_guard.php';
auth_guard('student');
require_once '../db.php';
require_once '../flash.php';

$uid = (int) $_SESSION['user_id'];

// Read & validate
$cgpa       = $_POST['cgpa']       ?? '';
$backlogs   = $_POST['backlogs']   ?? '';
$tenth_pct  = $_POST['tenth_pct']  ?? '';
$twelth_pct = $_POST['twelth_pct'] ?? '';
$skills     = trim($_POST['skills'] ?? '');

$errors = [];

$cgpa_f = filter_var($cgpa, FILTER_VALIDATE_FLOAT);
if ($cgpa_f === false || $cgpa_f < 0 || $cgpa_f > 10) {
    $errors[] = 'CGPA must be between 0.00 and 10.00.';
}
$bl_i = filter_var($backlogs, FILTER_VALIDATE_INT);
if ($bl_i === false || $bl_i < 0 || $bl_i > 20) {
    $errors[] = 'Backlogs must be an integer between 0 and 20.';
}
$tenth_f = filter_var($tenth_pct, FILTER_VALIDATE_FLOAT);
if ($tenth_f === false || $tenth_f < 0 || $tenth_f > 100) {
    $errors[] = '10th percentage must be between 0 and 100.';
}
$twelth_f = filter_var($twelth_pct, FILTER_VALIDATE_FLOAT);
if ($twelth_f === false || $twelth_f < 0 || $twelth_f > 100) {
    $errors[] = '12th percentage must be between 0 and 100.';
}
if (strlen($skills) > 500) {
    $errors[] = 'Skills must be under 500 characters.';
}

if (!empty($errors)) {
    set_flash('error', implode(' ', $errors));
    header('Location: ../student/profile.php'); exit;
}

// Update
$stmt = $conn->prepare(
    'UPDATE students SET cgpa=?, backlogs=?, tenth_pct=?, twelth_pct=?, skills=?, updated_at=NOW()
     WHERE user_id=?'
);
$stmt->bind_param('diddsi', $cgpa_f, $bl_i, $tenth_f, $twelth_f, $skills, $uid);
$stmt->execute();
$stmt->close();

set_flash('success', 'Profile updated successfully.');
header('Location: ../student/profile.php'); exit;
