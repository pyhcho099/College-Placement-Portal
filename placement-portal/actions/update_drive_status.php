<?php
/**
 * Placement Portal — AJAX: Update Drive Status
 * File    : actions/update_drive_status.php
 * Method  : POST
 * Input   : drive_id, status
 * Returns : JSON {success: bool, error?: string}
 */
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success'=>false,'error'=>'Method not allowed']); exit;
}
require_once '../auth_guard.php'; auth_guard('admin');
require_once '../db.php';

$drive_id = (int)($_POST['drive_id'] ?? 0);
$status   = trim($_POST['status'] ?? '');

if (!$drive_id || !in_array($status, ['upcoming','ongoing','closed'])) {
    echo json_encode(['success'=>false,'error'=>'Invalid input']); exit;
}

$stmt = $conn->prepare('UPDATE drives SET status=? WHERE id=?');
$stmt->bind_param('si', $status, $drive_id);
$ok = $stmt->execute(); $stmt->close();

echo json_encode(['success' => $ok]);
