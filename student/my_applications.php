<?php
require_once '../auth_guard.php'; auth_guard('student');
require_once '../db.php'; require_once '../flash.php';
$uid=(int)$_SESSION['user_id'];
$stmt=$conn->prepare("SELECT a.id,a.status,a.applied_at,a.drive_id,c.name AS company,c.job_role,c.package_lpa,c.logo_path FROM applications a JOIN drives d ON d.id=a.drive_id JOIN companies c ON c.id=d.company_id WHERE a.student_id=? ORDER BY a.applied_at DESC");
$stmt->bind_param('i',$uid);$stmt->execute();$apps=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
// Fetch rounds + results for all applications
$round_data=[];
foreach($apps as $app){
  $stmt=$conn->prepare("SELECT r.round_name,r.round_date,r.round_order,COALESCE(res.status,'pending') AS result FROM rounds r LEFT JOIN results res ON res.round_id=r.id AND res.application_id=? WHERE r.drive_id=? ORDER BY r.round_order ASC");
  $stmt->bind_param('ii',$app['id'],$app['drive_id']);$stmt->execute();$round_data[$app['id']]=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
}
$active_nav='applications';
?><!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Applications — Placement Portal</title><link rel="stylesheet" href="../assets/css/main.css">
<style>
body{display:flex;min-height:100vh;font-family:var(--font-body);background:var(--bg);color:var(--text);}
.main{flex:1;overflow-y:auto;min-width:0;}
.topbar{padding:20px 32px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;background:rgba(12,15,26,.95);backdrop-filter:blur(12px);z-index:10;}
.topbar-title{font-family:var(--font-head);font-size:22px;font-weight:800;color:#fff;}
.topbar-meta{font-family:var(--font-mono);font-size:11px;color:#334155;}
.content{padding:28px 32px;}
.table-wrap{background:var(--surface);border:1px solid var(--border);border-radius:16px;overflow:hidden;}
table{width:100%;border-collapse:collapse;}
thead th{padding:12px 16px;font-family:var(--font-mono);font-size:9.5px;letter-spacing:2px;text-transform:uppercase;color:#334155;text-align:left;border-bottom:1px solid var(--border);background:rgba(255,255,255,.02);}
tbody td{padding:14px 16px;font-size:13.5px;border-bottom:1px solid rgba(255,255,255,.04);vertical-align:middle;}
tbody tr:last-child td{border-bottom:none;}
tbody tr:hover>td{background:rgba(255,255,255,.025);}
.td-co{font-weight:600;color:#e2e8f0;}
.td-role{color:#64748b;font-size:12.5px;}
.td-pkg{font-family:var(--font-mono);font-size:12px;color:#fbbf24;}
.td-date{font-family:var(--font-mono);font-size:12px;color:#475569;}
.btn-rounds{font-family:var(--font-mono);font-size:10px;letter-spacing:1px;text-transform:uppercase;padding:5px 12px;background:rgba(59,130,246,.1);border:1px solid rgba(59,130,246,.25);color:var(--accent);border-radius:6px;cursor:pointer;transition:all .15s;}
.btn-rounds:hover{background:rgba(59,130,246,.2);}
/* Rounds accordion row */
.rounds-row{display:none;background:rgba(255,255,255,.02);}
.rounds-row.open{display:table-row;}
.rounds-inner{padding:16px 20px;}
.rounds-title{font-family:var(--font-mono);font-size:9.5px;letter-spacing:2px;text-transform:uppercase;color:#334155;margin-bottom:12px;}
.rounds-table{width:100%;border-collapse:collapse;font-size:12.5px;}
.rounds-table th{padding:7px 12px;font-family:var(--font-mono);font-size:9px;letter-spacing:1.5px;text-transform:uppercase;color:#334155;text-align:left;border-bottom:1px solid rgba(255,255,255,.06);}
.rounds-table td{padding:9px 12px;border-bottom:1px solid rgba(255,255,255,.04);color:#94a3b8;}
.rounds-table tr:last-child td{border-bottom:none;}
.no-rounds{color:#334155;font-style:italic;font-size:13px;padding:8px 0;}
.empty{text-align:center;padding:60px 20px;color:#334155;}
table{font-size:12px}thead th:nth-child(3),tbody td:nth-child(3){display:none}}
</style></head><body>
<?php include '_sidebar.php'; ?>
<main class="main">
  <div class="topbar">
    <button class="hamburger" id="hamburger" aria-label="Toggle menu" ><span></span><span></span><span></span></button>
    <div class="topbar-title">My Applications</div>
    <div class="topbar-meta"><?=count($apps)?> application<?=count($apps)!=1?'s':''?></div>
  </div>
  <div class="content">
    <?php show_flash(); ?>
    <?php if(empty($apps)):?>
    <div class="empty" style="background:var(--surface);border:1px solid var(--border);border-radius:16px">
      <div style="font-size:40px;margin-bottom:12px;opacity:.4">📭</div>
      <div style="font-size:15px;font-weight:600;color:#475569;margin-bottom:8px">No applications yet</div>
      <a href="drives.php" style="color:var(--accent);font-size:13px">Browse Drives →</a>
    </div>
    <?php else:?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Company</th><th>Role</th><th>Package</th><th>Applied On</th><th>Status</th><th>Rounds</th></tr></thead>
        <tbody>
        <?php foreach($apps as $app):
          $ini=strtoupper(substr($app['company'],0,1));
          $rounds=$round_data[$app['id']]??[];
        ?>
        <tr>
          <td><div style="display:flex;align-items:center;gap:10px">
            <div style="width:34px;height:34px;border-radius:8px;background:linear-gradient(135deg,#1e293b,#334155);display:flex;align-items:center;justify-content:center;font-family:var(--font-head);font-size:13px;font-weight:800;color:#fff;flex-shrink:0"><?=$ini?></div>
            <div><div class="td-co"><?=htmlspecialchars($app['company'],ENT_QUOTES,'UTF-8')?></div></div>
          </div></td>
          <td class="td-role"><?=htmlspecialchars($app['job_role'],ENT_QUOTES,'UTF-8')?></td>
          <td class="td-pkg">₹<?=number_format($app['package_lpa'],2)?> LPA</td>
          <td class="td-date"><?=date('d M Y',strtotime($app['applied_at']))?></td>
          <td><span class="pill pill-<?=$app['status']?>"><?=ucfirst($app['status'])?></span></td>
          <td><button class="btn-rounds" onclick="toggleRounds(<?=$app['id']?>)"><?=count($rounds)?> Round<?=count($rounds)!=1?'s':''?></button></td>
        </tr>
        <tr class="rounds-row" id="rounds-<?=$app['id']?>">
          <td colspan="6" style="padding:0">
            <div class="rounds-inner">
              <div class="rounds-title">Round Results</div>
              <?php if(empty($rounds)):?>
              <div class="no-rounds">Rounds not configured yet by admin.</div>
              <?php else:?>
              <table class="rounds-table">
                <thead><tr><th>#</th><th>Round Name</th><th>Date</th><th>Result</th></tr></thead>
                <tbody>
                <?php foreach($rounds as $r):?>
                <tr>
                  <td><?=$r['round_order']?></td>
                  <td><?=htmlspecialchars($r['round_name'],ENT_QUOTES,'UTF-8')?></td>
                  <td><?=$r['round_date']?date('d M Y',strtotime($r['round_date'])):'—'?></td>
                  <td>
                    <?php if($r['result']==='pending'):?>
                    <span style="color:#475569;font-size:12px;font-style:italic">⏳ Awaiting result</span>
                    <?php else:?><span class="pill pill-<?=$r['result']?>"><?=ucfirst($r['result'])?></span><?php endif;?>
                  </td>
                </tr>
                <?php endforeach;?>
                </tbody>
              </table>
              <?php endif;?>
            </div>
          </td>
        </tr>
        <?php endforeach;?>
        </tbody>
      </table>
    </div>
    <?php endif;?>
  </div>
</main>
<script>
function toggleRounds(id){
  const row=document.getElementById('rounds-'+id);
  row.classList.toggle('open');
}
</script>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<script src="../assets/js/main.js"></script>
</body></html>