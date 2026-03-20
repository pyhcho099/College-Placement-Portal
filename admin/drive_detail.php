<?php
require_once '../auth_guard.php'; auth_guard('admin');
require_once '../db.php'; require_once '../flash.php';

$drive_id = (int)($_GET['id'] ?? 0);
if(!$drive_id){ header('Location: drives.php'); exit; }

// Drive + company info
$stmt = $conn->prepare(
  "SELECT d.*,c.name AS company,c.job_role,c.package_lpa,c.logo_path
   FROM drives d JOIN companies c ON c.id=d.company_id WHERE d.id=?"
);
$stmt->bind_param('i',$drive_id);$stmt->execute();
$drive=$stmt->get_result()->fetch_assoc();$stmt->close();
if(!$drive){ header('Location: drives.php'); exit; }

// Applicants
$stmt = $conn->prepare(
  "SELECT a.id AS app_id,a.status AS app_status,a.applied_at,
          u.name,u.department,s.reg_no,s.cgpa,s.backlogs,s.resume_path
   FROM applications a
   JOIN users u ON u.id=a.student_id
   JOIN students s ON s.user_id=a.student_id
   WHERE a.drive_id=?
   ORDER BY a.applied_at ASC"
);
$stmt->bind_param('i',$drive_id);$stmt->execute();
$applicants=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();

// Rounds for this drive
$stmt=$conn->prepare("SELECT * FROM rounds WHERE drive_id=? ORDER BY round_order ASC");
$stmt->bind_param('i',$drive_id);$stmt->execute();
$rounds=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();

// Results keyed by [app_id][round_id]
$results=[];
if($rounds && $applicants){
  $stmt=$conn->prepare(
    "SELECT res.application_id,res.round_id,res.status
     FROM results res
     JOIN applications a ON a.id=res.application_id
     WHERE a.drive_id=?"
  );
  $stmt->bind_param('i',$drive_id);$stmt->execute();
  $rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
  foreach($rows as $r) $results[$r['application_id']][$r['round_id']]=$r['status'];
}

