<?php
require_once '../auth_guard.php'; auth_guard('admin');
require_once '../db.php'; require_once '../flash.php';

// Stats
$s_students  = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='student'")->fetch_assoc()['c'];
$s_companies = $conn->query("SELECT COUNT(*) AS c FROM companies")->fetch_assoc()['c'];
$s_active    = $conn->query("SELECT COUNT(*) AS c FROM drives WHERE status IN('upcoming','ongoing')")->fetch_assoc()['c'];
$s_placed    = $conn->query("SELECT COUNT(*) AS c FROM applications WHERE status='placed'")->fetch_assoc()['c'];
$placement_pct = $s_students > 0 ? round(($s_placed/$s_students)*100,1) : 0;

// Recent activity (last 10 applications)
$activity = $conn->query(
  "SELECT u.name AS student, c.name AS company, a.applied_at
   FROM applications a
   JOIN users u ON u.id=a.student_id
   JOIN drives d ON d.id=a.drive_id
   JOIN companies c ON c.id=d.company_id
   ORDER BY a.applied_at DESC LIMIT 10"
)->fetch_all(MYSQLI_ASSOC);

// Upcoming drives (next 5 by date)
$upcoming = $conn->query(
  "SELECT d.drive_date, d.status, c.name AS company, c.job_role,
          (SELECT COUNT(*) FROM applications WHERE drive_id=d.id) AS applicants
   FROM drives d JOIN companies c ON c.id=d.company_id
   WHERE d.status != 'closed'
   ORDER BY d.drive_date ASC LIMIT 5"
)->fetch_all(MYSQLI_ASSOC);

