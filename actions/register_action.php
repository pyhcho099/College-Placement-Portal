<?php
/**
 * Placement Portal — Register Action Handler
 * File : actions/register_action.php
 *
 * Validates all fields, checks uniqueness, inserts user+student
 * in a single transaction. Redirects back with errors on failure.
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../register.php');
    exit;
}

session_start();
require_once '../db.php';
require_once '../flash.php';

// ── 1. Read inputs ─────────────────────────────────────────
$name        = trim($_POST['name']        ?? '');
$email       = trim(strtolower($_POST['email'] ?? ''));
$password    = $_POST['password']         ?? '';
$confirm_pw  = $_POST['confirm_password'] ?? '';
$department  = trim($_POST['department']  ?? '');
$reg_no      = trim($_POST['reg_no']      ?? '');
$cgpa        = $_POST['cgpa']             ?? '';
$backlogs    = $_POST['backlogs']         ?? '';
$tenth_pct   = $_POST['tenth_pct']        ?? '';
$twelth_pct  = $_POST['twelth_pct']       ?? '';

// ── 2. Server-side validation ──────────────────────────────
$errors = [];
$valid_depts = ['CS','IT','ECE','ME','EE','CE'];

if (!preg_match('/^[A-Za-z\s]{2,100}$/', $name)) {
    $errors['name'] = 'Name must be 2–100 letters and spaces only.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Invalid email address.';
}
if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
    $errors['password'] = 'Password must be at least 8 characters with a letter and a number.';
}
if ($password !== $confirm_pw) {
    $errors['confirm_password'] = 'Passwords do not match.';
}
if (!in_array($department, $valid_depts, true)) {
    $errors['department'] = 'Invalid department selected.';
}
if (!preg_match('/^[A-Za-z0-9]{1,25}$/', $reg_no)) {
    $errors['reg_no'] = 'Register number must be 1–25 alphanumeric characters.';
}
$cgpa_f = filter_var($cgpa, FILTER_VALIDATE_FLOAT);
if ($cgpa_f === false || $cgpa_f < 0 || $cgpa_f > 10) {
    $errors['cgpa'] = 'CGPA must be between 0.00 and 10.00.';
}
$backlogs_i = filter_var($backlogs, FILTER_VALIDATE_INT);
if ($backlogs_i === false || $backlogs_i < 0 || $backlogs_i > 20) {
    $errors['backlogs'] = 'Backlogs must be between 0 and 20.';
}
$tenth_f = filter_var($tenth_pct, FILTER_VALIDATE_FLOAT);
if ($tenth_f === false || $tenth_f < 0 || $tenth_f > 100) {
    $errors['tenth_pct'] = '10th percentage must be between 0 and 100.';
}
$twelth_f = filter_var($twelth_pct, FILTER_VALIDATE_FLOAT);
if ($twelth_f === false || $twelth_f < 0 || $twelth_f > 100) {
    $errors['twelth_pct'] = '12th percentage must be between 0 and 100.';
}

// ── 3. Uniqueness checks (only if basic validation passed) ─
if (empty($errors['email'])) {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->bind_result($cnt);
    $stmt->fetch();
    $stmt->close();
    if ($cnt > 0) {
        $errors['email'] = 'This email is already registered. Please log in.';
    }
}
if (empty($errors['reg_no'])) {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM students WHERE reg_no = ?');
    $stmt->bind_param('s', $reg_no);
    $stmt->execute();
    $stmt->bind_result($cnt);
    $stmt->fetch();
    $stmt->close();
    if ($cnt > 0) {
        $errors['reg_no'] = 'This register number is already in use.';
    }
}

// ── 4. Return errors to form ───────────────────────────────
if (!empty($errors)) {
    $_SESSION['reg_errors'] = $errors;
    $_SESSION['reg_old']    = compact(
        'name','email','department','reg_no','cgpa','backlogs','tenth_pct','twelth_pct'
    );
    header('Location: ../register.php');
    exit;
}

// ── 5. Hash password ───────────────────────────────────────
$hash = password_hash($password, PASSWORD_BCRYPT);

// ── 6. Insert in a transaction ─────────────────────────────
$conn->begin_transaction();

try {
    // Insert into users
    $stmt = $conn->prepare(
        'INSERT INTO users (name, email, password, role, department) VALUES (?,?,?,\'student\',?)'
    );
    $stmt->bind_param('ssss', $name, $email, $hash, $department);
    $stmt->execute();
    $user_id = $conn->insert_id;
    $stmt->close();

    // Insert into students
    $stmt = $conn->prepare(
        'INSERT INTO students (user_id, reg_no, cgpa, backlogs, tenth_pct, twelth_pct)
         VALUES (?,?,?,?,?,?)'
    );
    $stmt->bind_param('isdids', $user_id, $reg_no, $cgpa_f, $backlogs_i, $tenth_f, $twelth_f);
    $stmt->execute();
    $stmt->close();

    $conn->commit();

} catch (Exception $e) {
    $conn->rollback();
    error_log('[Placement Portal] Registration failed: ' . $e->getMessage());
    set_flash('error', 'Registration failed due to a server error. Please try again.');
    header('Location: ../register.php');
    exit;
}

// ── 7. Success ─────────────────────────────────────────────
set_flash('success', 'Account created successfully! Please sign in.');
header('Location: ../login.php');
exit;
