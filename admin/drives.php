<?php
require_once '../auth_guard.php'; auth_guard('admin');
require_once '../db.php'; require_once '../flash.php';

$companies_list = $conn->query("SELECT id, name, job_role FROM companies ORDER BY name")->fetch_all(MYSQLI_ASSOC);

$drives = $conn->query(
  "SELECT d.*, c.name AS company, c.job_role,
          (SELECT COUNT(*) FROM applications WHERE drive_id=d.id) AS applicants
   FROM drives d JOIN companies c ON c.id=d.company_id
   ORDER BY d.drive_date DESC"
)->fetch_all(MYSQLI_ASSOC);

$edit = null;
if(isset($_GET['action']) && $_GET['action']==='edit' && isset($_GET['id'])){
  $stmt=$conn->prepare("SELECT * FROM drives WHERE id=?");
  $stmt->bind_param('i',(int)$_GET['id']);$stmt->execute();
  $edit=$stmt->get_result()->fetch_assoc();$stmt->close();
}
$open_modal = isset($_GET['action']) && in_array($_GET['action'],['add','edit']);
$active_nav='drives';
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Drives — Placement Portal</title><link rel="stylesheet" href="../assets/css/main.css">
<style>
body{display:flex;min-height:100vh;font-family:var(--font-body);background:var(--bg);color:var(--text);}
.main{flex:1;overflow-y:auto;min-width:0;}
.topbar{padding:20px 32px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;background:rgba(12,15,26,.95);backdrop-filter:blur(12px);z-index:10;}
.topbar-title{font-family:var(--font-head);font-size:22px;font-weight:800;color:#fff;}
.btn-add{display:inline-flex;align-items:center;gap:8px;padding:9px 18px;background:linear-gradient(135deg,#8b5cf6,#6d28d9);border:none;border-radius:9px;color:#fff;font-family:var(--font-head);font-size:13px;font-weight:700;cursor:pointer;text-decoration:none;transition:all .2s;}
.btn-add:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(139,92,246,.4);}
.content{padding:28px 32px;}
.table-wrap{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;}
.table-scroll{overflow-x:auto;}
table{width:100%;border-collapse:collapse;min-width:800px;}
thead th{padding:12px 16px;font-family:var(--font-mono);font-size:9.5px;letter-spacing:2px;text-transform:uppercase;color:#334155;text-align:left;border-bottom:1px solid var(--border);background:rgba(255,255,255,.02);}
tbody td{padding:12px 16px;font-size:13px;border-bottom:1px solid rgba(255,255,255,.04);vertical-align:middle;}
tbody tr:last-child td{border-bottom:none;}
tbody tr:hover td{background:rgba(255,255,255,.025);}
.td-mono{font-family:var(--font-mono);font-size:12px;color:#64748b;}
.btn-sm{padding:5px 10px;border-radius:6px;font-family:var(--font-mono);font-size:10px;letter-spacing:1px;cursor:pointer;text-transform:uppercase;text-decoration:none;transition:all .15s;border:1px solid;white-space:nowrap;}
.btn-view{background:rgba(16,185,129,.1);border-color:rgba(16,185,129,.3);color:#34d399;}
.btn-edit{background:rgba(59,130,246,.1);border-color:rgba(59,130,246,.3);color:var(--accent);}
.btn-rounds{background:rgba(245,158,11,.1);border-color:rgba(245,158,11,.3);color:#fbbf24;}
.btn-del{background:rgba(239,68,68,.08);border-color:rgba(239,68,68,.25);color:var(--red);}
.status-sel{background:transparent;border:1px solid rgba(255,255,255,.1);border-radius:6px;padding:4px 8px;font-family:var(--font-mono);font-size:11px;color:var(--text);cursor:pointer;outline:none;}
.empty{text-align:center;padding:60px;color:#334155;font-size:13.5px;}
/* Modal */
.modal-backdrop{display:none;position:fixed;inset:0;background:rgba(0,0,0,.65);z-index:1000;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(6px);}
.modal-backdrop.open{display:flex;}
.modal{background:#0e1420;border:1px solid rgba(139,92,246,.25);border-radius:18px;padding:32px;width:100%;max-width:480px;box-shadow:0 24px 80px rgba(0,0,0,.6);animation:mIn .25s cubic-bezier(.16,1,.3,1);}
@keyframes mIn{from{opacity:0;transform:scale(.96) translateY(14px)}to{opacity:1;transform:none}}
.modal-title{font-family:var(--font-head);font-size:20px;font-weight:800;color:#fff;margin-bottom:20px;}
.field{margin-bottom:16px;}
.field label{display:block;font-family:var(--font-mono);font-size:9.5px;letter-spacing:1.5px;text-transform:uppercase;color:#475569;margin-bottom:7px;}
.field input,.field select{width:100%;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.1);border-radius:10px;padding:10px 14px;font-family:var(--font-body);font-size:14px;color:#e2e8f0;outline:none;transition:border-color .2s;appearance:none;}
.field input:focus,.field select:focus{border-color:var(--violet);box-shadow:0 0 0 3px rgba(139,92,246,.12);}
.field-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
.modal-btns{display:flex;gap:10px;margin-top:20px;}
.btn-primary{flex:1;padding:11px;background:linear-gradient(135deg,#8b5cf6,#6d28d9);border:none;border-radius:10px;color:#fff;font-family:var(--font-head);font-size:14px;font-weight:700;cursor:pointer;}
.btn-cancel{padding:11px 20px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:10px;color:#94a3b8;font-family:var(--font-head);font-size:14px;cursor:pointer;text-decoration:none;display:flex;align-items:center;}
.save-indicator{display:none;font-family:var(--font-mono);font-size:11px;color:#34d399;margin-left:8px;vertical-align:middle;}
}
</style></head><body>
<?php include '_sidebar.php'; ?>
<main class="main">
  <div class="topbar">
    <button class="hamburger" id="hamburger" aria-label="Toggle menu" ><span></span><span></span><span></span></button>
    <div class="topbar-title">Drives</div>
    <a href="drives.php?action=add" class="btn-add">+ Add Drive</a>
  </div>
  <div class="content">
    <?php show_flash(); ?>
    <div class="table-wrap"><div class="table-scroll">
    <?php if(empty($drives)):?>
    <div class="empty">📅 No drives yet. <a href="drives.php?action=add" style="color:var(--violet)">Add one →</a></div>
    <?php else:?>
    <table>
      <thead><tr><th>Company</th><th>Drive Date</th><th>Venue</th><th>Deadline</th><th>Status</th><th>Applicants</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach($drives as $d):?>
      <tr id="dr-<?=$d['id']?>">
        <td><strong><?=htmlspecialchars($d['company'],ENT_QUOTES,'UTF-8')?></strong><br><span style="font-size:11px;color:#475569"><?=htmlspecialchars($d['job_role'],ENT_QUOTES,'UTF-8')?></span></td>
        <td class="td-mono"><?=date('d M Y',strtotime($d['drive_date']))?></td>
        <td style="color:#64748b;font-size:12.5px;max-width:150px;overflow:hidden;text-overflow:ellipsis"><?=htmlspecialchars($d['venue'],ENT_QUOTES,'UTF-8')?></td>
        <td class="td-mono"><?=date('d M Y',strtotime($d['last_apply_date']))?></td>
        <td>
          <select class="status-sel" data-drive="<?=$d['id']?>" onchange="updateStatus(this)">
            <?php foreach(['upcoming','ongoing','closed'] as $st):?>
            <option value="<?=$st?>" <?=$d['status']===$st?'selected':''?>><?=ucfirst($st)?></option>
            <?php endforeach;?>
          </select>
          <span class="save-indicator" id="si-<?=$d['id']?>">✓ Saved</span>
        </td>
        <td class="td-mono"><?=$d['applicants']?></td>
        <td style="display:flex;gap:5px;flex-wrap:wrap">
          <a href="drive_detail.php?id=<?=$d['id']?>" class="btn-sm btn-view">Detail</a>
          <a href="drives.php?action=edit&id=<?=$d['id']?>" class="btn-sm btn-edit">Edit</a>
          <a href="rounds.php?drive=<?=$d['id']?>" class="btn-sm btn-rounds">Rounds</a>
          <a href="../actions/save_drive.php?delete=<?=$d['id']?>" class="btn-sm btn-del" onclick="return confirm('Delete this drive?')">Del</a>
        </td>
      </tr>
      <?php endforeach;?>
      </tbody>
    </table>
    <?php endif;?>
    </div></div>
  </div>
</main>

<!-- Add/Edit Modal -->
<div class="modal-backdrop <?=$open_modal?'open':''?>" id="drModal">
  <div class="modal">
    <div class="modal-title"><?=$edit?'Edit Drive':'Add Drive'?></div>
    <form method="POST" action="../actions/save_drive.php">
      <?php if($edit):?><input type="hidden" name="id" value="<?=$edit['id']?>"><?php endif;?>
      <div class="field"><label>Company *</label>
        <select name="company_id" required>
          <option value="" disabled <?=$edit?'':'selected'?>>Select company</option>
          <?php foreach($companies_list as $co):?>
          <option value="<?=$co['id']?>" <?=($edit&&$edit['company_id']==$co['id'])?'selected':''?>><?=htmlspecialchars($co['name'],ENT_QUOTES,'UTF-8')?> — <?=htmlspecialchars($co['job_role'],ENT_QUOTES,'UTF-8')?></option>
          <?php endforeach;?>
        </select>
      </div>
      <div class="field-grid">
        <div class="field"><label>Drive Date *</label><input type="date" name="drive_date" value="<?=htmlspecialchars($edit['drive_date']??'',ENT_QUOTES,'UTF-8')?>" required></div>
        <div class="field"><label>Apply By *</label><input type="date" name="last_apply_date" value="<?=htmlspecialchars($edit['last_apply_date']??'',ENT_QUOTES,'UTF-8')?>" required></div>
      </div>
      <div class="field"><label>Venue *</label><input type="text" name="venue" maxlength="200" value="<?=htmlspecialchars($edit['venue']??'',ENT_QUOTES,'UTF-8')?>" required></div>
      <div class="field"><label>Status *</label>
        <select name="status" required>
          <?php foreach(['upcoming','ongoing','closed'] as $st):?>
          <option value="<?=$st?>" <?=($edit&&$edit['status']===$st)?'selected':''?>><?=ucfirst($st)?></option>
          <?php endforeach;?>
        </select>
      </div>
      <div class="modal-btns">
        <button type="submit" class="btn-primary"><?=$edit?'Save Changes':'Add Drive'?></button>
        <a href="drives.php" class="btn-cancel">Cancel</a>
      </div>
    </form>
  </div>
</div>
<script>
async function updateStatus(sel){
  const driveId=sel.dataset.drive, status=sel.value;
  const fd=new FormData(); fd.append('drive_id',driveId); fd.append('status',status);
  const res=await fetch('../actions/update_drive_status.php',{method:'POST',body:fd});
  const data=await res.json();
  const ind=document.getElementById('si-'+driveId);
  if(data.success){ind.style.display='inline';setTimeout(()=>ind.style.display='none',2000);}
  else{alert('Failed to update status');}
}
document.addEventListener('keydown',e=>{if(e.key==='Escape')window.location='drives.php';});
document.getElementById('drModal').addEventListener('click',function(e){if(e.target===this)window.location='drives.php';});
</script>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<script src="../assets/js/main.js"></script>
</body></html>