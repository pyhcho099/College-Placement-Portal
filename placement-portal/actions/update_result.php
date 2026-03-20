<?php
/**
 * Placement Portal — AJAX: Update Round Result
 * File    : actions/update_result.php
 * Method  : POST
 * Input   : app_id, round_id, status (pending|pass|fail)
 * Returns : JSON {success: bool}
 */
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success'=>false,'error'=>'Method not allowed']); exit;
}
require_once '../auth_guard.php'; auth_guard('admin');
require_once '../db.php';

$app_id   = (int)($_POST['app_id']   ?? 0);
$round_id = (int)($_POST['round_id'] ?? 0);
$status   = trim($_POST['status']    ?? '');

if (!$app_id || !$round_id || !in_array($status, ['pending','pass','fail'])) {
    echo json_encode(['success'=>false,'error'=>'Invalid input']); exit;
}

// Upsert: update if exists, insert if not
$stmt = $conn->prepare(
    'INSERT INTO results (application_id,round_id,status) VALUES (?,?,?)
     ON DUPLICATE KEY UPDATE status=VALUES(status)'
);
$stmt->bind_param('iis', $app_id, $round_id, $status);
$ok = $stmt->execute(); $stmt->close();

echo json_encode(['success' => $ok]);
