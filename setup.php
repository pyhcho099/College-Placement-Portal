<?php
/**
 * College Placement Portal — Setup / Installer
 * File   : setup.php
 * Usage  : Browse to http://localhost/placement-portal/setup.php
 *          AFTER importing schema.sql in phpMyAdmin.
 *
 * This script:
 *   1. Tests the DB connection
 *   2. Verifies all 7 tables exist
 *   3. Inserts seed data with proper bcrypt-hashed passwords
 *   4. Shows a summary of what was inserted
 *
 * DELETE or rename this file after setup is complete!
 */

// ─── Config ──────────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Change if your MySQL user is different
define('DB_PASS', '');           // Change if you have a password set
define('DB_NAME', 'placement_portal');

// ─── Security: Block in production ───────────────────────────
// Uncomment the line below once live — or just delete this file.
// if ($_SERVER['HTTP_HOST'] !== 'localhost') die('Setup disabled.');

session_start();
$messages = [];
$errors   = [];

// ─── DB Connection ───────────────────────────────────────────
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
if ($conn->connect_error) {
    $errors[] = 'DB Connection failed: ' . $conn->connect_error .
                '<br>Make sure MySQL is running in XAMPP.';
} else {
    $conn->query("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->select_db(DB_NAME);
}

// ─── Run setup on POST ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
    $conn->set_charset('utf8mb4');

    // Auto-create all 7 tables if they don't exist
    $conn->query("CREATE TABLE IF NOT EXISTS `users` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `name` varchar(120) NOT NULL,
        `email` varchar(150) NOT NULL UNIQUE,
        `password` varchar(255) NOT NULL,
        `role` enum('admin','student','tpo') NOT NULL DEFAULT 'student',
        `department` varchar(60) DEFAULT NULL,
        `created_at` datetime NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS `students` (
        `user_id` int(11) NOT NULL,
        `reg_no` varchar(30) NOT NULL UNIQUE,
        `cgpa` decimal(4,2) NOT NULL DEFAULT 0.00,
        `backlogs` tinyint(4) NOT NULL DEFAULT 0,
        `tenth_pct` decimal(5,2) DEFAULT NULL,
        `twelth_pct` decimal(5,2) DEFAULT NULL,
        `skills` text DEFAULT NULL,
        `resume_path` varchar(255) DEFAULT NULL,
        `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
        PRIMARY KEY (`user_id`),
        CONSTRAINT `fk_student_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS `companies` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `name` varchar(120) NOT NULL,
        `job_role` varchar(100) NOT NULL,
        `package_lpa` decimal(5,2) NOT NULL,
        `min_cgpa` decimal(4,2) NOT NULL DEFAULT 0.00,
        `max_backlogs` tinyint(4) NOT NULL DEFAULT 0,
        `description` text DEFAULT NULL,
        `logo_path` varchar(255) DEFAULT NULL,
        `created_at` datetime NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS `drives` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `company_id` int(11) NOT NULL,
        `drive_date` date NOT NULL,
        `venue` varchar(200) NOT NULL,
        `last_apply_date` date NOT NULL,
        `status` enum('upcoming','ongoing','closed') NOT NULL DEFAULT 'upcoming',
        `created_at` datetime NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        CONSTRAINT `fk_drive_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS `applications` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `student_id` int(11) NOT NULL,
        `drive_id` int(11) NOT NULL,
        `status` enum('applied','shortlisted','rejected','placed') NOT NULL DEFAULT 'applied',
        `applied_at` datetime NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_app` (`student_id`,`drive_id`),
        CONSTRAINT `fk_app_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
        CONSTRAINT `fk_app_drive` FOREIGN KEY (`drive_id`) REFERENCES `drives` (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS `rounds` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `drive_id` int(11) NOT NULL,
        `round_name` varchar(80) NOT NULL,
        `round_order` tinyint(4) NOT NULL DEFAULT 1,
        `round_date` date DEFAULT NULL,
        PRIMARY KEY (`id`),
        CONSTRAINT `fk_round_drive` FOREIGN KEY (`drive_id`) REFERENCES `drives` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS `results` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `application_id` int(11) NOT NULL,
        `round_id` int(11) NOT NULL,
        `status` enum('pending','pass','fail') NOT NULL DEFAULT 'pending',
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_result` (`application_id`,`round_id`),
        CONSTRAINT `fk_result_app` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
        CONSTRAINT `fk_result_round` FOREIGN KEY (`round_id`) REFERENCES `rounds` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $messages[] = "✅ All 7 tables created/verified";

    if (empty($errors)) {
        // Clear existing seed data (safe for fresh install)
        $conn->query("SET FOREIGN_KEY_CHECKS=0");
        foreach (['results','rounds','applications','drives','companies','students','users'] as $t) {
            $conn->query("TRUNCATE TABLE `$t`");
        }
        $conn->query("SET FOREIGN_KEY_CHECKS=1");

        // ── 1. Hash passwords ────────────────────────────────
        $pw_admin = password_hash('Admin@123',   PASSWORD_BCRYPT);
        $pw_tpo   = password_hash('Tpo@1234',    PASSWORD_BCRYPT);
        $pw_s1    = password_hash('Student@1',   PASSWORD_BCRYPT);
        $pw_s2    = password_hash('Student@2',   PASSWORD_BCRYPT);
        $pw_s3    = password_hash('Student@3',   PASSWORD_BCRYPT);
        $pw_s4    = password_hash('Student@4',   PASSWORD_BCRYPT);
        $pw_s5    = password_hash('Student@5',   PASSWORD_BCRYPT);

        // ── 2. Insert users ──────────────────────────────────
        $users = [
            // [name, email, password_hash, role, department]
            ['Admin User',      'admin@portal.com',  $pw_admin, 'admin',   'CS'],
            ['Prof. Thomas',    'tpo@portal.com',    $pw_tpo,   'tpo',     'CS'],
            ['Arjun Nair',      'arjun@student.com', $pw_s1,    'student', 'CS'],
            ['Priya Menon',     'priya@student.com', $pw_s2,    'student', 'CS'],
            ['Rahul Das',       'rahul@student.com', $pw_s3,    'student', 'IT'],
            ['Sneha Pillai',    'sneha@student.com', $pw_s4,    'student', 'IT'],
            ['Kiran Varghese',  'kiran@student.com', $pw_s5,    'student', 'ECE'],
        ];

        $stmt = $conn->prepare(
            "INSERT INTO users (name, email, password, role, department) VALUES (?,?,?,?,?)"
        );
        foreach ($users as $u) {
            $stmt->bind_param('sssss', $u[0], $u[1], $u[2], $u[3], $u[4]);
            $stmt->execute();
        }
        $stmt->close();
        $messages[] = '✅ Inserted ' . count($users) . ' users (1 admin, 1 TPO, 5 students)';

        // ── 3. Get student user IDs ──────────────────────────
        $res = $conn->query(
            "SELECT id, email FROM users WHERE role='student' ORDER BY id"
        );
        $student_ids = [];
        while ($row = $res->fetch_assoc()) {
            $student_ids[$row['email']] = $row['id'];
        }

        // ── 4. Insert students profile ───────────────────────
        // [user_id, reg_no, cgpa, backlogs, tenth_pct, twelth_pct, skills]
        $students = [
            [$student_ids['arjun@student.com'],  'KTU21CS001', 9.10, 0, 95.00, 92.00, 'C, Java, Python, MySQL'],
            [$student_ids['priya@student.com'],  'KTU21CS002', 8.50, 0, 89.00, 87.00, 'Java, HTML, CSS, JavaScript'],
            [$student_ids['rahul@student.com'],  'KTU21IT001', 7.20, 1, 78.00, 76.00, 'PHP, MySQL, HTML'],
            [$student_ids['sneha@student.com'],  'KTU21IT002', 8.00, 0, 82.00, 80.00, 'Python, Django, SQL'],
            [$student_ids['kiran@student.com'],  'KTU21ECE01', 6.50, 2, 72.00, 70.00, 'C, Embedded C, MATLAB'],
        ];

        $stmt = $conn->prepare(
            "INSERT INTO students (user_id, reg_no, cgpa, backlogs, tenth_pct, twelth_pct, skills)
             VALUES (?,?,?,?,?,?,?)"
        );
        foreach ($students as $s) {
            $stmt->bind_param('isdiids', $s[0],$s[1],$s[2],$s[3],$s[4],$s[5],$s[6]);
            $stmt->execute();
        }
        $stmt->close();
        $messages[] = '✅ Inserted 5 student profiles';

        // ── 5. Insert companies ──────────────────────────────
        // [name, job_role, package_lpa, min_cgpa, max_backlogs, description]
        $companies_data = [
            ['TCS',        'Systems Engineer',        3.36, 6.00, 2, 'Tata Consultancy Services — India\'s largest IT company.'],
            ['Infosys',    'Systems Engineer',        3.60, 7.00, 0, 'Infosys Ltd — global leader in next-generation digital services.'],
            ['UST Global', 'Software Engineer',       5.00, 7.50, 0, 'UST Global — digital transformation and technology services.'],
        ];

        $stmt = $conn->prepare(
            "INSERT INTO companies (name, job_role, package_lpa, min_cgpa, max_backlogs, description)
             VALUES (?,?,?,?,?,?)"
        );
        foreach ($companies_data as $c) {
            $stmt->bind_param('ssdids', $c[0],$c[1],$c[2],$c[3],$c[4],$c[5]);
            $stmt->execute();
        }
        $stmt->close();

        // Get company IDs
        $res = $conn->query("SELECT id, name FROM companies ORDER BY id");
        $company_ids = [];
        while ($row = $res->fetch_assoc()) {
            $company_ids[$row['name']] = $row['id'];
        }
        $messages[] = '✅ Inserted 3 companies (TCS, Infosys, UST Global)';

        // ── 6. Insert drives ─────────────────────────────────
        // [company_id, drive_date, venue, last_apply_date, status]
        $today = date('Y-m-d');
        $drives_data = [
            [$company_ids['TCS'],        '2026-04-15', 'Main Auditorium, Block A', '2026-04-10', 'upcoming'],
            [$company_ids['Infosys'],    '2026-03-20', 'Seminar Hall, Block B',   '2026-03-18', 'ongoing'],
            [$company_ids['UST Global'], '2026-02-28', 'Conference Room, Admin',  '2026-02-25', 'closed'],
        ];

        $stmt = $conn->prepare(
            "INSERT INTO drives (company_id, drive_date, venue, last_apply_date, status)
             VALUES (?,?,?,?,?)"
        );
        foreach ($drives_data as $d) {
            $stmt->bind_param('issss', $d[0],$d[1],$d[2],$d[3],$d[4]);
            $stmt->execute();
        }
        $stmt->close();

        // Get drive IDs
        $res = $conn->query("SELECT d.id, c.name as company FROM drives d JOIN companies c ON c.id = d.company_id ORDER BY d.id");
        $drive_ids = [];
        while ($row = $res->fetch_assoc()) {
            $drive_ids[$row['company']] = $row['id'];
        }
        $messages[] = '✅ Inserted 3 drives (1 upcoming, 1 ongoing, 1 closed)';

        // ── 7. Insert applications (for ongoing drive) ───────
        // Arjun, Priya, Rahul apply to Infosys (ongoing)
        // Arjun also applied to UST (closed)
        $applications_data = [
            [$student_ids['arjun@student.com'],  $drive_ids['Infosys'],    'applied'],
            [$student_ids['priya@student.com'],  $drive_ids['Infosys'],    'shortlisted'],
            [$student_ids['rahul@student.com'],  $drive_ids['Infosys'],    'applied'],
            [$student_ids['arjun@student.com'],  $drive_ids['UST Global'], 'placed'],
        ];

        $stmt = $conn->prepare(
            "INSERT INTO applications (student_id, drive_id, status) VALUES (?,?,?)"
        );
        foreach ($applications_data as $a) {
            $stmt->bind_param('iis', $a[0],$a[1],$a[2]);
            $stmt->execute();
        }
        $stmt->close();
        $messages[] = '✅ Inserted 4 applications';

        // Get application IDs
        $res = $conn->query("SELECT id, student_id, drive_id FROM applications ORDER BY id");
        $app_map = []; // [student_id][drive_id] => app_id
        while ($row = $res->fetch_assoc()) {
            $app_map[$row['student_id']][$row['drive_id']] = $row['id'];
        }

        // ── 8. Insert rounds (for Infosys ongoing drive) ─────
        $rounds_data = [
            [$drive_ids['Infosys'], 'Aptitude Test',  1, '2026-03-20'],
            [$drive_ids['Infosys'], 'Technical Round', 2, '2026-03-20'],
            [$drive_ids['UST Global'], 'Aptitude Test', 1, '2026-02-28'],
            [$drive_ids['UST Global'], 'HR Round',      2, '2026-02-28'],
        ];

        $stmt = $conn->prepare(
            "INSERT INTO rounds (drive_id, round_name, round_order, round_date) VALUES (?,?,?,?)"
        );
        foreach ($rounds_data as $r) {
            $stmt->bind_param('isis', $r[0],$r[1],$r[2],$r[3]);
            $stmt->execute();
        }
        $stmt->close();

        // Get round IDs
        $res = $conn->query("SELECT r.id, r.round_name, r.drive_id FROM rounds r ORDER BY r.id");
        $round_ids = []; // [drive_id][round_name] => round_id
        while ($row = $res->fetch_assoc()) {
            $round_ids[$row['drive_id']][$row['round_name']] = $row['id'];
        }
        $messages[] = '✅ Inserted 4 rounds (2 per ongoing/closed drive)';

        // ── 9. Insert results ────────────────────────────────
        $infosys_id  = $drive_ids['Infosys'];
        $ust_id      = $drive_ids['UST Global'];
        $arjun_id    = $student_ids['arjun@student.com'];
        $priya_id    = $student_ids['priya@student.com'];
        $rahul_id    = $student_ids['rahul@student.com'];

        $results_data = [
            // Infosys Aptitude — Arjun: pass, Priya: pass, Rahul: fail
            [$app_map[$arjun_id][$infosys_id], $round_ids[$infosys_id]['Aptitude Test'],  'pass'],
            [$app_map[$priya_id][$infosys_id], $round_ids[$infosys_id]['Aptitude Test'],  'pass'],
            [$app_map[$rahul_id][$infosys_id], $round_ids[$infosys_id]['Aptitude Test'],  'fail'],
            // Infosys Technical — Arjun: pending, Priya: pass
            [$app_map[$arjun_id][$infosys_id], $round_ids[$infosys_id]['Technical Round'], 'pending'],
            [$app_map[$priya_id][$infosys_id], $round_ids[$infosys_id]['Technical Round'], 'pass'],
            // UST — Arjun placed (both rounds pass)
            [$app_map[$arjun_id][$ust_id],     $round_ids[$ust_id]['Aptitude Test'],       'pass'],
            [$app_map[$arjun_id][$ust_id],     $round_ids[$ust_id]['HR Round'],            'pass'],
        ];

        $stmt = $conn->prepare(
            "INSERT INTO results (application_id, round_id, status) VALUES (?,?,?)"
        );
        foreach ($results_data as $r) {
            $stmt->bind_param('iis', $r[0],$r[1],$r[2]);
            $stmt->execute();
        }
        $stmt->close();
        $messages[] = '✅ Inserted 7 results (varied pass/fail/pending)';

        $messages[] = '<strong>🎉 Setup complete! Database is ready.</strong>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Setup — Placement Portal</title>
<style>
  @import url('https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600&family=Syne:wght@700;800&display=swap');
  :root { --bg:#080b12; --s1:#0e1420; --accent:#3b82f6; --green:#10b981; --red:#ef4444; --amber:#f59e0b; --text:#e2e8f0; --muted:#64748b; }
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:'JetBrains Mono',monospace; background:var(--bg); color:var(--text); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:24px; }
  .card { background:var(--s1); border:1px solid rgba(59,130,246,0.2); border-radius:16px; padding:40px; width:100%; max-width:600px; }
  h1 { font-family:'Syne',sans-serif; font-size:28px; font-weight:800; color:#fff; margin-bottom:4px; }
  .sub { color:var(--muted); font-size:12px; margin-bottom:28px; letter-spacing:1px; }
  .section { margin-bottom:24px; }
  .section-title { font-size:10px; letter-spacing:2px; text-transform:uppercase; color:var(--accent); margin-bottom:12px; }
  .cred-row { display:flex; justify-content:space-between; padding:8px 12px; background:rgba(255,255,255,0.03); border-radius:6px; margin-bottom:6px; font-size:12.5px; }
  .cred-row span:first-child { color:var(--text); }
  .cred-row span:last-child { color:var(--amber); }
  .msg-list { list-style:none; display:flex; flex-direction:column; gap:6px; margin-bottom:20px; }
  .msg-list li { padding:10px 14px; border-radius:8px; font-size:12.5px; }
  .msg-list li.ok  { background:rgba(16,185,129,0.1); border-left:3px solid var(--green); color:#6ee7b7; }
  .msg-list li.err { background:rgba(239,68,68,0.1);  border-left:3px solid var(--red);   color:#fca5a5; }
  .err-box { background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.3); border-radius:8px; padding:14px; color:#fca5a5; font-size:13px; margin-bottom:20px; }
  button { width:100%; padding:14px; background:var(--accent); border:none; border-radius:10px; color:#fff; font-family:'Syne',sans-serif; font-size:15px; font-weight:700; cursor:pointer; transition:opacity 0.15s; letter-spacing:0.5px; }
  button:hover { opacity:0.85; }
  .warn { background:rgba(245,158,11,0.1); border:1px solid rgba(245,158,11,0.3); border-radius:8px; padding:12px 16px; color:#fbbf24; font-size:12px; margin-top:20px; line-height:1.6; }
  hr { border:none; border-top:1px solid rgba(255,255,255,0.07); margin:20px 0; }
  .done-link { display:block; text-align:center; margin-top:16px; color:var(--accent); font-size:13px; text-decoration:none; }
  .done-link:hover { text-decoration:underline; }
</style>
</head>
<body>
<div class="card">
  <h1>Placement Portal</h1>
  <div class="sub">SETUP &amp; DATABASE SEEDER</div>

  <?php if (!empty($errors)): ?>
    <div class="err-box">
      <?php foreach ($errors as $e) echo "<p>$e</p>"; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($messages)): ?>
    <ul class="msg-list">
      <?php foreach ($messages as $m): ?>
        <li class="ok"><?= $m ?></li>
      <?php endforeach; ?>
    </ul>
    <a class="done-link" href="login.php">→ Go to Login Page</a>
  <?php endif; ?>

  <?php if (empty($messages)): ?>

    <div class="section">
      <div class="section-title">Test Login Credentials (after setup)</div>
      <div class="cred-row"><span>Admin</span><span>admin@portal.com / Admin@123</span></div>
      <div class="cred-row"><span>TPO</span><span>tpo@portal.com / Tpo@1234</span></div>
      <div class="cred-row"><span>Student 1 (CGPA 9.1)</span><span>arjun@student.com / Student@1</span></div>
      <div class="cred-row"><span>Student 2 (CGPA 8.5)</span><span>priya@student.com / Student@2</span></div>
      <div class="cred-row"><span>Student 3 (CGPA 7.2, 1 backlog)</span><span>rahul@student.com / Student@3</span></div>
      <div class="cred-row"><span>Student 4 (CGPA 8.0)</span><span>sneha@student.com / Student@4</span></div>
      <div class="cred-row"><span>Student 5 (CGPA 6.5, 2 backlogs)</span><span>kiran@student.com / Student@5</span></div>
    </div>

    <hr>

    <div class="section">
      <div class="section-title">What this will do</div>
      <div class="cred-row"><span>Tables verified</span><span>7 tables required</span></div>
      <div class="cred-row"><span>Users inserted</span><span>7 (1 admin, 1 TPO, 5 students)</span></div>
      <div class="cred-row"><span>Companies</span><span>3 (TCS, Infosys, UST Global)</span></div>
      <div class="cred-row"><span>Drives</span><span>3 (upcoming, ongoing, closed)</span></div>
      <div class="cred-row"><span>Applications</span><span>4 sample applications</span></div>
      <div class="cred-row"><span>Rounds + Results</span><span>4 rounds, 7 results</span></div>
    </div>

    <hr>

    <form method="POST">
      <button type="submit">Run Setup &amp; Seed Database</button>
    </form>

  <?php endif; ?>

  <div class="warn">
    ⚠ <strong>Important:</strong> Delete or rename this file (<code>setup.php</code>) after running setup.
    Leaving it accessible is a security risk in any shared environment.
  </div>
</div>
</body>
</html>
