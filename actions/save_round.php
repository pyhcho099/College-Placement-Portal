<?php
/**
 * Placement Portal — Save Round (Add/Edit/Delete)
 * File : actions/save_round.php
 *
 * Key spec: When adding a new round, auto-INSERT a pending result row
 *           for every existing applicant to that drive.
 */
require_once '../auth_guard.php'; auth_guard('admin');
require_once '../db.php'; require_once '../flash.php';

// DELETE via GET
if (isset($_GET['delete'])) {
    $round_id = (int)$_GET['delete'];
    $drive_id = (int)($_GET['drive_id'] ?? 0);
    $stmt = $conn->prepare('DELETE FROM rounds WHERE id=?');
    $stmt->bind_param('i', $round_id); $stmt->execute(); $stmt->close();
    set_flash('success', 'Round deleted.');
    header("Location: ../admin/rounds.php?drive=$drive_id"); exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/drives.php'); exit;
}

$round_id   = (int)($_POST['round_id'] ?? 0);
$drive_id   = (int)($_POST['drive_id'] ?? 0);
$round_name = trim($_POST['round_name'] ?? '');
$round_order= (int)($_POST['round_order'] ?? 0);
$round_date = trim($_POST['round_date'] ?? '') ?: null;

if (!$drive_id || strlen($round_name) < 1 || strlen($round_name) > 80) {
    set_flash('error', 'Round name is required (max 80 chars).');
    header("Location: ../admin/rounds.php?drive=$drive_id"); exit;
}
if ($round_order < 1 || $round_order > 10) {
    set_flash('error', 'Round order must be 1–10.');
    header("Location: ../admin/rounds.php?drive=$drive_id"); exit;
}

if ($round_id) {
    // Edit existing round
    $stmt = $conn->prepare('UPDATE rounds SET round_name=?,round_order=?,round_date=? WHERE id=? AND drive_id=?');
    $stmt->bind_param('sisii', $round_name,$round_order,$round_date,$round_id,$drive_id);
    $stmt->execute(); $stmt->close();
    set_flash('success', 'Round updated.');
} else {
    // Add new round
    $stmt = $conn->prepare('INSERT INTO rounds (drive_id,round_name,round_order,round_date) VALUES (?,?,?,?)');
    $stmt->bind_param('isis', $drive_id,$round_name,$round_order,$round_date);
    $stmt->execute();
    $new_round_id = $conn->insert_id;
    $stmt->close();

    // Auto-create pending result rows for all existing applicants
    $stmt = $conn->prepare('SELECT id FROM applications WHERE drive_id=?');
    $stmt->bind_param('i', $drive_id); $stmt->execute();
    $apps = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();

    if (!empty($apps)) {
        $ins = $conn->prepare("INSERT IGNORE INTO results (application_id,round_id,status) VALUES (?,?,'pending')");
        foreach ($apps as $app) {
            $ins->bind_param('ii', $app['id'], $new_round_id);
            $ins->execute();
        }
        $ins->close();
    }
    set_flash('success', 'Round added. Pending result slots created for all ' . count($apps) . ' applicants.');
}

header("Location: ../admin/rounds.php?drive=$drive_id"); exit;
