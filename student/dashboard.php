<?php
require_once '../auth_guard.php'; auth_guard('student');
require_once '../db.php'; require_once '../flash.php';
$uid=(int)$_SESSION['user_id'];
$stmt=$conn->prepare("SELECT s.cgpa,s.backlogs,s.resume_path,u.name FROM students s JOIN users u ON u.id=s.user_id WHERE s.user_id=?");
$stmt->bind_param('i',$uid);$stmt->execute();$profile=$stmt->get_result()->fetch_assoc();$stmt->close();
$cgpa=(float)($profile['cgpa']??0);$backlogs=(int)($profile['backlogs']??0);$has_resume=!empty($profile['resume_path']);
$stmt=$conn->prepare("SELECT status,COUNT(*) AS cnt FROM applications WHERE student_id=? GROUP BY status");
$stmt->bind_param('i',$uid);$stmt->execute();$res=$stmt->get_result();
$stats=['applied'=>0,'shortlisted'=>0,'placed'=>0,'rejected'=>0];
while($r=$res->fetch_assoc())$stats[$r['status']]=(int)$r['cnt'];$stmt->close();
$total_apps=array_sum($stats);
$placed_company=null;
if($stats['placed']>0){$stmt=$conn->prepare("SELECT c.name FROM applications a JOIN drives d ON d.id=a.drive_id JOIN companies c ON c.id=d.company_id WHERE a.student_id=? AND a.status='placed' LIMIT 1");$stmt->bind_param('i',$uid);$stmt->execute();$r=$stmt->get_result()->fetch_assoc();$placed_company=$r['name']??null;$stmt->close();}
$stmt=$conn->prepare("SELECT COUNT(*) AS cnt FROM drives d JOIN companies c ON c.id=d.company_id WHERE d.status='ongoing' AND c.min_cgpa<=? AND c.max_backlogs>=? AND d.id NOT IN(SELECT drive_id FROM applications WHERE student_id=?)");
$stmt->bind_param('dii',$cgpa,$backlogs,$uid);$stmt->execute();$open_drives=(int)$stmt->get_result()->fetch_assoc()['cnt'];$stmt->close();
$stmt=$conn->prepare("SELECT a.id,a.status,a.applied_at,c.name AS company,c.job_role,c.package_lpa FROM applications a JOIN drives d ON d.id=a.drive_id JOIN companies c ON c.id=d.company_id WHERE a.student_id=? ORDER BY a.applied_at DESC LIMIT 5");
$stmt->bind_param('i',$uid);$stmt->execute();$recent_apps=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
$stmt=$conn->prepare("SELECT d.id,d.drive_date,d.status,c.name AS company,c.job_role,c.package_lpa FROM drives d JOIN companies c ON c.id=d.company_id WHERE d.status!='closed' AND c.min_cgpa<=? AND c.max_backlogs>=? AND d.id NOT IN(SELECT drive_id FROM applications WHERE student_id=?) ORDER BY d.drive_date ASC LIMIT 3");
$stmt->bind_param('dii',$cgpa,$backlogs,$uid);$stmt->execute();$preview_drives=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
$active_nav='dashboard';
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard — Placement Portal</title><link rel="stylesheet" href="../assets/css/main.css">
<style>
body{display:flex;min-height:100vh;font-family:var(--font-body);background:var(--bg);color:var(--text);}
.main{flex:1;overflow-y:auto;min-width:0;}
.topbar{padding:20px 32px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;background:rgba(12,15,26,.95);backdrop-filter:blur(12px);z-index:10;}
.topbar-title{font-family:var(--font-head);font-size:22px;font-weight:800;color:#fff;}
.topbar-date{font-family:var(--font-mono);font-size:11px;color:#334155;letter-spacing:1px;}
.content{padding:28px 32px;}
.banner{display:flex;align-items:center;gap:12px;background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.25);border-radius:12px;padding:13px 18px;margin-bottom:24px;font-size:13.5px;color:#fbbf24;}
.banner a{color:#fbbf24;font-weight:600;}
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:28px;}
.stat-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:18px 20px;position:relative;overflow:hidden;transition:border-color .2s,transform .2s;}
.stat-card:hover{border-color:rgba(255,255,255,.12);transform:translateY(-2px);}
.stat-card::before{content:'';position:absolute;inset:0;background:linear-gradient(135deg,var(--sc) 0%,transparent 55%);opacity:.06;pointer-events:none;}
.stat-label{font-family:var(--font-mono);font-size:9.5px;letter-spacing:2px;text-transform:uppercase;color:#334155;margin-bottom:10px;}
.stat-value{font-family:var(--font-head);font-size:34px;font-weight:800;color:#fff;line-height:1;}
.stat-sub{font-size:11.5px;color:#475569;margin-top:5px;}
.stat-icon{position:absolute;top:14px;right:16px;font-size:22px;opacity:.12;}
.section-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;}
.section-title{font-family:var(--font-head);font-size:16px;font-weight:700;color:#fff;}
.section-link{font-family:var(--font-mono);font-size:10px;letter-spacing:1px;text-transform:uppercase;color:var(--accent);text-decoration:none;}
.section-link:hover{opacity:.7;}
.table-wrap{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;margin-bottom:28px;}
table{width:100%;border-collapse:collapse;}
thead th{padding:12px 16px;font-family:var(--font-mono);font-size:9.5px;letter-spacing:2px;text-transform:uppercase;color:#334155;text-align:left;border-bottom:1px solid var(--border);background:rgba(255,255,255,.02);}
tbody td{padding:13px 16px;font-size:13.5px;border-bottom:1px solid rgba(255,255,255,.04);}
tbody tr:last-child td{border-bottom:none;}
tbody tr:hover td{background:rgba(255,255,255,.025);}
.td-company{font-weight:600;color:#e2e8f0;}
.td-role{color:#64748b;font-size:12.5px;}
.td-pkg{font-family:var(--font-mono);font-size:12px;color:#fbbf24;}
.td-date{font-family:var(--font-mono);font-size:12px;color:#475569;}
.drives-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:28px;}
.drive-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:18px;position:relative;overflow:hidden;transition:border-color .2s,transform .2s;}
.drive-card:hover{border-color:rgba(59,130,246,.3);transform:translateY(-2px);}
.drive-card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,var(--accent),#8b5cf6);}
.dc-company{font-family:var(--font-head);font-size:14px;font-weight:700;color:#fff;margin-bottom:2px;}
.dc-role{font-size:12px;color:#64748b;margin-bottom:10px;}
.dc-pkg{display:inline-block;font-family:var(--font-mono);font-size:11px;background:rgba(251,191,36,.1);border:1px solid rgba(251,191,36,.25);color:#fbbf24;padding:2px 10px;border-radius:20px;margin-bottom:10px;}
.dc-date{font-family:var(--font-mono);font-size:11px;color:#334155;}
.empty{text-align:center;padding:40px 20px;color:#334155;font-size:13.5px;}
@media(max-width:900px){.stats-grid{grid-template-columns:repeat(2,1fr)}.drives-grid{grid-template-columns:1fr 1fr}}
.drives-grid{grid-template-columns:1fr}.content{padding:16px}}
</style>
</head><body>
<?php include '_sidebar.php'; ?>
<main class="main">
  <div class="topbar">
    <button class="hamburger" id="hamburger" aria-label="Toggle menu" ><span></span><span></span><span></span></button>
    <div class="topbar-title">Welcome back, <?=htmlspecialchars(explode(' ',$_SESSION['name'])[0],ENT_QUOTES,'UTF-8')?> 👋</div>
    <div class="topbar-date"><?=date('D, d M Y')?></div>
  </div>
  <div class="content">
    <?php show_flash(); ?>
    <?php if(!$has_resume):?>
    <div class="banner">⚠&nbsp;<span>Resume not uploaded — <a href="profile.php">upload it now</a> to apply for drives.</span></div>
    <?php endif;?>
    <div class="stats-grid">
      <div class="stat-card" style="--sc:#3b82f6"><div class="stat-label">Total Applications</div><div class="stat-value"><?=$total_apps?></div><div class="stat-icon">📋</div></div>
      <div class="stat-card" style="--sc:#f59e0b"><div class="stat-label">Shortlisted</div><div class="stat-value"><?=$stats['shortlisted']?></div><div class="stat-icon">⭐</div></div>
      <div class="stat-card" style="--sc:#06b6d4"><div class="stat-label">Open Drives</div><div class="stat-value"><?=$open_drives?></div><div class="stat-sub">Eligible &amp; unapplied</div><div class="stat-icon">📅</div></div>
      <div class="stat-card" style="--sc:#10b981">
        <div class="stat-label">Placement Status</div>
        <?php if($placed_company):?><div class="stat-value" style="font-size:16px;color:#34d399">🎉 Placed</div><div class="stat-sub"><?=htmlspecialchars($placed_company,ENT_QUOTES,'UTF-8')?></div>
        <?php else:?><div class="stat-value" style="font-size:16px;color:#475569;font-weight:600">In Progress</div><?php endif;?>
        <div class="stat-icon">🏆</div>
      </div>
    </div>

    <div class="section-head"><div class="section-title">Recent Applications</div><a href="my_applications.php" class="section-link">View all →</a></div>
    <div class="table-wrap">
      <?php if(empty($recent_apps)):?><div class="empty">📭 No applications yet. <a href="drives.php" style="color:var(--accent)">Browse Drives →</a></div>
      <?php else:?>
      <table><thead><tr><th>Company</th><th>Role</th><th>Package</th><th>Applied On</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach($recent_apps as $app):?>
      <tr>
        <td class="td-company"><?=htmlspecialchars($app['company'],ENT_QUOTES,'UTF-8')?></td>
        <td class="td-role"><?=htmlspecialchars($app['job_role'],ENT_QUOTES,'UTF-8')?></td>
        <td class="td-pkg">₹<?=number_format($app['package_lpa'],2)?> LPA</td>
        <td class="td-date"><?=date('d M Y',strtotime($app['applied_at']))?></td>
        <td><span class="pill pill-<?=$app['status']?>"><?=ucfirst($app['status'])?></span></td>
      </tr>
      <?php endforeach;?>
      </tbody></table>
      <?php endif;?>
    </div>

    <div class="section-head"><div class="section-title">Drives You Can Apply To</div><a href="drives.php" class="section-link">View all →</a></div>
    <?php if(empty($preview_drives)):?>
    <div class="empty" style="background:var(--surface);border:1px solid var(--border);border-radius:14px">🔍 No eligible drives open right now.</div>
    <?php else:?>
    <div class="drives-grid">
      <?php foreach($preview_drives as $drv):?>
      <div class="drive-card">
        <span class="pill pill-<?=$drv['status']?>" style="position:absolute;top:14px;right:14px"><?=ucfirst($drv['status'])?></span>
        <div class="dc-company"><?=htmlspecialchars($drv['company'],ENT_QUOTES,'UTF-8')?></div>
        <div class="dc-role"><?=htmlspecialchars($drv['job_role'],ENT_QUOTES,'UTF-8')?></div>
        <div class="dc-pkg">₹<?=number_format($drv['package_lpa'],2)?> LPA</div>
        <div class="dc-date">📅 <?=date('d M Y',strtotime($drv['drive_date']))?></div>
        <a href="drives.php" style="display:inline-block;margin-top:12px;font-family:var(--font-mono);font-size:10px;letter-spacing:1px;text-transform:uppercase;color:var(--accent);text-decoration:none;">Apply →</a>
      </div>
      <?php endforeach;?>
    </div>
    <?php endif;?>
  </div>
</main>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<script src="../assets/js/main.js"></script>
</body></html>
