<?php
/**
 * Placement Portal — Delete Company
 * File : actions/delete_company.php
 * Rule : Cannot delete if company has associated drives.
 */
require_once '../auth_guard.php'; auth_guard('admin');
// GET-based action (linked with JS confirm dialog)
if($_SERVER['REQUEST_METHOD'] !== 'GET') { header('Location: ../admin/companies.php'); exit; }
require_once '../db.php'; require_once '../flash.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ../admin/companies.php'); exit; }

// Check for associated drives
$stmt = $conn->prepare('SELECT COUNT(*) AS c FROM drives WHERE company_id=?');
$stmt->bind_param('i', $id); $stmt->execute();
$drive_count = (int)$stmt->get_result()->fetch_assoc()['c']; $stmt->close();

if ($drive_count > 0) {
    set_flash('error', 'Cannot delete company — it has '.$drive_count.' associated drive(s). Delete the drives first.');
    header('Location: ../admin/companies.php'); exit;
}

// Fetch logo path to delete file
$stmt = $conn->prepare('SELECT logo_path FROM companies WHERE id=?');
$stmt->bind_param('i', $id); $stmt->execute();
$row = $stmt->get_result()->fetch_assoc(); $stmt->close();

// Delete record
$stmt = $conn->prepare('DELETE FROM companies WHERE id=?');
$stmt->bind_param('i', $id); $stmt->execute(); $stmt->close();

// Delete logo file from disk
if ($row && $row['logo_path']) {
    @unlink(__DIR__ . '/../' . $row['logo_path']);
}

set_flash('success', 'Company deleted.');
header('Location: ../admin/companies.php'); exit;
