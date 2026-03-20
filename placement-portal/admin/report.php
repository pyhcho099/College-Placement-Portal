<?php
require_once '../auth_guard.php'; auth_guard('admin');
require_once '../db.php'; require_once '../flash.php';

$total_students = (int)$conn->query("SELECT COUNT(*) AS c FROM users WHERE role='student'")->fetch_assoc()['c'];
$total_placed   = (int)$conn->query("SELECT COUNT(*) AS c FROM applications WHERE status='placed'")->fetch_assoc()['c'];
$total_companies= (int)$conn->query("SELECT COUNT(*) AS c FROM companies")->fetch_assoc()['c'];
$pct = $total_students>0 ? round(($total_placed/$total_students)*100,1) : 0;

// All departments
$depts_raw = $conn->query("SELECT DISTINCT department FROM users WHERE role='student' ORDER BY department")->fetch_all(MYSQLI_ASSOC);
$depts = array_column($depts_raw, 'department');

// All placed students (with company/drive info)
$placed = $conn->query(
  "SELECT u.name,u.department,s.reg_no,s.cgpa,
          c.name AS company,c.job_role,c.package_lpa,d.drive_date
   FROM applications a
   JOIN users u ON u.id=a.student_id
   JOIN students s ON s.user_id=a.student_id
   JOIN drives d ON d.id=a.drive_id
   JOIN companies c ON c.id=d.company_id
   WHERE a.status='placed'
   ORDER BY c.name,u.name"
)->fetch_all(MYSQLI_ASSOC);

// Company-wise placement count
$company_stats = $conn->query(
  "SELECT c.name,c.job_role,c.package_lpa,COUNT(a.id) AS count
   FROM applications a
   JOIN drives d ON d.id=a.drive_id
   JOIN companies c ON c.id=d.company_id
   WHERE a.status='placed'
   GROUP BY c.id ORDER BY count DESC"
)->fetch_all(MYSQLI_ASSOC);

