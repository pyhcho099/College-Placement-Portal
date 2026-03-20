<?php
/**
 * Admin Sidebar Partial
 * Requires: $active_nav (string)
 */
$_nav   = $active_nav ?? '';
$_ini   = strtoupper(substr($_SESSION['name'] ?? 'A', 0, 1));
$_aname = htmlspecialchars($_SESSION['name'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<style>
.sidebar{width:var(--sidebar-w);background:var(--surface);border-right:1px solid var(--border);padding:24px 0;flex-shrink:0;display:flex;flex-direction:column;position:sticky;top:0;height:100vh;overflow-y:auto;}
.sb-brand{padding:0 24px 22px;border-bottom:1px solid var(--border);margin-bottom:14px;}
.sb-brand-title{font-family:var(--font-head);font-size:17px;font-weight:800;color:#fff;letter-spacing:-.3px;}
.sb-brand-sub{font-family:var(--font-mono);font-size:9px;letter-spacing:2.5px;color:#334155;text-transform:uppercase;margin-top:4px;}
.sb-sect{font-family:var(--font-mono);font-size:9px;letter-spacing:2px;color:var(--violet);text-transform:uppercase;padding:0 24px;margin-bottom:6px;}
.nav-item{display:flex;align-items:center;gap:10px;padding:10px 24px;color:#4e6080;text-decoration:none;font-size:13.5px;font-weight:500;transition:all .15s;border-left:3px solid transparent;}
.nav-item:hover{color:var(--text);background:rgba(255,255,255,.04);}
.nav-item.active{color:#fff;background:rgba(139,92,246,.13);border-left-color:var(--violet);}
.ni{width:18px;text-align:center;font-size:15px;}
.sb-footer{margin-top:auto;padding:16px 24px;border-top:1px solid var(--border);}
.user-chip{display:flex;align-items:center;gap:10px;}
.user-avatar{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#8b5cf6,#3b82f6);display:flex;align-items:center;justify-content:center;font-family:var(--font-head);font-size:14px;font-weight:800;color:#fff;flex-shrink:0;}
.user-name{color:var(--text);font-weight:500;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:140px;}
.user-lbl{font-family:var(--font-mono);font-size:9px;color:#334155;letter-spacing:1px;text-transform:uppercase;}
.logout-btn{display:inline-flex;align-items:center;gap:6px;margin-top:12px;font-family:var(--font-mono);font-size:10px;letter-spacing:1.5px;color:#334155;text-decoration:none;text-transform:uppercase;transition:color .15s;}
.logout-btn:hover{color:var(--red);}
</style>
<aside class="sidebar">
  <div class="sb-brand">
    <div class="sb-brand-title">🎓 Portal</div>
    <div class="sb-brand-sub">Admin Panel</div>
  </div>
  <div class="sb-sect">Manage</div>
  <a href="dashboard.php"  class="nav-item <?= $_nav==='dashboard'  ?'active':'' ?>"><span class="ni">⊞</span> Dashboard</a>
  <a href="companies.php"  class="nav-item <?= $_nav==='companies'  ?'active':'' ?>"><span class="ni">🏢</span> Companies</a>
  <a href="drives.php"     class="nav-item <?= $_nav==='drives'     ?'active':'' ?>"><span class="ni">📅</span> Drives</a>
  <a href="students.php"   class="nav-item <?= $_nav==='students'   ?'active':'' ?>"><span class="ni">👥</span> Students</a>
  <a href="report.php"     class="nav-item <?= $_nav==='report'     ?'active':'' ?>"><span class="ni">📊</span> Report</a>
  <a href="users.php"      class="nav-item <?= $_nav==='users'      ?'active':'' ?>"><span class="ni">⚙</span> Users</a>
  <div class="sb-footer">
    <div class="user-chip">
      <div class="user-avatar"><?= $_ini ?></div>
      <div>
        <div class="user-name"><?= $_aname ?></div>
        <div class="user-lbl">Administrator</div>
      </div>
    </div>
    <a href="../logout.php" class="logout-btn">⏻ Sign out</a>
  </div>
</aside>