$active_nav='drives';
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Drive Detail — Placement Portal</title><link rel="stylesheet" href="../assets/css/main.css">
<style>
body{display:flex;min-height:100vh;font-family:var(--font-body);background:var(--bg);color:var(--text);}
.main{flex:1;overflow-y:auto;min-width:0;}
.topbar{padding:20px 32px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:16px;position:sticky;top:0;background:rgba(12,15,26,.95);backdrop-filter:blur(12px);z-index:10;}
.topbar-back{font-family:var(--font-mono);font-size:11px;color:#334155;text-decoration:none;letter-spacing:1px;transition:color .15s;}
.topbar-back:hover{color:var(--text);}
.topbar-title{font-family:var(--font-head);font-size:20px;font-weight:800;color:#fff;flex:1;}
.content{padding:28px 32px;}
/* Drive info banner */
.drive-banner{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:20px 24px;margin-bottom:24px;display:flex;align-items:center;gap:20px;flex-wrap:wrap;}
.drive-logo{width:52px;height:52px;border-radius:12px;background:linear-gradient(135deg,#1e293b,#334155);display:flex;align-items:center;justify-content:center;font-family:var(--font-head);font-size:20px;font-weight:800;color:#fff;flex-shrink:0;}
.drive-info h2{font-family:var(--font-head);font-size:18px;font-weight:800;color:#fff;margin-bottom:4px;}
.drive-meta{display:flex;gap:16px;flex-wrap:wrap;}
.dm{font-family:var(--font-mono);font-size:11px;color:#475569;}
.drive-actions{margin-left:auto;display:flex;gap:8px;}
/* Bulk bar */
.bulk-bar{display:flex;align-items:center;gap:12px;margin-bottom:16px;padding:12px 16px;background:rgba(139,92,246,.08);border:1px solid rgba(139,92,246,.2);border-radius:10px;}
.bulk-label{font-family:var(--font-mono);font-size:11px;color:#8b5cf6;letter-spacing:1px;}
.bulk-sel{background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.1);border-radius:6px;padding:5px 10px;font-family:var(--font-mono);font-size:11px;color:var(--text);outline:none;appearance:none;}
.btn-bulk{padding:7px 16px;background:linear-gradient(135deg,#8b5cf6,#6d28d9);border:none;border-radius:7px;color:#fff;font-family:var(--font-head);font-size:12px;font-weight:700;cursor:pointer;transition:all .2s;}
.btn-bulk:hover{opacity:.9;}
/* Table */
.table-wrap{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;}
.table-scroll{overflow-x:auto;}
table{width:100%;border-collapse:collapse;min-width:900px;}
thead th{padding:11px 14px;font-family:var(--font-mono);font-size:9px;letter-spacing:2px;text-transform:uppercase;color:#334155;text-align:left;border-bottom:1px solid var(--border);background:rgba(255,255,255,.02);}
tbody td{padding:12px 14px;font-size:13px;border-bottom:1px solid rgba(255,255,255,.04);vertical-align:middle;}
tbody tr:last-child td{border-bottom:none;}
tbody tr:hover td{background:rgba(255,255,255,.02);}
.td-mono{font-family:var(--font-mono);font-size:11.5px;color:#64748b;}
.status-sel{background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.1);border-radius:6px;padding:4px 8px;font-family:var(--font-mono);font-size:11px;color:var(--text);outline:none;appearance:none;cursor:pointer;}
.result-sel{background:transparent;border:1px solid rgba(255,255,255,.08);border-radius:5px;padding:2px 6px;font-family:var(--font-mono);font-size:10px;color:var(--text);outline:none;appearance:none;cursor:pointer;}
.saving{font-family:var(--font-mono);font-size:9px;color:#34d399;display:none;}
.btn-sm{padding:4px 10px;border-radius:5px;font-family:var(--font-mono);font-size:10px;letter-spacing:.5px;cursor:pointer;text-decoration:none;border:1px solid;}
.btn-resume{background:rgba(59,130,246,.1);border-color:rgba(59,130,246,.25);color:var(--accent);}
.empty{text-align:center;padding:60px;color:#334155;font-size:13.5px;}
}
</style></head><body>
<?php include '_sidebar.php'; ?>
<main class="main">
  <div class="topbar">
    <button class="hamburger" id="hamburger" aria-label="Toggle menu" ><span></span><span></span><span></span></button>
    <a href="drives.php" class="topbar-back">← Drives</a>
    <div class="topbar-title"><?=htmlspecialchars($drive['company'],ENT_QUOTES,'UTF-8')?> — <?=date('d M Y',strtotime($drive['drive_date']))?></div>
  </div>
  <div class="content">
    <?php show_flash(); ?>

    <!-- Drive banner -->
    <div class="drive-banner">
      <div class="drive-logo"><?=strtoupper(substr($drive['company'],0,1))?></div>
      <div class="drive-info">
        <h2><?=htmlspecialchars($drive['company'],ENT_QUOTES,'UTF-8')?> — <?=htmlspecialchars($drive['job_role'],ENT_QUOTES,'UTF-8')?></h2>
        <div class="drive-meta">
          <span class="dm">📅 <?=date('d M Y',strtotime($drive['drive_date']))?></span>
          <span class="dm">📍 <?=htmlspecialchars($drive['venue'],ENT_QUOTES,'UTF-8')?></span>
          <span class="dm">👥 <?=count($applicants)?> applicants</span>
        </div>
      </div>
      <div class="drive-actions">
        <span class="pill pill-<?=$drive['status']?>"><?=ucfirst($drive['status'])?></span>
        <a href="rounds.php?drive=<?=$drive_id?>" style="padding:7px 14px;background:rgba(245,158,11,.12);border:1px solid rgba(245,158,11,.3);color:#fbbf24;border-radius:8px;font-family:var(--font-mono);font-size:10px;letter-spacing:1px;text-transform:uppercase;text-decoration:none;">Manage Rounds</a>
      </div>
    </div>

    <?php if(!empty($applicants)):?>
    <!-- Bulk action bar -->
    <div class="bulk-bar">
      <span class="bulk-label">BULK ACTION</span>
      <select class="bulk-sel" id="bulk-action">
        <option value="">Select action…</option>
        <option value="shortlisted">Shortlist Selected</option>
        <option value="rejected">Reject Selected</option>
        <option value="placed">Mark as Placed</option>
      </select>
      <button class="btn-bulk" onclick="doBulk()">Apply to Selected</button>
      <span id="bulk-result" style="font-family:var(--font-mono);font-size:11px;color:#34d399;display:none">✓ Done</span>
    </div>
    <?php endif;?>

    <!-- Applicants table -->
    <div class="table-wrap"><div class="table-scroll">
    <?php if(empty($applicants)):?>
    <div class="empty">👥 No applicants yet.</div>
    <?php else:?>
    <form id="bulkForm">
    <table>
      <thead><tr>
        <th><input type="checkbox" id="selectAll" onchange="toggleAll(this)"></th>
        <th>Name</th><th>Reg No</th><th>Dept</th><th>CGPA</th><th>BL</th><th>Resume</th>
        <th>Applied</th><th>Status</th>
        <?php foreach($rounds as $rnd):?><th><?=htmlspecialchars($rnd['round_name'],ENT_QUOTES,'UTF-8')?></th><?php endforeach;?>
      </tr></thead>
      <tbody>
      <?php foreach($applicants as $ap):?>
      <tr id="row-<?=$ap['app_id']?>">
        <td><input type="checkbox" name="ids[]" value="<?=$ap['app_id']?>"></td>
        <td style="font-weight:600;color:#e2e8f0"><?=htmlspecialchars($ap['name'],ENT_QUOTES,'UTF-8')?></td>
        <td class="td-mono"><?=htmlspecialchars($ap['reg_no'],ENT_QUOTES,'UTF-8')?></td>
        <td style="color:#64748b;font-size:12px"><?=htmlspecialchars($ap['department'],ENT_QUOTES,'UTF-8')?></td>
        <td class="td-mono"><?=$ap['cgpa']?></td>
        <td class="td-mono"><?=$ap['backlogs']?></td>
        <td><?php if($ap['resume_path']):?><a href="../view_resume.php?uid=<?=$ap['app_id']?>" target="_blank" class="btn-sm btn-resume">PDF</a><?php else:?><span style="color:#334155;font-size:11px">None</span><?php endif;?></td>
        <td class="td-mono"><?=date('d M',strtotime($ap['applied_at']))?></td>
        <td>
          <select class="status-sel" data-app="<?=$ap['app_id']?>" onchange="updateAppStatus(this)">
            <?php foreach(['applied','shortlisted','rejected','placed'] as $st):?>
            <option value="<?=$st?>" <?=$ap['app_status']===$st?'selected':''?>><?=ucfirst($st)?></option>
            <?php endforeach;?>
          </select>
          <span class="saving" id="sv-<?=$ap['app_id']?>">✓</span>
        </td>
        <?php foreach($rounds as $rnd):
          $res=$results[$ap['app_id']][$rnd['id']]??'pending';
        ?>
        <td>
          <select class="result-sel" data-app="<?=$ap['app_id']?>" data-round="<?=$rnd['id']?>" onchange="updateResult(this)">
            <option value="pending"  <?=$res==='pending'?'selected':''?>>⏳</option>
            <option value="pass"     <?=$res==='pass'   ?'selected':''?>>✅ Pass</option>
            <option value="fail"     <?=$res==='fail'   ?'selected':''?>>❌ Fail</option>
          </select>
        </td>
        <?php endforeach;?>
      </tr>
      <?php endforeach;?>
      </tbody>
    </table>
    </form>
    <?php endif;?>
    </div></div>
  </div>
</main>
<script>
function toggleAll(cb){ document.querySelectorAll('#bulkForm input[type=checkbox]').forEach(c=>c.checked=cb.checked); }
async function updateAppStatus(sel){
  const fd=new FormData(); fd.append('app_id',sel.dataset.app); fd.append('status',sel.value);
  const res=await fetch('../actions/update_app_status.php',{method:'POST',body:fd});
  const d=await res.json();
  const sv=document.getElementById('sv-'+sel.dataset.app);
  if(d.success){sv.style.display='inline';setTimeout(()=>sv.style.display='none',1500);}
}
async function updateResult(sel){
  const fd=new FormData(); fd.append('app_id',sel.dataset.app); fd.append('round_id',sel.dataset.round); fd.append('status',sel.value);
  await fetch('../actions/update_result.php',{method:'POST',body:fd});
}
async function doBulk(){
  const action=document.getElementById('bulk-action').value;
  if(!action){alert('Select an action first.');return;}
  const ids=[...document.querySelectorAll('#bulkForm input[name="ids[]"]:checked')].map(c=>c.value);
  if(!ids.length){alert('Select at least one applicant.');return;}
  const fd=new FormData(); fd.append('status',action); ids.forEach(id=>fd.append('ids[]',id));
  const res=await fetch('../actions/update_app_status.php',{method:'POST',body:fd});
  const d=await res.json();
  if(d.success){
    ids.forEach(id=>{
      const sel=document.querySelector('[data-app="'+id+'"].status-sel');
      if(sel) sel.value=action;
    });
    const br=document.getElementById('bulk-result');
    br.style.display='inline'; setTimeout(()=>br.style.display='none',2000);
  }
}
</script>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<script src="../assets/js/main.js"></script>
</body></html>