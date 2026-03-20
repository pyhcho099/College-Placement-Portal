<?php
/**
 * Placement Portal — Student Sidebar Partial
 * File  : student/_sidebar.php
 * Requires: $_SESSION['name'], $active_nav (string: dashboard|profile|drives|applications)
 */
$_nav     = $active_nav ?? '';
$_initial = strtoupper(substr($_SESSION['name'] ?? 'S', 0, 1));
$_sname   = htmlspecialchars($_SESSION['name'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<style>
.sidebar{width:var(--sidebar-w);background:var(--surface);border-right:1px solid var(--border);padding:24px 0;flex-shrink:0;display:flex;flex-direction:column;position:sticky;top:0;height:100vh;overflow-y:auto;}
.sb-brand{padding:0 24px 22px;border-bottom:1px solid var(--border);margin-bottom:14px;}
.sb-brand-title{font-family:var(--font-head);font-size:17px;font-weight:800;color:#fff;letter-spacing:-0.3px;}
.sb-brand-sub{font-family:var(--font-mono);font-size:9px;letter-spacing:2.5px;color:#334155;text-transform:uppercase;margin-top:4px;}
.sb-sect{font-family:var(--font-mono);font-size:9px;letter-spacing:2px;color:var(--accent);text-transform:uppercase;padding:0 24px;margin-bottom:6px;}
.nav-item{display:flex;align-items:center;gap:10px;padding:10px 24px;color:#4e6080;text-decoration:none;font-size:13.5px;font-weight:500;transition:all .15s;border-left:3px solid transparent;}
.nav-item:hover{color:var(--text);background:rgba(255,255,255,.04);border-left-color:rgba(255,255,255,.1);}
.nav-item.active{color:#fff;background:rgba(59,130,246,.13);border-left-color:var(--accent);}
.ni{width:18px;text-align:center;font-size:15px;}
.sb-footer{margin-top:auto;padding:16px 24px;border-top:1px solid var(--border);}
.user-chip{display:flex;align-items:center;gap:10px;}
.user-avatar{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#3b82f6,#06b6d4);display:flex;align-items:center;justify-content:center;font-family:var(--font-head);font-size:14px;font-weight:800;color:#fff;flex-shrink:0;}
.user-name{color:var(--text);font-weight:500;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:140px;}
.user-lbl{font-family:var(--font-mono);font-size:9px;color:#334155;letter-spacing:1px;text-transform:uppercase;}
.logout-btn{display:inline-flex;align-items:center;gap:6px;margin-top:12px;font-family:var(--font-mono);font-size:10px;letter-spacing:1.5px;color:#334155;text-decoration:none;text-transform:uppercase;transition:color .15s;}
.logout-btn:hover{color:var(--red);}
</style>
<aside class="sidebar">
  <div class="sb-brand">
    <div class="sb-brand-title">🎓 Portal</div>
    <div class="sb-brand-sub">Student Panel</div>
  </div>
  <div class="sb-sect">Navigate</div>
  <a href="dashboard.php"       class="nav-item <?= $_nav==='dashboard'    ?'active':'' ?>"><span class="ni">⊞</span> Dashboard</a>
  <a href="profile.php"         class="nav-item <?= $_nav==='profile'      ?'active':'' ?>"><span class="ni">👤</span> My Profile</a>
  <a href="drives.php"          class="nav-item <?= $_nav==='drives'       ?'active':'' ?>"><span class="ni">📅</span> Browse Drives</a>
  <a href="my_applications.php" class="nav-item <?= $_nav==='applications' ?'active':'' ?>"><span class="ni">📋</span> My Applications</a>
  <div class="sb-footer">
    <div class="user-chip">
      <div class="user-avatar"><?= $_initial ?></div>
      <div>
        <div class="user-name"><?= $_sname ?></div>
        <div class="user-lbl">Student</div>
      </div>
    </div>
    <a href="../logout.php" class="logout-btn">⏻ Sign out</a>
  </div>
</aside>
