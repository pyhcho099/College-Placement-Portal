<?php
/**
 * Placement Portal — Save Company (Add/Edit)
 * File : actions/save_company.php
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/companies.php'); exit;
}
require_once '../auth_guard.php'; auth_guard('admin');
require_once '../db.php'; require_once '../flash.php';

$id          = (int)($_POST['id'] ?? 0);
$name        = trim($_POST['name'] ?? '');
$job_role    = trim($_POST['job_role'] ?? '');
$package_lpa = $_POST['package_lpa'] ?? '';
$min_cgpa    = $_POST['min_cgpa'] ?? '';
$max_backlogs= $_POST['max_backlogs'] ?? '';
$description = trim($_POST['description'] ?? '');

// Validate
$errors = [];
if (strlen($name) < 2 || strlen($name) > 120)     $errors[] = 'Company name must be 2–120 characters.';
if (strlen($job_role) < 2 || strlen($job_role) > 100) $errors[] = 'Job role must be 2–100 characters.';
$pkg_f = filter_var($package_lpa, FILTER_VALIDATE_FLOAT);
if ($pkg_f === false || $pkg_f < 0.01 || $pkg_f > 99.99) $errors[] = 'Package must be 0.01–99.99 LPA.';
$cgpa_f = filter_var($min_cgpa, FILTER_VALIDATE_FLOAT);
if ($cgpa_f === false || $cgpa_f < 0 || $cgpa_f > 10) $errors[] = 'Min CGPA must be 0–10.';
$bl_i = filter_var($max_backlogs, FILTER_VALIDATE_INT);
if ($bl_i === false || $bl_i < 0 || $bl_i > 10) $errors[] = 'Max backlogs must be 0–10.';
if (strlen($description) > 1000) $errors[] = 'Description must be under 1000 characters.';

if (!empty($errors)) {
    set_flash('error', implode(' ', $errors));
    header('Location: ../admin/companies.php' . ($id ? "?action=edit&id=$id" : '?action=add')); exit;
}

// Logo upload (optional)
$logo_path = null;
if (!empty($_FILES['logo']['name'])) {
    $logo = $_FILES['logo'];
    if ($logo['error'] === UPLOAD_ERR_OK) {
        $mime = mime_content_type($logo['tmp_name']);
        if (!in_array($mime, ['image/jpeg','image/png'])) {
            set_flash('error', 'Logo must be JPG or PNG.');
            header('Location: ../admin/companies.php'); exit;
        }
        if ($logo['size'] > 1048576) {
            set_flash('error', 'Logo must be under 1 MB.');
            header('Location: ../admin/companies.php'); exit;
        }
        $ext = $mime === 'image/png' ? '.png' : '.jpg';
        $filename = 'logo_' . time() . $ext;
        $dest = __DIR__ . '/../uploads/logos/' . $filename;
        if (move_uploaded_file($logo['tmp_name'], $dest)) {
            $logo_path = 'uploads/logos/' . $filename;
            // Delete old logo if editing
            if ($id) {
                $stmt = $conn->prepare('SELECT logo_path FROM companies WHERE id=?');
                $stmt->bind_param('i', $id); $stmt->execute();
                $old = $stmt->get_result()->fetch_assoc(); $stmt->close();
                if ($old && $old['logo_path']) @unlink(__DIR__ . '/../' . $old['logo_path']);
            }
        }
    }
}

if ($id) {
    // Edit
    if ($logo_path) {
        $stmt = $conn->prepare('UPDATE companies SET name=?,job_role=?,package_lpa=?,min_cgpa=?,max_backlogs=?,description=?,logo_path=? WHERE id=?');
        $stmt->bind_param('ssddissi', $name,$job_role,$pkg_f,$cgpa_f,$bl_i,$description,$logo_path,$id);
    } else {
        $stmt = $conn->prepare('UPDATE companies SET name=?,job_role=?,package_lpa=?,min_cgpa=?,max_backlogs=?,description=? WHERE id=?');
        $stmt->bind_param('ssddiis', $name,$job_role,$pkg_f,$cgpa_f,$bl_i,$description,$id);
    }
    $stmt->execute(); $stmt->close();
    set_flash('success', 'Company updated successfully.');
} else {
    // Add
    $stmt = $conn->prepare('INSERT INTO companies (name,job_role,package_lpa,min_cgpa,max_backlogs,description,logo_path) VALUES (?,?,?,?,?,?,?)');
    $stmt->bind_param('ssddiis', $name,$job_role,$pkg_f,$cgpa_f,$bl_i,$description,$logo_path);
    $stmt->execute(); $stmt->close();
    set_flash('success', 'Company added successfully.');
}

header('Location: ../admin/companies.php'); exit;
