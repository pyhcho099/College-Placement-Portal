<?php
/**
 * Placement Portal — Save Drive (Add/Edit/Delete)
 * File : actions/save_drive.php
 */
require_once '../auth_guard.php'; auth_guard('admin');
require_once '../db.php'; require_once '../flash.php';

// DELETE via GET
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare('DELETE FROM drives WHERE id=?');
    $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close();
    set_flash('success', 'Drive deleted.');
    header('Location: ../admin/drives.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/drives.php'); exit;
}

$id           = (int)($_POST['id'] ?? 0);
$company_id   = (int)($_POST['company_id'] ?? 0);
$drive_date   = trim($_POST['drive_date'] ?? '');
$venue        = trim($_POST['venue'] ?? '');
$last_apply   = trim($_POST['last_apply_date'] ?? '');
$status       = trim($_POST['status'] ?? '');

$errors = [];
if (!$company_id) $errors[] = 'Please select a company.';
if (!$drive_date) $errors[] = 'Drive date is required.';
if (!$venue || strlen($venue) > 200) $errors[] = 'Venue is required (max 200 chars).';
if (!$last_apply) $errors[] = 'Application deadline is required.';
if (!in_array($status, ['upcoming','ongoing','closed'])) $errors[] = 'Invalid status.';
if ($last_apply && $drive_date && $last_apply > $drive_date) $errors[] = 'Deadline must be on or before the drive date.';
// For new drives, date should not be in the far past (optional soft warning, not hard block)

if (!empty($errors)) {
    set_flash('error', implode(' ', $errors));
    header('Location: ../admin/drives.php' . ($id ? "?action=edit&id=$id" : '?action=add')); exit;
}

if ($id) {
    $stmt = $conn->prepare('UPDATE drives SET company_id=?,drive_date=?,venue=?,last_apply_date=?,status=? WHERE id=?');
    $stmt->bind_param('issssi', $company_id,$drive_date,$venue,$last_apply,$status,$id);
    $stmt->execute(); $stmt->close();
    set_flash('success', 'Drive updated.');
} else {
    $stmt = $conn->prepare('INSERT INTO drives (company_id,drive_date,venue,last_apply_date,status) VALUES (?,?,?,?,?)');
    $stmt->bind_param('issss', $company_id,$drive_date,$venue,$last_apply,$status);
    $stmt->execute(); $stmt->close();
    set_flash('success', 'Drive added successfully.');
}

header('Location: ../admin/drives.php'); exit;
