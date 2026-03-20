<?php
/**
 * Placement Portal — TPO Dashboard (Phase 5 full)
 * File : tpo/dashboard.php
 * Spec : Dept filter, 4 stat cards, doughnut chart, bar chart, sortable student table
 */
require_once '../auth_guard.php'; auth_guard('tpo');
require_once '../db.php'; require_once '../flash.php';

// Default department = TPO's own dept; "ALL" = all departments
$stmt = $conn->prepare("SELECT department FROM users WHERE id=?");
$stmt->bind_param('i',(int)$_SESSION['user_id']);$stmt->execute();
$tpo_row = $stmt->get_result()->fetch_assoc();$stmt->close();
$tpo_dept = $tpo_row['department'] ?? '';

$selected_dept = isset($_GET['dept']) ? trim($_GET['dept']) : $tpo_dept;

// All distinct departments (for filter dropdown)
$all_depts = $conn->query(
  "SELECT DISTINCT department FROM users WHERE role='student' AND department IS NOT NULL AND department!='' ORDER BY department"
)->fetch_all(MYSQLI_ASSOC);

// ── Stat queries ───────────────────────────────────────
// Build dept WHERE clause
if ($selected_dept && $selected_dept !== 'ALL') {
    $dept_cond = "AND u.department='" . $conn->real_escape_string($selected_dept) . "'";
    $dept_cond2 = "WHERE u.department='" . $conn->real_escape_string($selected_dept) . "'";
} else {
    $dept_cond  = '';
    $dept_cond2 = '';
}

// Total students in dept
$total_students = (int)$conn->query(
  "SELECT COUNT(*) AS c FROM users u WHERE u.role='student' $dept_cond"
)->fetch_assoc()['c'];

// Students who applied to ≥1 drive
$applied_students = (int)$conn->query(
  "SELECT COUNT(DISTINCT a.student_id) AS c
   FROM applications a JOIN users u ON u.id=a.student_id
   WHERE 1=1 $dept_cond"
)->fetch_assoc()['c'];

// Placed students
$placed_students = (int)$conn->query(
  "SELECT COUNT(DISTINCT a.student_id) AS c
   FROM applications a JOIN users u ON u.id=a.student_id
   WHERE a.status='placed' $dept_cond"
)->fetch_assoc()['c'];

$not_applied = $total_students - $applied_students;

// ── Chart 1: Placed vs Not Placed ─────────────────────
$not_placed = $total_students - $placed_students;

// ── Chart 2: Applications per company (filtered by dept) ─
$co_stats_raw = $conn->query(
  "SELECT c.name AS company, COUNT(a.id) AS cnt
   FROM applications a
   JOIN users u ON u.id=a.student_id
   JOIN drives d ON d.id=a.drive_id
   JOIN companies c ON c.id=d.company_id
   WHERE 1=1 $dept_cond
   GROUP BY c.id ORDER BY cnt DESC LIMIT 10"
)->fetch_all(MYSQLI_ASSOC);

$chart_labels = json_encode(array_column($co_stats_raw, 'company'));
$chart_data   = json_encode(array_column($co_stats_raw, 'cnt'));

// ── Students table ─────────────────────────────────────
$students = $conn->query(
  "SELECT u.name, s.reg_no, s.cgpa, s.backlogs,
          COUNT(a.id) AS app_count,
          SUM(a.status='placed') AS is_placed
   FROM users u
   JOIN students s ON s.user_id=u.id
   LEFT JOIN applications a ON a.student_id=u.id
   WHERE u.role='student' $dept_cond
   GROUP BY u.id ORDER BY u.name ASC"
)->fetch_all(MYSQLI_ASSOC);

