<?php
require_once '../auth_guard.php'; auth_guard('admin');
require_once '../db.php'; require_once '../flash.php';

$drive_id = (int)($_GET['drive'] ?? 0);
if(!$drive_id){ header('Location: drives.php'); exit; }

$stmt=$conn->prepare("SELECT d.*,c.name AS company,c.job_role FROM drives d JOIN companies c ON c.id=d.company_id WHERE d.id=?");
$stmt->bind_param('i',$drive_id);$stmt->execute();
$drive=$stmt->get_result()->fetch_assoc();$stmt->close();
if(!$drive){ header('Location: drives.php'); exit; }

$stmt=$conn->prepare("SELECT * FROM rounds WHERE drive_id=? ORDER BY round_order ASC");
$stmt->bind_param('i',$drive_id);$stmt->execute();
$rounds=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();

$edit=null;
if(isset($_GET['edit'])){
  $stmt=$conn->prepare("SELECT * FROM rounds WHERE id=? AND drive_id=?");
  $stmt->bind_param('ii',(int)$_GET['edit'],$drive_id);$stmt->execute();
  $edit=$stmt->get_result()->fetch_assoc();$stmt->close();
}

$active_nav='drives';
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Rounds — Placement Portal</title><link rel="stylesheet" href="../assets/css/main.css">
<style>
body{display:flex;min-height:100vh;font-family:var(--font-body);background:var(--bg);color:var(--text);}
.main{flex:1;overflow-y:auto;min-width:0;}
.topbar{padding:20px 32px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:16px;position:sticky;top:0;background:rgba(12,15,26,.95);backdrop-filter:blur(12px);z-index:10;}
.topbar-back{font-family:var(--font-mono);font-size:11px;color:#334155;text-decoration:none;letter-spacing:1px;transition:color .15s;}
.topbar-back:hover{color:var(--text);}
.topbar-title{font-family:var(--font-head);font-size:20px;font-weight:800;color:#fff;flex:1;}
.content{padding:28px 32px;max-width:800px;}
.section{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:24px;margin-bottom:22px;}
.section-title{font-family:var(--font-head);font-size:15px;font-weight:700;color:#fff;margin-bottom:16px;}
.field{margin-bottom:14px;}
.field label{display:block;font-family:var(--font-mono);font-size:9.5px;letter-spacing:1.5px;text-transform:uppercase;color:#475569;margin-bottom:7px;}
.field input{width:100%;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.1);border-radius:10px;padding:10px 14px;font-family:var(--font-body);font-size:14px;color:#e2e8f0;outline:none;transition:border-color .2s;}
.field input:focus{border-color:var(--violet);box-shadow:0 0 0 3px rgba(139,92,246,.12);}
.field-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;}
.btn-save{padding:10px 24px;background:linear-gradient(135deg,#8b5cf6,#6d28d9);border:none;border-radius:9px;color:#fff;font-family:var(--font-head);font-size:14px;font-weight:700;cursor:pointer;margin-top:4px;}
.btn-save:hover{opacity:.9;}
table{width:100%;border-collapse:collapse;}
thead th{padding:11px 14px;font-family:var(--font-mono);font-size:9px;letter-spacing:2px;text-transform:uppercase;color:#334155;text-align:left;border-bottom:1px solid var(--border);}
tbody td{padding:12px 14px;font-size:13.5px;border-bottom:1px solid rgba(255,255,255,.04);}
tbody tr:last-child td{border-bottom:none;}
tbody tr:hover td{background:rgba(255,255,255,.025);}
.td-mono{font-family:var(--font-mono);font-size:12px;color:#64748b;}
.btn-sm{padding:5px 10px;border-radius:6px;font-family:var(--font-mono);font-size:10px;letter-spacing:.5px;cursor:pointer;text-decoration:none;transition:all .15s;border:1px solid;}
.btn-edit{background:rgba(59,130,246,.1);border-color:rgba(59,130,246,.3);color:var(--accent);}
.btn-del{background:rgba(239,68,68,.08);border-color:rgba(239,68,68,.25);color:var(--red);}
.empty{text-align:center;padding:30px;color:#334155;font-size:13px;}
.info-note{background:rgba(16,185,129,.07);border:1px solid rgba(16,185,129,.2);border-radius:8px;padding:10px 14px;font-size:12px;color:#64d899;margin-bottom:16px;}
.field-grid{grid-template-columns:1fr}}
</style></head><body>
<?php include '_sidebar.php'; ?>
<main class="main">
  <div class="topbar">
    <button class="hamburger" id="hamburger" aria-label="Toggle menu" ><span></span><span></span><span></span></button>
    <a href="drive_detail.php?id=<?=$drive_id?>" class="topbar-back">← Drive Detail</a>
    <div class="topbar-title">Rounds — <?=htmlspecialchars($drive['company'],ENT_QUOTES,'UTF-8')?></div>
  </div>
  <div class="content">
    <?php show_flash(); ?>

    <!-- Add/Edit Round form -->
    <div class="section">
      <div class="section-title"><?=$edit?'Edit Round':'Add New Round'?></div>
      <div class="info-note">💡 Saving a new round automatically creates a <strong>pending</strong> result slot for every existing applicant.</div>
      <form method="POST" action="../actions/save_round.php">
        <input type="hidden" name="drive_id" value="<?=$drive_id?>">
        <?php if($edit):?><input type="hidden" name="round_id" value="<?=$edit['id']?>"><?php endif;?>
        <div class="field-grid">
          <div class="field"><label>Round Name *</label><input type="text" name="round_name" maxlength="80" value="<?=htmlspecialchars($edit['round_name']??'',ENT_QUOTES,'UTF-8')?>" placeholder="e.g. Aptitude" required></div>
          <div class="field"><label>Order *</label><input type="number" name="round_order" min="1" max="10" value="<?=htmlspecialchars($edit['round_order']??count($rounds)+1,ENT_QUOTES,'UTF-8')?>" required></div>
          <div class="field"><label>Date (optional)</label><input type="date" name="round_date" value="<?=htmlspecialchars($edit['round_date']??'',ENT_QUOTES,'UTF-8')?>"></div>
        </div>
        <button type="submit" class="btn-save"><?=$edit?'Save Changes':'Add Round'?></button>
        <?php if($edit):?> <a href="rounds.php?drive=<?=$drive_id?>" style="margin-left:8px;font-family:var(--font-mono);font-size:11px;color:#334155;text-decoration:none">Cancel edit</a><?php endif;?>
      </form>
    </div>

    <!-- Rounds list -->
    <div class="section">
      <div class="section-title">Rounds for This Drive</div>
      <?php if(empty($rounds)):?>
      <div class="empty">No rounds added yet.</div>
      <?php else:?>
      <table>
        <thead><tr><th>#</th><th>Round Name</th><th>Date</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach($rounds as $r):?>
        <tr>
          <td class="td-mono"><?=$r['round_order']?></td>
          <td style="font-weight:600;color:#e2e8f0"><?=htmlspecialchars($r['round_name'],ENT_QUOTES,'UTF-8')?></td>
          <td class="td-mono"><?=$r['round_date']?date('d M Y',strtotime($r['round_date'])):'—'?></td>
          <td style="display:flex;gap:6px">
            <a href="rounds.php?drive=<?=$drive_id?>&edit=<?=$r['id']?>" class="btn-sm btn-edit">Edit</a>
            <a href="../actions/save_round.php?delete=<?=$r['id']?>&drive_id=<?=$drive_id?>" class="btn-sm btn-del" onclick="return confirm('Delete this round?')">Delete</a>
          </td>
        </tr>
        <?php endforeach;?>
        </tbody>
      </table>
      <?php endif;?>
    </div>
  </div>
</main>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<script src="../assets/js/main.js"></script>
</body></html>