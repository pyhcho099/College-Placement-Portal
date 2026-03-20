<?php
require_once '../auth_guard.php'; auth_guard('admin');
require_once '../db.php'; require_once '../flash.php';

$students = $conn->query(
  "SELECT u.id,u.name,u.email,u.department,u.created_at,
          s.reg_no,s.cgpa,s.backlogs,s.resume_path,
          COUNT(a.id) AS app_count,
          SUM(a.status='placed') AS placed
   FROM users u
   JOIN students s ON s.user_id=u.id
   LEFT JOIN applications a ON a.student_id=u.id
   WHERE u.role='student'
   GROUP BY u.id
   ORDER BY u.name ASC"
)->fetch_all(MYSQLI_ASSOC);

$active_nav='students';
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Students — Placement Portal</title><link rel="stylesheet" href="../assets/css/main.css">
<style>
body{display:flex;min-height:100vh;font-family:var(--font-body);background:var(--bg);color:var(--text);}
.main{flex:1;overflow-y:auto;min-width:0;}
.topbar{padding:20px 32px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;background:rgba(12,15,26,.95);backdrop-filter:blur(12px);z-index:10;}
.topbar-title{font-family:var(--font-head);font-size:22px;font-weight:800;color:#fff;}
.topbar-meta{font-family:var(--font-mono);font-size:11px;color:#334155;}
.content{padding:28px 32px;}
.search-bar{margin-bottom:16px;display:flex;gap:10px;}
.search-input{flex:1;background:var(--surface);border:1px solid var(--border);border-radius:10px;padding:10px 16px;font-family:var(--font-body);font-size:14px;color:var(--text);outline:none;transition:border-color .2s;}
.search-input:focus{border-color:var(--violet);}
.table-wrap{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;}
.table-scroll{overflow-x:auto;}
table{width:100%;border-collapse:collapse;min-width:800px;}
thead th{padding:11px 14px;font-family:var(--font-mono);font-size:9px;letter-spacing:2px;text-transform:uppercase;color:#334155;text-align:left;border-bottom:1px solid var(--border);background:rgba(255,255,255,.02);}
tbody td{padding:12px 14px;font-size:13px;border-bottom:1px solid rgba(255,255,255,.04);vertical-align:middle;}
tbody tr:last-child td{border-bottom:none;}
tbody tr:hover td{background:rgba(255,255,255,.025);}
.td-mono{font-family:var(--font-mono);font-size:11.5px;color:#64748b;}
.btn-sm{padding:4px 10px;border-radius:5px;font-family:var(--font-mono);font-size:10px;cursor:pointer;text-decoration:none;border:1px solid;}
.btn-resume{background:rgba(59,130,246,.1);border-color:rgba(59,130,246,.25);color:var(--accent);}
.empty{text-align:center;padding:60px;color:#334155;font-size:13.5px;}
}
</style></head><body>
<?php include '_sidebar.php'; ?>
<main class="main">
  <div class="topbar">
    <button class="hamburger" id="hamburger" aria-label="Toggle menu" ><span></span><span></span><span></span></button>
    <div class="topbar-title">Students</div>
    <div class="topbar-meta"><?=count($students)?> registered</div>
  </div>
  <div class="content">
    <?php show_flash(); ?>
    <div class="search-bar">
      <input type="text" class="search-input" id="search" placeholder="Search by name, reg no, department…" oninput="filterTable()">
    </div>
    <div class="table-wrap"><div class="table-scroll">
    <?php if(empty($students)):?>
    <div class="empty">👥 No students registered yet.</div>
    <?php else:?>
    <table id="stuTable">
      <thead><tr><th>Name</th><th>Reg No</th><th>Dept</th><th>CGPA</th><th>BL</th><th>Apps</th><th>Placed</th><th>Resume</th><th>Joined</th></tr></thead>
      <tbody>
      <?php foreach($students as $s):?>
      <tr>
        <td><div style="font-weight:600;color:#e2e8f0"><?=htmlspecialchars($s['name'],ENT_QUOTES,'UTF-8')?></div><div style="font-size:11px;color:#334155"><?=htmlspecialchars($s['email'],ENT_QUOTES,'UTF-8')?></div></td>
        <td class="td-mono"><?=htmlspecialchars($s['reg_no'],ENT_QUOTES,'UTF-8')?></td>
        <td style="color:#64748b;font-size:12px"><?=htmlspecialchars($s['department'],ENT_QUOTES,'UTF-8')?></td>
        <td class="td-mono"><?=number_format($s['cgpa'],2)?></td>
        <td class="td-mono"><?=$s['backlogs']?></td>
        <td class="td-mono"><?=$s['app_count']?></td>
        <td><?=$s['placed']>0?'<span class="pill pill-placed">✓ Placed</span>':'<span style="color:#334155;font-size:11px">—</span>'?></td>
        <td><?=$s['resume_path']?'<a href="../view_resume.php?uid='.$s['id'].'" target="_blank" class="btn-sm btn-resume">PDF</a>':'<span style="color:#334155;font-size:11px">None</span>'?></td>
        <td class="td-mono"><?=date('d M Y',strtotime($s['created_at']))?></td>
      </tr>
      <?php endforeach;?>
      </tbody>
    </table>
    <?php endif;?>
    </div></div>
  </div>
</main>
<script>
function filterTable(){
  const q=document.getElementById('search').value.toLowerCase();
  document.querySelectorAll('#stuTable tbody tr').forEach(row=>{
    row.style.display=row.textContent.toLowerCase().includes(q)?'':'none';
  });
}
</script>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<script src="../assets/js/main.js"></script>
</body></html>