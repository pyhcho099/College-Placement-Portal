<?php
require_once '../auth_guard.php'; auth_guard('admin');
require_once '../db.php'; require_once '../flash.php';

$users = $conn->query(
  "SELECT u.id,u.name,u.email,u.role,u.department,u.created_at FROM users u ORDER BY u.created_at DESC"
)->fetch_all(MYSQLI_ASSOC);

$active_nav='users';
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Users — Placement Portal</title><link rel="stylesheet" href="../assets/css/main.css">
<style>
body{display:flex;min-height:100vh;font-family:var(--font-body);background:var(--bg);color:var(--text);}
.main{flex:1;overflow-y:auto;min-width:0;}
.topbar{padding:20px 32px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;background:rgba(12,15,26,.95);backdrop-filter:blur(12px);z-index:10;}
.topbar-title{font-family:var(--font-head);font-size:22px;font-weight:800;color:#fff;}
.topbar-meta{font-family:var(--font-mono);font-size:11px;color:#334155;}
.content{padding:28px 32px;}
.search-bar{margin-bottom:16px;}
.search-input{width:100%;max-width:400px;background:var(--surface);border:1px solid var(--border);border-radius:10px;padding:10px 16px;font-family:var(--font-body);font-size:14px;color:var(--text);outline:none;transition:border-color .2s;}
.search-input:focus{border-color:var(--violet);}
.table-wrap{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;}
.table-scroll{overflow-x:auto;}
table{width:100%;border-collapse:collapse;min-width:600px;}
thead th{padding:11px 14px;font-family:var(--font-mono);font-size:9px;letter-spacing:2px;text-transform:uppercase;color:#334155;text-align:left;border-bottom:1px solid var(--border);background:rgba(255,255,255,.02);}
tbody td{padding:12px 14px;font-size:13px;border-bottom:1px solid rgba(255,255,255,.04);vertical-align:middle;}
tbody tr:last-child td{border-bottom:none;}
tbody tr:hover td{background:rgba(255,255,255,.025);}
.td-mono{font-family:var(--font-mono);font-size:11.5px;color:#64748b;}
.role-pill{display:inline-block;font-family:var(--font-mono);font-size:9.5px;letter-spacing:1px;text-transform:uppercase;padding:3px 9px;border-radius:20px;border:1px solid;}
.role-admin{background:rgba(139,92,246,.12);border-color:rgba(139,92,246,.3);color:#a78bfa;}
.role-student{background:rgba(59,130,246,.1);border-color:rgba(59,130,246,.3);color:#60a5fa;}
.role-tpo{background:rgba(16,185,129,.1);border-color:rgba(16,185,129,.25);color:#34d399;}
.empty{text-align:center;padding:60px;color:#334155;font-size:13.5px;}
}
</style></head><body>
<?php include '_sidebar.php'; ?>
<main class="main">
  <div class="topbar">
    <button class="hamburger" id="hamburger" aria-label="Toggle menu" ><span></span><span></span><span></span></button>
    <div class="topbar-title">Users</div>
    <div class="topbar-meta"><?=count($users)?> total</div>
  </div>
  <div class="content">
    <?php show_flash(); ?>
    <div class="search-bar">
      <input type="text" class="search-input" id="search" placeholder="Search by name, email, role…" oninput="filterTable()">
    </div>
    <div class="table-wrap"><div class="table-scroll">
    <?php if(empty($users)):?>
    <div class="empty">No users found.</div>
    <?php else:?>
    <table id="usersTable">
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Department</th><th>Registered</th></tr></thead>
      <tbody>
      <?php foreach($users as $u):?>
      <tr>
        <td>
          <div style="display:flex;align-items:center;gap:10px">
            <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,#8b5cf6,#3b82f6);display:flex;align-items:center;justify-content:center;font-family:var(--font-head);font-size:13px;font-weight:800;color:#fff;flex-shrink:0"><?=strtoupper(substr($u['name'],0,1))?></div>
            <div style="font-weight:600;color:#e2e8f0"><?=htmlspecialchars($u['name'],ENT_QUOTES,'UTF-8')?></div>
          </div>
        </td>
        <td class="td-mono"><?=htmlspecialchars($u['email'],ENT_QUOTES,'UTF-8')?></td>
        <td><span class="role-pill role-<?=$u['role']?>"><?=$u['role']?></span></td>
        <td style="color:#64748b;font-size:12px"><?=htmlspecialchars($u['department']??'—',ENT_QUOTES,'UTF-8')?></td>
        <td class="td-mono"><?=date('d M Y',strtotime($u['created_at']))?></td>
      </tr>
      <?php endforeach;?>
      </tbody>
    </table>
    <?php endif;?>
    </div></div>
  </div>
</main>
<script>
function filterTable(){
  const q=document.getElementById('search').value.toLowerCase();
  document.querySelectorAll('#usersTable tbody tr').forEach(row=>{
    row.style.display=row.textContent.toLowerCase().includes(q)?'':'none';
  });
}
</script>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<script src="../assets/js/main.js"></script>
</body></html>