$active_nav='report';
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Placement Report — Placement Portal</title><link rel="stylesheet" href="../assets/css/main.css">
<style>
body{display:flex;min-height:100vh;font-family:var(--font-body);background:var(--bg);color:var(--text);}
.main{flex:1;overflow-y:auto;min-width:0;}
.topbar{padding:20px 32px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;background:rgba(12,15,26,.95);backdrop-filter:blur(12px);z-index:10;}
.topbar-title{font-family:var(--font-head);font-size:22px;font-weight:800;color:#fff;}
.btn-print{padding:9px 18px;background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.3);border-radius:9px;color:#34d399;font-family:var(--font-head);font-size:13px;font-weight:700;cursor:pointer;transition:all .2s;}
.btn-print:hover{background:rgba(16,185,129,.22);}
.content{padding:28px 32px;}
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:24px;}
.stat-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:16px 20px;position:relative;overflow:hidden;}
.stat-card::before{content:'';position:absolute;inset:0;background:linear-gradient(135deg,var(--sc,#3b82f6),transparent 55%);opacity:.06;}
.stat-label{font-family:var(--font-mono);font-size:9.5px;letter-spacing:2px;text-transform:uppercase;color:#334155;margin-bottom:8px;}
.stat-value{font-family:var(--font-head);font-size:30px;font-weight:800;color:#fff;}
/* Filter bar */
.filter-bar{display:flex;align-items:center;gap:12px;margin-bottom:16px;}
.filter-sel{background:var(--surface);border:1px solid var(--border);border-radius:8px;padding:8px 14px;font-family:var(--font-mono);font-size:12px;color:var(--text);outline:none;appearance:none;}
.filter-label{font-family:var(--font-mono);font-size:11px;color:#334155;letter-spacing:1px;}
/* Tables */
.section-title{font-family:var(--font-head);font-size:16px;font-weight:700;color:#fff;margin-bottom:14px;}
.table-wrap{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;margin-bottom:28px;}
.table-scroll{overflow-x:auto;}
table{width:100%;border-collapse:collapse;min-width:700px;}
thead th{padding:11px 14px;font-family:var(--font-mono);font-size:9px;letter-spacing:2px;text-transform:uppercase;color:#334155;text-align:left;border-bottom:1px solid var(--border);background:rgba(255,255,255,.02);}
tbody td{padding:12px 14px;font-size:13px;border-bottom:1px solid rgba(255,255,255,.04);}
tbody tr:last-child td{border-bottom:none;}
.td-mono{font-family:var(--font-mono);font-size:12px;color:#64748b;}
.empty{text-align:center;padding:40px;color:#334155;font-size:13.5px;}
/* Print */
@media print{
  .sidebar,.topbar,.btn-print,.filter-bar{display:none!important}
  body{background:#fff!important;color:#000!important;display:block!important}
  .main{color:#000!important}
  .stat-card{background:#f5f5f5!important;border:1px solid #ccc!important;color:#000!important}
  .stat-label,.stat-value,.section-title{color:#000!important}
  .table-wrap{border:1px solid #ccc!important;background:#fff!important}
  thead th,tbody td{color:#000!important;border-color:#ddd!important}
  .stat-card::before{display:none}
}
@media(max-width:900px){.stats-grid{grid-template-columns:repeat(2,1fr)}}
}
</style></head><body>
<?php include '_sidebar.php'; ?>
<main class="main">
  <div class="topbar">
    <button class="hamburger" id="hamburger" aria-label="Toggle menu" ><span></span><span></span><span></span></button>
    <div class="topbar-title">Placement Report</div>
    <button class="btn-print" onclick="window.print()">🖨 Print Report</button>
  </div>
  <div class="content">
    <?php show_flash(); ?>
    <div class="stats-grid">
      <div class="stat-card" style="--sc:#3b82f6"><div class="stat-label">Total Students</div><div class="stat-value"><?=$total_students?></div></div>
      <div class="stat-card" style="--sc:#10b981"><div class="stat-label">Total Placed</div><div class="stat-value"><?=$total_placed?></div></div>
      <div class="stat-card" style="--sc:#8b5cf6"><div class="stat-label">Placement %</div><div class="stat-value"><?=$pct?>%</div></div>
      <div class="stat-card" style="--sc:#f59e0b"><div class="stat-label">Companies</div><div class="stat-value"><?=$total_companies?></div></div>
    </div>

    <div class="filter-bar">
      <span class="filter-label">Filter by Department:</span>
      <select class="filter-sel" id="deptFilter" onchange="filterByDept()">
        <option value="">All Departments</option>
        <?php foreach($depts as $dep):?>
        <option value="<?=htmlspecialchars($dep,ENT_QUOTES,'UTF-8')?>"><?=htmlspecialchars($dep,ENT_QUOTES,'UTF-8')?></option>
        <?php endforeach;?>
      </select>
    </div>

    <div class="section-title">Placed Students</div>
    <div class="table-wrap"><div class="table-scroll">
    <?php if(empty($placed)):?>
    <div class="empty">🎓 No placements recorded yet.</div>
    <?php else:?>
    <table id="placedTable">
      <thead><tr><th>#</th><th>Name</th><th>Reg No</th><th>Department</th><th>CGPA</th><th>Company</th><th>Role</th><th>Package (LPA)</th><th>Drive Date</th></tr></thead>
      <tbody>
      <?php $i=1; foreach($placed as $p):?>
      <tr data-dept="<?=htmlspecialchars($p['department'],ENT_QUOTES,'UTF-8')?>">
        <td class="td-mono"><?=$i++?></td>
        <td style="font-weight:600;color:#e2e8f0"><?=htmlspecialchars($p['name'],ENT_QUOTES,'UTF-8')?></td>
        <td class="td-mono"><?=htmlspecialchars($p['reg_no'],ENT_QUOTES,'UTF-8')?></td>
        <td style="color:#64748b;font-size:12px"><?=htmlspecialchars($p['department'],ENT_QUOTES,'UTF-8')?></td>
        <td class="td-mono"><?=number_format($p['cgpa'],2)?></td>
        <td style="color:#e2e8f0"><?=htmlspecialchars($p['company'],ENT_QUOTES,'UTF-8')?></td>
        <td style="color:#64748b;font-size:12px"><?=htmlspecialchars($p['job_role'],ENT_QUOTES,'UTF-8')?></td>
        <td class="td-mono" style="color:#fbbf24">₹<?=number_format($p['package_lpa'],2)?></td>
        <td class="td-mono"><?=date('d M Y',strtotime($p['drive_date']))?></td>
      </tr>
      <?php endforeach;?>
      </tbody>
    </table>
    <?php endif;?>
    </div></div>

    <div class="section-title">Company-wise Summary</div>
    <div class="table-wrap"><div class="table-scroll">
    <?php if(empty($company_stats)):?>
    <div class="empty">No data.</div>
    <?php else:?>
    <table>
      <thead><tr><th>Company</th><th>Role</th><th>Package (LPA)</th><th>Students Placed</th></tr></thead>
      <tbody>
      <?php foreach($company_stats as $cs):?>
      <tr>
        <td style="font-weight:600;color:#e2e8f0"><?=htmlspecialchars($cs['name'],ENT_QUOTES,'UTF-8')?></td>
        <td style="color:#64748b;font-size:12px"><?=htmlspecialchars($cs['job_role'],ENT_QUOTES,'UTF-8')?></td>
        <td class="td-mono" style="color:#fbbf24">₹<?=number_format($cs['package_lpa'],2)?></td>
        <td class="td-mono" style="font-size:16px;font-weight:700"><?=$cs['count']?></td>
      </tr>
      <?php endforeach;?>
      </tbody>
    </table>
    <?php endif;?>
    </div></div>
  </div>
</main>
<script>
function filterByDept(){
  const dept=document.getElementById('deptFilter').value;
  document.querySelectorAll('#placedTable tbody tr').forEach(row=>{
    row.style.display=!dept||row.dataset.dept===dept?'':'none';
  });
}
</script>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<script src="../assets/js/main.js"></script>
</body></html>