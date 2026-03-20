<?php
/**
 * Placement Portal — AJAX: Update Application Status (single + bulk)
 * File    : actions/update_app_status.php
 * Method  : POST
 *
 * Single:  app_id + status
 * Bulk  :  ids[] array + status
 *
 * Returns : JSON {success: bool, updated: int}
 */
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success'=>false,'error'=>'Method not allowed']); exit;
}
require_once '../auth_guard.php'; auth_guard('admin');
require_once '../db.php';

$status   = trim($_POST['status'] ?? '');
$valid_statuses = ['applied','shortlisted','rejected','placed'];

if (!in_array($status, $valid_statuses)) {
    echo json_encode(['success'=>false,'error'=>'Invalid status']); exit;
}

// Collect IDs — single (app_id) or bulk (ids[])
$ids = [];
if (!empty($_POST['ids']) && is_array($_POST['ids'])) {
    foreach ($_POST['ids'] as $id) {
        $i = (int)$id;
        if ($i > 0) $ids[] = $i;
    }
} elseif (!empty($_POST['app_id'])) {
    $i = (int)$_POST['app_id'];
    if ($i > 0) $ids[] = $i;
}

if (empty($ids)) {
    echo json_encode(['success'=>false,'error'=>'No application IDs provided']); exit;
}

$updated = 0;
$stmt = $conn->prepare('UPDATE applications SET status=? WHERE id=?');
foreach ($ids as $id) {
    $stmt->bind_param('si', $status, $id);
    if ($stmt->execute()) $updated++;
}
$stmt->close();

echo json_encode(['success' => true, 'updated' => $updated]);