$active_nav = 'dashboard';
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>TPO Dashboard — Placement Portal</title>
<link rel="stylesheet" href="../assets/css/main.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
body{display:flex;min-height:100vh;font-family:var(--font-body);background:var(--bg);color:var(--text);}
.main{flex:1;overflow-y:auto;min-width:0;}
.topbar{padding:20px 32px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:12px;position:sticky;top:0;background:rgba(12,15,26,.95);backdrop-filter:blur(12px);z-index:10;}
.topbar-title{font-family:var(--font-head);font-size:22px;font-weight:800;color:#fff;flex:1;}
.topbar-date{font-family:var(--font-mono);font-size:11px;color:#334155;letter-spacing:1px;}
.content{padding:28px 32px;}
/* Dept filter */
.dept-bar{display:flex;align-items:center;gap:12px;margin-bottom:24px;flex-wrap:wrap;}
.dept-label{font-family:var(--font-mono);font-size:11px;color:#334155;letter-spacing:1px;text-transform:uppercase;}
.dept-select{background:var(--surface);border:1px solid var(--border);border-radius:9px;padding:8px 14px;font-family:var(--font-mono);font-size:12px;color:var(--text);outline:none;appearance:none;cursor:pointer;transition:border-color .2s;}
.dept-select:focus{border-color:var(--green);}
.dept-chip{font-family:var(--font-mono);font-size:10px;padding:4px 12px;background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.25);color:#34d399;border-radius:20px;letter-spacing:.5px;}
/* Stat grid */
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:28px;}
.stat-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:18px 20px;position:relative;overflow:hidden;transition:border-color .2s,transform .2s;}
.stat-card:hover{border-color:rgba(255,255,255,.12);transform:translateY(-2px);}
.stat-card::before{content:'';position:absolute;inset:0;background:linear-gradient(135deg,var(--sc,#10b981) 0%,transparent 55%);opacity:.06;pointer-events:none;}
.stat-label{font-family:var(--font-mono);font-size:9.5px;letter-spacing:2px;text-transform:uppercase;color:#334155;margin-bottom:10px;}
.stat-value{font-family:var(--font-head);font-size:32px;font-weight:800;color:#fff;line-height:1;}
.stat-sub{font-size:11.5px;color:#475569;margin-top:5px;}
.stat-icon{position:absolute;top:14px;right:16px;font-size:22px;opacity:.12;}
/* Charts row */
.charts-row{display:grid;grid-template-columns:280px 1fr;gap:20px;margin-bottom:28px;}
.chart-panel{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:20px;}
.chart-title{font-family:var(--font-head);font-size:14px;font-weight:700;color:#fff;margin-bottom:16px;}
.chart-wrap{position:relative;height:220px;}
/* Table */
.section-title{font-family:var(--font-head);font-size:16px;font-weight:700;color:#fff;margin-bottom:14px;}
.table-wrap{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;}
.table-scroll{overflow-x:auto;}
table{width:100%;border-collapse:collapse;min-width:600px;}
thead th{padding:11px 14px;font-family:var(--font-mono);font-size:9px;letter-spacing:2px;text-transform:uppercase;color:#334155;text-align:left;border-bottom:1px solid var(--border);background:rgba(255,255,255,.02);cursor:pointer;user-select:none;white-space:nowrap;}
thead th:hover{color:#64748b;}
thead th.sort-asc::after{content:' ↑';}
thead th.sort-desc::after{content:' ↓';}
tbody td{padding:12px 14px;font-size:13px;border-bottom:1px solid rgba(255,255,255,.04);vertical-align:middle;}
tbody tr:last-child td{border-bottom:none;}
tbody tr:hover td{background:rgba(255,255,255,.025);}
.td-mono{font-family:var(--font-mono);font-size:11.5px;color:#64748b;}
.empty{text-align:center;padding:60px;color:#334155;font-size:13.5px;}
/* Responsive */
@media(max-width:900px){.stats-grid{grid-template-columns:repeat(2,1fr)}.charts-row{grid-template-columns:1fr}}
.stats-grid{grid-template-columns:1fr 1fr}}
</style></head><body>
<?php include '_sidebar.php'; ?>
<main class="main">
  <div class="topbar">
    <button class="hamburger" id="hamburger" aria-label="Toggle menu" ><span></span><span></span><span></span></button>
    <div class="topbar-title">TPO Dashboard</div>
    <div class="topbar-date"><?=date('D, d M Y')?></div>
  </div>
  <div class="content">
    <?php show_flash(); ?>

    <!-- Department filter -->
    <div class="dept-bar">
      <span class="dept-label">Department:</span>
      <form method="GET" style="display:contents">
        <select class="dept-select" name="dept" onchange="this.form.submit()">
          <option value="ALL" <?=$selected_dept==='ALL'||!$selected_dept?'selected':''?>>All Departments</option>
          <?php foreach($all_depts as $d):?>
          <option value="<?=htmlspecialchars($d['department'],ENT_QUOTES,'UTF-8')?>"
            <?=$selected_dept===$d['department']?'selected':''?>>
            <?=htmlspecialchars($d['department'],ENT_QUOTES,'UTF-8')?>
          </option>
          <?php endforeach;?>
        </select>
      </form>
      <?php if($selected_dept && $selected_dept!=='ALL'):?>
      <span class="dept-chip"><?=htmlspecialchars($selected_dept,ENT_QUOTES,'UTF-8')?></span>
      <?php endif;?>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
      <div class="stat-card" style="--sc:#10b981"><div class="stat-label">Total Students</div><div class="stat-value"><?=$total_students?></div><div class="stat-icon">👥</div></div>
      <div class="stat-card" style="--sc:#3b82f6"><div class="stat-label">Applied to Drive</div><div class="stat-value"><?=$applied_students?></div><div class="stat-sub">of <?=$total_students?></div><div class="stat-icon">📋</div></div>
      <div class="stat-card" style="--sc:#8b5cf6"><div class="stat-label">Placed</div><div class="stat-value"><?=$placed_students?></div><div class="stat-sub"><?=$total_students>0?round($placed_students/$total_students*100,1):0?>%</div><div class="stat-icon">🎉</div></div>
      <div class="stat-card" style="--sc:#f59e0b"><div class="stat-label">Not Applied</div><div class="stat-value"><?=$not_applied?></div><div class="stat-sub">Students</div><div class="stat-icon">🔍</div></div>
    </div>

    <!-- Charts -->
    <div class="charts-row">
      <div class="chart-panel">
        <div class="chart-title">Placement Status</div>
        <div class="chart-wrap">
          <canvas id="doughnutChart"></canvas>
        </div>
        <div style="display:flex;gap:16px;justify-content:center;margin-top:12px;font-family:var(--font-mono);font-size:10px;">
          <span style="color:#10b981">● Placed (<?=$placed_students?>)</span>
          <span style="color:#334155">● Not Placed (<?=$not_placed?>)</span>
        </div>
      </div>
      <div class="chart-panel">
        <div class="chart-title">Applications per Company</div>
        <div class="chart-wrap">
          <canvas id="barChart"></canvas>
        </div>
      </div>
    </div>

    <!-- Students table -->
    <div class="section-title">
      Students <?=$selected_dept&&$selected_dept!=='ALL'?' — '.htmlspecialchars($selected_dept,ENT_QUOTES,'UTF-8'):'(All Departments)'?>
    </div>
    <div class="table-wrap"><div class="table-scroll">
    <?php if(empty($students)):?>
    <div class="empty">👥 No students found<?=$selected_dept&&$selected_dept!=='ALL'?' in this department.':'.';?></div>
    <?php else:?>
    <table id="stuTable">
      <thead>
        <tr>
          <th onclick="sortTable(0)">Name</th>
          <th onclick="sortTable(1)">Reg No</th>
          <th onclick="sortTable(2)">CGPA</th>
          <th onclick="sortTable(3)">Backlogs</th>
          <th onclick="sortTable(4)">Applications</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach($students as $s):?>
      <tr>
        <td style="font-weight:600;color:#e2e8f0"><?=htmlspecialchars($s['name'],ENT_QUOTES,'UTF-8')?></td>
        <td class="td-mono"><?=htmlspecialchars($s['reg_no'],ENT_QUOTES,'UTF-8')?></td>
        <td class="td-mono"><?=number_format($s['cgpa'],2)?></td>
        <td class="td-mono"><?=$s['backlogs']?></td>
        <td class="td-mono"><?=$s['app_count']?></td>
        <td><?=$s['is_placed']>0?'<span class="pill pill-placed">✓ Placed</span>':'<span class="pill pill-applied">In Progress</span>'?></td>
      </tr>
      <?php endforeach;?>
      </tbody>
    </table>
    <?php endif;?>
    </div></div>
  </div>
</main>

<script>
// ── Doughnut Chart ──────────────────────────────────────
const dCtx = document.getElementById('doughnutChart');
if (dCtx) {
  new Chart(dCtx, {
    type: 'doughnut',
    data: {
      labels: ['Placed', 'Not Placed'],
      datasets: [{
        data: [<?=$placed_students?>, <?=$not_placed?>],
        backgroundColor: ['#10b981','#1e293b'],
        borderColor:     ['#10b981','#334155'],
        borderWidth: 2,
        hoverOffset: 6
      }]
    },
    options: {
      maintainAspectRatio: false,
      cutout: '68%',
      plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: ctx => ` ${ctx.label}: ${ctx.parsed}` } }
      }
    }
  });
}

// ── Bar Chart ───────────────────────────────────────────
const bCtx = document.getElementById('barChart');
if (bCtx) {
  const labels = <?=$chart_labels?>;
  const data   = <?=$chart_data?>;
  new Chart(bCtx, {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        label: 'Applications',
        data,
        backgroundColor: 'rgba(59,130,246,0.6)',
        borderColor:     '#3b82f6',
        borderWidth: 1,
        borderRadius: 6
      }]
    },
    options: {
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { ticks: { color:'#475569', font:{family:'JetBrains Mono',size:10} }, grid:{color:'rgba(255,255,255,0.04)'} },
        y: { ticks: { color:'#475569', font:{family:'JetBrains Mono',size:10}, stepSize:1 }, grid:{color:'rgba(255,255,255,0.04)'}, beginAtZero:true }
      }
    }
  });
}

// ── Sortable Table ──────────────────────────────────────
let sortDir = {};
function sortTable(col) {
  const table  = document.getElementById('stuTable');
  const ths    = table.querySelectorAll('thead th');
  const tbody  = table.querySelector('tbody');
  const rows   = [...tbody.querySelectorAll('tr')];
  const asc    = !sortDir[col];
  sortDir      = {}; sortDir[col] = asc;
  ths.forEach((th,i) => { th.classList.remove('sort-asc','sort-desc'); if(i===col) th.classList.add(asc?'sort-asc':'sort-desc'); });
  rows.sort((a,b) => {
    const va = a.cells[col].textContent.trim();
    const vb = b.cells[col].textContent.trim();
    const na = parseFloat(va), nb = parseFloat(vb);
    const cmp = (!isNaN(na)&&!isNaN(nb)) ? na-nb : va.localeCompare(vb);
    return asc ? cmp : -cmp;
  });
  rows.forEach(r => tbody.appendChild(r));
}
</script>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<script src="../assets/js/main.js"></script>
</body></html>