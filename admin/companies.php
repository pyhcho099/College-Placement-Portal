<?php
require_once '../auth_guard.php'; auth_guard('admin');
require_once '../db.php'; require_once '../flash.php';

// Fetch all companies with drive count
$companies = $conn->query(
  "SELECT c.*, COUNT(d.id) AS drive_count
   FROM companies c LEFT JOIN drives d ON d.company_id=c.id
   GROUP BY c.id ORDER BY c.name ASC"
)->fetch_all(MYSQLI_ASSOC);

// If ?action=edit&id=X, prefill the form
$edit = null;
if(isset($_GET['action']) && $_GET['action']==='edit' && isset($_GET['id'])){
  $stmt=$conn->prepare("SELECT * FROM companies WHERE id=?");
  $stmt->bind_param('i',(int)$_GET['id']);$stmt->execute();
  $edit=$stmt->get_result()->fetch_assoc();$stmt->close();
}
$open_modal = isset($_GET['action']) && in_array($_GET['action'],['add','edit']);
$active_nav='companies';
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Companies — Placement Portal</title><link rel="stylesheet" href="../assets/css/main.css">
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
table{width:100%;border-collapse:collapse;min-width:700px;}
thead th{padding:12px 16px;font-family:var(--font-mono);font-size:9.5px;letter-spacing:2px;text-transform:uppercase;color:#334155;text-align:left;border-bottom:1px solid var(--border);background:rgba(255,255,255,.02);}
tbody td{padding:13px 16px;font-size:13.5px;border-bottom:1px solid rgba(255,255,255,.04);vertical-align:middle;}
tbody tr:last-child td{border-bottom:none;}
tbody tr:hover td{background:rgba(255,255,255,.025);}
.co-logo{width:36px;height:36px;border-radius:8px;background:linear-gradient(135deg,#1e293b,#334155);display:flex;align-items:center;justify-content:center;font-family:var(--font-head);font-size:14px;font-weight:800;color:#fff;overflow:hidden;}
.co-logo img{width:100%;height:100%;object-fit:contain;}
.td-name{font-weight:600;color:#e2e8f0;}
.td-mono{font-family:var(--font-mono);font-size:12px;}
.btn-sm{padding:5px 12px;border-radius:6px;font-family:var(--font-mono);font-size:10px;letter-spacing:1px;cursor:pointer;text-transform:uppercase;text-decoration:none;transition:all .15s;border:1px solid;}
.btn-edit{background:rgba(59,130,246,.1);border-color:rgba(59,130,246,.3);color:var(--accent);}
.btn-edit:hover{background:rgba(59,130,246,.2);}
.btn-del{background:rgba(239,68,68,.08);border-color:rgba(239,68,68,.25);color:var(--red);}
.btn-del:hover{background:rgba(239,68,68,.18);}
.empty{text-align:center;padding:60px;color:#334155;font-size:13.5px;}
/* Modal */
.modal-backdrop{display:none;position:fixed;inset:0;background:rgba(0,0,0,.65);z-index:1000;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(6px);}
.modal-backdrop.open{display:flex;}
.modal{background:#0e1420;border:1px solid rgba(139,92,246,.25);border-radius:18px;padding:32px;width:100%;max-width:500px;max-height:90vh;overflow-y:auto;box-shadow:0 24px 80px rgba(0,0,0,.6);animation:mIn .25s cubic-bezier(.16,1,.3,1);}
@keyframes mIn{from{opacity:0;transform:scale(.96) translateY(14px)}to{opacity:1;transform:none}}
.modal-title{font-family:var(--font-head);font-size:20px;font-weight:800;color:#fff;margin-bottom:20px;}
.field{margin-bottom:16px;}
.field label{display:block;font-family:var(--font-mono);font-size:9.5px;letter-spacing:1.5px;text-transform:uppercase;color:#475569;margin-bottom:7px;}
.field input,.field textarea,.field select{width:100%;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.1);border-radius:10px;padding:10px 14px;font-family:var(--font-body);font-size:14px;color:#e2e8f0;outline:none;transition:border-color .2s,box-shadow .2s;appearance:none;}
.field input:focus,.field textarea:focus,.field select:focus{border-color:var(--violet);background:rgba(139,92,246,.06);box-shadow:0 0 0 3px rgba(139,92,246,.12);}
.field textarea{resize:vertical;min-height:80px;}
.field-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;}
.modal-btns{display:flex;gap:10px;margin-top:20px;}
.btn-primary{flex:1;padding:11px;background:linear-gradient(135deg,#8b5cf6,#6d28d9);border:none;border-radius:10px;color:#fff;font-family:var(--font-head);font-size:14px;font-weight:700;cursor:pointer;}
.btn-primary:hover{opacity:.9;}
.btn-cancel{padding:11px 20px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:10px;color:#94a3b8;font-family:var(--font-head);font-size:14px;cursor:pointer;}
.btn-cancel:hover{background:rgba(255,255,255,.09);}
}
</style></head><body>
<?php include '_sidebar.php'; ?>
<main class="main">
  <div class="topbar">
    <button class="hamburger" id="hamburger" aria-label="Toggle menu" ><span></span><span></span><span></span></button>
    <div class="topbar-title">Companies</div>
    <a href="companies.php?action=add" class="btn-add">+ Add Company</a>
  </div>
  <div class="content">
    <?php show_flash(); ?>
    <div class="table-wrap"><div class="table-scroll">
    <?php if(empty($companies)):?>
    <div class="empty">🏢 No companies yet. <a href="companies.php?action=add" style="color:var(--violet)">Add one →</a></div>
    <?php else:?>
    <table>
      <thead><tr><th>Logo</th><th>Company</th><th>Role</th><th>Package</th><th>Min CGPA</th><th>Max BL</th><th>Drives</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach($companies as $c):$ini=strtoupper(substr($c['name'],0,1));?>
      <tr>
        <td><div class="co-logo"><?php if($c['logo_path']&&file_exists('../'.$c['logo_path'])):?><img src="../<?=htmlspecialchars($c['logo_path'],ENT_QUOTES,'UTF-8')?>" alt=""><?php else:?><?=$ini?><?php endif;?></div></td>
        <td class="td-name"><?=htmlspecialchars($c['name'],ENT_QUOTES,'UTF-8')?></td>
        <td style="color:#64748b;font-size:12.5px"><?=htmlspecialchars($c['job_role'],ENT_QUOTES,'UTF-8')?></td>
        <td class="td-mono" style="color:#fbbf24">₹<?=number_format($c['package_lpa'],2)?> LPA</td>
        <td class="td-mono"><?=$c['min_cgpa']?></td>
        <td class="td-mono"><?=$c['max_backlogs']?></td>
        <td class="td-mono"><?=$c['drive_count']?></td>
        <td style="display:flex;gap:6px;flex-wrap:wrap">
          <a href="companies.php?action=edit&id=<?=$c['id']?>" class="btn-sm btn-edit">Edit</a>
          <a href="../actions/delete_company.php?id=<?=$c['id']?>" class="btn-sm btn-del" onclick="return confirm('Delete <?=addslashes($c['name'])?> ?')">Delete</a>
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
<div class="modal-backdrop <?=$open_modal?'open':''?>" id="coModal">
  <div class="modal">
    <div class="modal-title"><?=$edit?'Edit Company':'Add Company'?></div>
    <form method="POST" action="../actions/save_company.php" enctype="multipart/form-data">
      <?php if($edit):?><input type="hidden" name="id" value="<?=$edit['id']?>"><?php endif;?>
      <div class="field"><label>Company Name *</label><input type="text" name="name" maxlength="120" value="<?=htmlspecialchars($edit['name']??'',ENT_QUOTES,'UTF-8')?>" required></div>
      <div class="field"><label>Job Role *</label><input type="text" name="job_role" maxlength="100" value="<?=htmlspecialchars($edit['job_role']??'',ENT_QUOTES,'UTF-8')?>" required></div>
      <div class="field-grid">
        <div class="field"><label>Package (LPA) *</label><input type="number" name="package_lpa" min="0.01" max="99.99" step="0.01" value="<?=htmlspecialchars($edit['package_lpa']??'',ENT_QUOTES,'UTF-8')?>" required></div>
        <div class="field"><label>Min CGPA *</label><input type="number" name="min_cgpa" min="0" max="10" step="0.01" value="<?=htmlspecialchars($edit['min_cgpa']??'',ENT_QUOTES,'UTF-8')?>" required></div>
        <div class="field"><label>Max Backlogs *</label><input type="number" name="max_backlogs" min="0" max="10" step="1" value="<?=htmlspecialchars($edit['max_backlogs']??'',ENT_QUOTES,'UTF-8')?>" required></div>
      </div>
      <div class="field"><label>Description</label><textarea name="description" maxlength="1000"><?=htmlspecialchars($edit['description']??'',ENT_QUOTES,'UTF-8')?></textarea></div>
      <div class="field"><label>Logo (JPG/PNG, max 1MB)</label><input type="file" name="logo" accept=".jpg,.jpeg,.png,image/jpeg,image/png"></div>
      <div class="modal-btns">
        <button type="submit" class="btn-primary"><?=$edit?'Save Changes':'Add Company'?></button>
        <a href="companies.php" class="btn-cancel">Cancel</a>
      </div>
    </form>
  </div>
</div>
<script>
document.addEventListener('keydown',e=>{if(e.key==='Escape')window.location='companies.php';});
document.getElementById('coModal').addEventListener('click',function(e){if(e.target===this)window.location='companies.php';});
</script>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<script src="../assets/js/main.js"></script>
</body></html>