function timeago($dt){
  $diff=time()-strtotime($dt);
  if($diff<60) return $diff.'s ago';
  if($diff<3600) return floor($diff/60).'m ago';
  if($diff<86400) return floor($diff/3600).'h ago';
  return floor($diff/86400).'d ago';
}
$active_nav='dashboard';
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard — Placement Portal</title><link rel="stylesheet" href="../assets/css/main.css">
<style>
body{display:flex;min-height:100vh;font-family:var(--font-body);background:var(--bg);color:var(--text);}
.main{flex:1;overflow-y:auto;min-width:0;}
.topbar{padding:20px 32px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;background:rgba(12,15,26,.95);backdrop-filter:blur(12px);z-index:10;}
.topbar-title{font-family:var(--font-head);font-size:22px;font-weight:800;color:#fff;}
.topbar-date{font-family:var(--font-mono);font-size:11px;color:#334155;letter-spacing:1px;}
.content{padding:28px 32px;}
.stats-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:28px;}
.stat-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:18px 20px;position:relative;overflow:hidden;transition:border-color .2s,transform .2s;}
.stat-card:hover{border-color:rgba(255,255,255,.12);transform:translateY(-2px);}
.stat-card::before{content:'';position:absolute;inset:0;background:linear-gradient(135deg,var(--sc,#3b82f6) 0%,transparent 55%);opacity:.06;pointer-events:none;}
.stat-label{font-family:var(--font-mono);font-size:9.5px;letter-spacing:2px;text-transform:uppercase;color:#334155;margin-bottom:10px;}
.stat-value{font-family:var(--font-head);font-size:30px;font-weight:800;color:#fff;line-height:1;}
.stat-icon{position:absolute;top:14px;right:16px;font-size:20px;opacity:.12;}
.quick-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:28px;}
.quick-btn{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:18px;text-align:center;text-decoration:none;color:var(--text);transition:all .2s;display:flex;flex-direction:column;align-items:center;gap:8px;}
.quick-btn:hover{border-color:rgba(139,92,246,.4);background:rgba(139,92,246,.06);transform:translateY(-2px);}
.quick-icon{font-size:28px;}
.quick-label{font-family:var(--font-head);font-size:13px;font-weight:700;color:#e2e8f0;}
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:20px;}
.panel{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;}
.panel-head{padding:14px 20px;border-bottom:1px solid var(--border);font-family:var(--font-head);font-size:14px;font-weight:700;color:#fff;}
.activity-item{display:flex;align-items:center;gap:12px;padding:11px 20px;border-bottom:1px solid rgba(255,255,255,.04);font-size:13px;}
.activity-item:last-child{border-bottom:none;}
.activity-dot{width:7px;height:7px;border-radius:50%;background:var(--accent);flex-shrink:0;}
.activity-text{flex:1;color:#94a3b8;}
.activity-text strong{color:#e2e8f0;}
.activity-time{font-family:var(--font-mono);font-size:10px;color:#334155;letter-spacing:.5px;}
table{width:100%;border-collapse:collapse;}
thead th{padding:10px 16px;font-family:var(--font-mono);font-size:9px;letter-spacing:2px;text-transform:uppercase;color:#334155;text-align:left;border-bottom:1px solid var(--border);}
tbody td{padding:11px 16px;font-size:13px;border-bottom:1px solid rgba(255,255,255,.04);}
tbody tr:last-child td{border-bottom:none;}
tbody tr:hover td{background:rgba(255,255,255,.025);}
.empty{text-align:center;padding:30px;color:#334155;font-size:13px;}
@media(max-width:1100px){.stats-grid{grid-template-columns:repeat(3,1fr)}.quick-grid{grid-template-columns:repeat(2,1fr)}.two-col{grid-template-columns:1fr}}
.stats-grid{grid-template-columns:1fr 1fr}}
</style></head><body>
<?php include '_sidebar.php'; ?>
<main class="main">
  <div class="topbar">
    <button class="hamburger" id="hamburger" aria-label="Toggle menu" ><span></span><span></span><span></span></button>
    <div class="topbar-title">Dashboard</div>
    <div class="topbar-date"><?=date('D, d M Y')?></div>
  </div>
  <div class="content">
    <?php show_flash(); ?>
    <div class="stats-grid">
      <div class="stat-card" style="--sc:#3b82f6"><div class="stat-label">Students</div><div class="stat-value"><?=$s_students?></div><div class="stat-icon">👥</div></div>
      <div class="stat-card" style="--sc:#10b981"><div class="stat-label">Companies</div><div class="stat-value"><?=$s_companies?></div><div class="stat-icon">🏢</div></div>
      <div class="stat-card" style="--sc:#f59e0b"><div class="stat-label">Active Drives</div><div class="stat-value"><?=$s_active?></div><div class="stat-icon">📅</div></div>
      <div class="stat-card" style="--sc:#8b5cf6"><div class="stat-label">Placed</div><div class="stat-value"><?=$s_placed?></div><div class="stat-icon">🎉</div></div>
      <div class="stat-card" style="--sc:#06b6d4"><div class="stat-label">Placement %</div><div class="stat-value"><?=$placement_pct?>%</div><div class="stat-icon">📈</div></div>
    </div>
    <div class="quick-grid">
      <a href="companies.php?action=add" class="quick-btn"><span class="quick-icon">🏢</span><span class="quick-label">Add Company</span></a>
      <a href="drives.php?action=add"    class="quick-btn"><span class="quick-icon">📅</span><span class="quick-label">Add Drive</span></a>
      <a href="report.php"               class="quick-btn"><span class="quick-icon">📊</span><span class="quick-label">View Report</span></a>
      <a href="students.php"             class="quick-btn"><span class="quick-icon">👥</span><span class="quick-label">Manage Students</span></a>
    </div>
    <div class="two-col">
      <div class="panel">
        <div class="panel-head">Recent Activity</div>
        <?php if(empty($activity)):?><div class="empty">No applications yet.</div>
        <?php else: foreach($activity as $a):?>
        <div class="activity-item">
          <div class="activity-dot"></div>
          <div class="activity-text"><strong><?=htmlspecialchars($a['student'],ENT_QUOTES,'UTF-8')?></strong> applied to <?=htmlspecialchars($a['company'],ENT_QUOTES,'UTF-8')?></div>
          <div class="activity-time"><?=timeago($a['applied_at'])?></div>
        </div>
        <?php endforeach; endif;?>
      </div>
      <div class="panel">
        <div class="panel-head">Upcoming Drives</div>
        <?php if(empty($upcoming)):?><div class="empty">No upcoming drives.</div>
        <?php else:?>
        <table><thead><tr><th>Company</th><th>Date</th><th>Applicants</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach($upcoming as $d):?>
        <tr>
          <td><?=htmlspecialchars($d['company'],ENT_QUOTES,'UTF-8')?><br><span style="font-size:11px;color:#475569"><?=htmlspecialchars($d['job_role'],ENT_QUOTES,'UTF-8')?></span></td>
          <td style="font-family:var(--font-mono);font-size:12px;color:#64748b"><?=date('d M',strtotime($d['drive_date']))?></td>
          <td style="font-family:var(--font-mono);font-size:13px"><?=$d['applicants']?></td>
          <td><span class="pill pill-<?=$d['status']?>"><?=ucfirst($d['status'])?></span></td>
        </tr>
        <?php endforeach;?>
        </tbody></table>
        <?php endif;?>
      </div>
    </div>
  </div>
</main>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<script src="../assets/js/main.js"></script>
</body></html>