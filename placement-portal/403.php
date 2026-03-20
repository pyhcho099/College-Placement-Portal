<?php
/**
 * College Placement Portal — 403 Access Denied
 * File  : 403.php
 */
http_response_code(403);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Access Denied — Placement Portal</title>
<style>
  @import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Epilogue:wght@400&display=swap');
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:'Epilogue',sans-serif; background:#080b12; color:#e2e8f0;
         display:flex; align-items:center; justify-content:center; min-height:100vh; }
  .box { text-align:center; padding:40px 32px; }
  .code { font-family:'Syne',sans-serif; font-size:96px; font-weight:800;
          background:linear-gradient(135deg,#ef4444,#f87171);
          -webkit-background-clip:text; -webkit-text-fill-color:transparent;
          background-clip:text; line-height:1; margin-bottom:16px; }
  h1 { font-family:'Syne',sans-serif; font-size:24px; color:#fff; margin-bottom:10px; }
  p  { color:#64748b; font-size:14px; margin-bottom:28px; }
  a  { color:#3b82f6; text-decoration:none; font-size:14px; border:1px solid rgba(59,130,246,0.3);
       padding:10px 24px; border-radius:8px; }
  a:hover { background:rgba(59,130,246,0.1); }
</style>
</head>
<body>
  <div class="box">
    <div class="code">403</div>
    <h1>Access Denied</h1>
    <p>You don't have permission to view this page.<br>Please log in with the correct account.</p>
    <a href="login.php">← Back to Login</a>
  </div>
</body>
</html>
