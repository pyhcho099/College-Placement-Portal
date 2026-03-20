<?php
require_once '../auth_guard.php'; auth_guard('student');
require_once '../db.php'; require_once '../flash.php';
$uid=(int)$_SESSION['user_id'];
$stmt=$conn->prepare("SELECT cgpa,backlogs,resume_path FROM students WHERE user_id=?");
$stmt->bind_param('i',$uid);$stmt->execute();$profile=$stmt->get_result()->fetch_assoc();$stmt->close();
$cgpa=(float)($profile['cgpa']??0);$backlogs=(int)($profile['backlogs']??0);$has_resume=!empty($profile['resume_path']);
$stmt=$conn->prepare("SELECT d.id,d.drive_date,d.venue,d.last_apply_date,d.status,c.name AS company_name,c.job_role,c.package_lpa,c.min_cgpa,c.max_backlogs,c.logo_path,a.id AS application_id FROM drives d JOIN companies c ON d.company_id=c.id LEFT JOIN applications a ON a.drive_id=d.id AND a.student_id=? WHERE d.status!='closed' AND c.min_cgpa<=? AND c.max_backlogs>=? ORDER BY d.drive_date ASC");
$stmt->bind_param('idi',$uid,$cgpa,$backlogs);$stmt->execute();$drives=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
$today=date('Y-m-d');$active_nav='drives';
?><!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Browse Drives — Placement Portal</title><link rel="stylesheet" href="../assets/css/main.css">
<style>
body{display:flex;min-height:100vh;font-family:var(--font-body);background:var(--bg);color:var(--text);}
.main{flex:1;overflow-y:auto;min-width:0;}
.topbar{padding:20px 32px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;background:rgba(12,15,26,.95);backdrop-filter:blur(12px);z-index:10;}
.topbar-title{font-family:var(--font-head);font-size:22px;font-weight:800;color:#fff;}
.topbar-meta{font-family:var(--font-mono);font-size:11px;color:#334155;}
.content{padding:28px 32px;}
.summary{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:24px;}
.sc{font-family:var(--font-mono);font-size:11px;padding:5px 14px;border-radius:20px;border:1px solid;}
.sc-cgpa{background:rgba(59,130,246,.1);border-color:rgba(59,130,246,.3);color:#60a5fa;}
.sc-bl{background:rgba(245,158,11,.1);border-color:rgba(245,158,11,.3);color:#fbbf24;}
.sc-ok{background:rgba(16,185,129,.1);border-color:rgba(16,185,129,.3);color:#34d399;}
.sc-no{background:rgba(239,68,68,.1);border-color:rgba(239,68,68,.3);color:#f87171;}
.drives-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:20px;}
.drive-card{background:var(--surface);border:1px solid var(--border);border-radius:16px;padding:22px;position:relative;overflow:hidden;transition:border-color .25s,transform .25s;display:flex;flex-direction:column;}
.drive-card:hover{border-color:rgba(59,130,246,.35);transform:translateY(-3px);box-shadow:0 12px 40px rgba(0,0,0,.35);}
.drive-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,var(--accent),#8b5cf6);opacity:.7;}
.pkg-badge{position:absolute;top:18px;right:18px;font-family:var(--font-mono);font-size:12px;font-weight:600;background:rgba(251,191,36,.12);border:1px solid rgba(251,191,36,.3);color:#fbbf24;padding:4px 12px;border-radius:20px;}
.company-row{display:flex;align-items:center;gap:12px;margin-bottom:14px;margin-top:32px;}
.company-logo{width:42px;height:42px;border-radius:10px;background:linear-gradient(135deg,#1e293b,#334155);display:flex;align-items:center;justify-content:center;font-family:var(--font-head);font-size:16px;font-weight:800;color:#fff;flex-shrink:0;overflow:hidden;}
.company-logo img{width:100%;height:100%;object-fit:contain;}
.company-name{font-family:var(--font-head);font-size:16px;font-weight:700;color:#fff;line-height:1.2;}
.company-role{font-size:12.5px;color:#64748b;margin-top:2px;}
.meta-row{display:flex;flex-direction:column;gap:6px;margin-bottom:14px;}
.meta-item{display:flex;align-items:center;gap:7px;font-family:var(--font-mono);font-size:11.5px;color:#475569;}
.elig-badge{display:inline-flex;align-items:center;gap:5px;font-family:var(--font-mono);font-size:10px;background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.25);color:#34d399;padding:3px 10px;border-radius:20px;margin-bottom:14px;width:fit-content;}
.btn-apply{width:100%;padding:11px;border:none;border-radius:10px;font-family:var(--font-head);font-size:14px;font-weight:700;cursor:pointer;transition:all .2s;margin-top:auto;}
.btn-active{background:linear-gradient(135deg,#3b82f6,#2563eb);color:#fff;}
.btn-active:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(59,130,246,.4);}
.btn-applied{background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.3);color:#34d399;cursor:default;}
.btn-resume-link{background:rgba(245,158,11,.12);border:1px solid rgba(245,158,11,.3);color:#fbbf24;text-decoration:none;display:block;text-align:center;padding:11px;border-radius:10px;font-family:var(--font-head);font-size:14px;font-weight:700;margin-top:auto;transition:background .2s;}
.btn-resume-link:hover{background:rgba(245,158,11,.2);}
.btn-disabled{background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);color:#334155;cursor:not-allowed;}
.empty{text-align:center;padding:80px 20px;color:#334155;}
.modal-backdrop{display:none;position:fixed;inset:0;background:rgba(0,0,0,.65);z-index:1000;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(6px);}
.modal-backdrop.open{display:flex;}
.modal{background:#0e1420;border:1px solid rgba(59,130,246,.25);border-radius:18px;padding:32px;max-width:440px;width:100%;box-shadow:0 24px 80px rgba(0,0,0,.6);animation:mIn .25s cubic-bezier(.16,1,.3,1);}
@keyframes mIn{from{opacity:0;transform:scale(.96) translateY(16px)}to{opacity:1;transform:none}}
.modal-title{font-family:var(--font-head);font-size:20px;font-weight:800;color:#fff;margin-bottom:4px;}
.modal-sub{font-size:13px;color:#64748b;margin-bottom:20px;}
.modal-detail{background:rgba(255,255,255,.03);border:1px solid var(--border);border-radius:10px;padding:14px 16px;margin-bottom:18px;}
.modal-row{display:flex;justify-content:space-between;padding:5px 0;font-size:13.5px;}
.modal-row:not(:last-child){border-bottom:1px solid rgba(255,255,255,.05);}
.modal-row-lbl{color:#64748b;} .modal-row-val{color:#e2e8f0;font-weight:500;}
.modal-note{font-size:13px;color:#94a3b8;margin-bottom:20px;line-height:1.6;}
.modal-note strong{color:#e2e8f0;}
.modal-btns{display:flex;gap:10px;}
.btn-mc{flex:1;padding:11px;background:linear-gradient(135deg,#3b82f6,#2563eb);border:none;border-radius:10px;color:#fff;font-family:var(--font-head);font-size:14px;font-weight:700;cursor:pointer;}
.btn-mc:hover{opacity:.9;}
.btn-mcancel{padding:11px 20px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:10px;color:#94a3b8;font-family:var(--font-head);font-size:14px;cursor:pointer;}
.btn-mcancel:hover{background:rgba(255,255,255,.09);}
.drives-grid{grid-template-columns:1fr}}
</style>
</head><body>
<?php include '_sidebar.php'; ?>
<main class="main">
  <div class="topbar">
    <button class="hamburger" id="hamburger" aria-label="Toggle menu" ><span></span><span></span><span></span></button>
    <div class="topbar-title">Browse Drives</div>
    <div class="topbar-meta"><?=count($drives)?> eligible drive<?=count($drives)!=1?'s':''?></div>
  </div>
  <div class="content">
    <?php show_flash(); ?>
    <div class="summary">
      <span class="sc sc-cgpa">CGPA <?=number_format($cgpa,2)?></span>
      <span class="sc sc-bl">Backlogs <?=$backlogs?></span>
      <?php if($has_resume):?><span class="sc sc-ok">✓ Resume uploaded</span>
      <?php else:?><span class="sc sc-no">⚠ No resume — <a href="profile.php" style="color:inherit">upload</a></span><?php endif;?>
    </div>
    <?php if(empty($drives)):?>
    <div class="empty"><div style="font-size:48px;margin-bottom:16px;opacity:.4">🔍</div><div style="font-size:16px;font-weight:600;color:#475569;margin-bottom:8px">No eligible drives right now</div><div>Check back later or update your profile.</div></div>
    <?php else:?>
    <div class="drives-grid">
      <?php foreach($drives as $d):
        $dp=$d['last_apply_date']<$today;$ongoing=$d['status']==='ongoing';$applied=!empty($d['application_id']);
        $can=$ongoing&&!$dp&&!$applied&&$has_resume;$ddf=date('d M Y',strtotime($d['drive_date']));$dlf=date('d M Y',strtotime($d['last_apply_date']));$ini=strtoupper(substr($d['company_name'],0,1));
      ?>
      <div class="drive-card">
        <span class="pill pill-<?=$d['status']?>" style="position:absolute;top:18px;left:18px"><?=ucfirst($d['status'])?></span>
        <span class="pkg-badge">₹<?=number_format($d['package_lpa'],2)?> LPA</span>
        <div class="company-row">
          <div class="company-logo"><?php if($d['logo_path']&&file_exists('../'.$d['logo_path'])):?><img src="../<?=htmlspecialchars($d['logo_path'],ENT_QUOTES,'UTF-8')?>" alt=""><?php else:?><?=$ini?><?php endif;?></div>
          <div><div class="company-name"><?=htmlspecialchars($d['company_name'],ENT_QUOTES,'UTF-8')?></div><div class="company-role"><?=htmlspecialchars($d['job_role'],ENT_QUOTES,'UTF-8')?></div></div>
        </div>
        <div class="meta-row">
          <div class="meta-item"><span>📅</span><span>Drive: <?=$ddf?></span></div>
          <div class="meta-item"><span>📍</span><span><?=htmlspecialchars($d['venue'],ENT_QUOTES,'UTF-8')?></span></div>
          <div class="meta-item"><span>⏰</span><span>Apply by: <?=$dlf?><?=$dp?' <span style="color:var(--red)">(Passed)</span>':''?></span></div>
          <div class="meta-item"><span>🎓</span><span>Min CGPA <?=$d['min_cgpa']?> · Max Backlogs <?=$d['max_backlogs']?></span></div>
        </div>
        <span class="elig-badge">✓ You're Eligible</span>
        <?php if($applied):?><button class="btn-apply btn-applied" disabled>✓ Applied</button>
        <?php elseif(!$has_resume):?><a href="profile.php" class="btn-resume-link">📄 Upload Resume to Apply</a>
        <?php elseif(!$ongoing||$dp):?><button class="btn-apply btn-disabled" disabled><?=!$ongoing?'Not Open':'Deadline Passed'?></button>
        <?php else:?><button class="btn-apply btn-active" onclick="openModal(<?=$d['id']?>,'<?=addslashes($d['company_name'])?>','<?=addslashes($d['job_role'])?>','<?=number_format($d['package_lpa'],2)?>','<?=$ddf?>')">Apply Now</button><?php endif;?>
      </div>
      <?php endforeach;?>
    </div>
    <?php endif;?>
  </div>
</main>
<div class="modal-backdrop" id="applyModal" onclick="if(event.target===this)closeModal()">
  <div class="modal">
    <div class="modal-title">Confirm Application</div>
    <div class="modal-sub">Review before submitting</div>
    <div class="modal-detail">
      <div class="modal-row"><span class="modal-row-lbl">Company</span><span class="modal-row-val" id="m-co">—</span></div>
      <div class="modal-row"><span class="modal-row-lbl">Role</span><span class="modal-row-val" id="m-role">—</span></div>
      <div class="modal-row"><span class="modal-row-lbl">Package</span><span class="modal-row-val" id="m-pkg">—</span></div>
      <div class="modal-row"><span class="modal-row-lbl">Drive Date</span><span class="modal-row-val" id="m-date">—</span></div>
    </div>
    <div class="modal-note">Your resume will be shared with <strong id="m-co2">this company</strong>. This cannot be undone.</div>
    <div class="modal-btns">
      <form method="POST" action="../actions/apply_action.php" style="flex:1">
        <input type="hidden" name="drive_id" id="m-did" value="">
        <button type="submit" class="btn-mc" style="width:100%">Confirm &amp; Apply</button>
      </form>
      <button class="btn-mcancel" onclick="closeModal()">Cancel</button>
    </div>
  </div>
</div>
<script>
function openModal(id,co,role,pkg,date){
  document.getElementById('m-co').textContent=co;document.getElementById('m-co2').textContent=co;
  document.getElementById('m-role').textContent=role;document.getElementById('m-pkg').textContent='₹'+pkg+' LPA';
  document.getElementById('m-date').textContent=date;document.getElementById('m-did').value=id;
  document.getElementById('applyModal').classList.add('open');
}
function closeModal(){document.getElementById('applyModal').classList.remove('open');}
document.addEventListener('keydown',e=>{if(e.key==='Escape')closeModal();});
</script>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<script src="../assets/js/main.js"></script>
</body></html>