<?php
require_once '../auth_guard.php'; auth_guard('student');
require_once '../db.php'; require_once '../flash.php';
$uid=(int)$_SESSION['user_id'];
$stmt=$conn->prepare("SELECT u.name,u.email,u.department,s.reg_no,s.cgpa,s.backlogs,s.tenth_pct,s.twelth_pct,s.skills,s.resume_path FROM users u JOIN students s ON s.user_id=u.id WHERE u.id=?");
$stmt->bind_param('i',$uid);$stmt->execute();$p=$stmt->get_result()->fetch_assoc();$stmt->close();
$resume_filename=$p['resume_path']?basename($p['resume_path']):null;
$active_nav='profile';
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Profile — Placement Portal</title><link rel="stylesheet" href="../assets/css/main.css">
<style>
body{display:flex;min-height:100vh;font-family:var(--font-body);background:var(--bg);color:var(--text);}
.main{flex:1;overflow-y:auto;min-width:0;}
.topbar{padding:20px 32px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;background:rgba(12,15,26,.95);backdrop-filter:blur(12px);z-index:10;}
.topbar-title{font-family:var(--font-head);font-size:22px;font-weight:800;color:#fff;}
.content{padding:28px 32px;max-width:760px;}
.section{background:var(--surface);border:1px solid var(--border);border-radius:16px;padding:28px;margin-bottom:24px;}
.section-title{font-family:var(--font-head);font-size:16px;font-weight:700;color:#fff;margin-bottom:4px;}
.section-sub{font-size:12.5px;color:#334155;margin-bottom:22px;}
.info-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px 24px;}
.info-item label{display:block;font-family:var(--font-mono);font-size:9.5px;letter-spacing:2px;text-transform:uppercase;color:#334155;margin-bottom:5px;}
.info-value{font-size:14px;color:#94a3b8;padding:10px 14px;background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06);border-radius:8px;}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px 20px;}
.field label{display:block;font-family:var(--font-mono);font-size:9.5px;letter-spacing:1.5px;text-transform:uppercase;color:#475569;margin-bottom:7px;}
.field input,.field textarea{width:100%;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.1);border-radius:10px;padding:11px 14px;font-family:var(--font-body);font-size:14px;color:#e2e8f0;outline:none;transition:border-color .2s,box-shadow .2s;}
.field input:focus,.field textarea:focus{border-color:var(--accent);background:rgba(59,130,246,.06);box-shadow:0 0 0 3px rgba(59,130,246,.12);}
.field textarea{resize:vertical;min-height:72px;}
.field-full{grid-column:1/-1;}
.field-hint{font-size:11px;color:#334155;margin-top:5px;}
.btn-save{padding:11px 28px;background:linear-gradient(135deg,#3b82f6,#2563eb);border:none;border-radius:10px;color:#fff;font-family:var(--font-head);font-size:14px;font-weight:700;cursor:pointer;transition:all .2s;margin-top:20px;}
.btn-save:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(59,130,246,.35);}
.resume-current{display:flex;align-items:center;gap:12px;background:rgba(16,185,129,.08);border:1px solid rgba(16,185,129,.2);border-radius:10px;padding:12px 16px;margin-bottom:14px;}
.resume-name{font-family:var(--font-mono);font-size:12px;color:#34d399;}
.resume-view{margin-left:auto;font-family:var(--font-mono);font-size:10px;letter-spacing:1px;text-transform:uppercase;color:var(--accent);text-decoration:none;padding:5px 12px;border:1px solid rgba(59,130,246,.3);border-radius:6px;transition:all .15s;}
.resume-view:hover{background:rgba(59,130,246,.1);}
.file-area{position:relative;}
.file-hidden{position:absolute;opacity:0;width:0;height:0;}
.file-btn{display:inline-flex;align-items:center;gap:8px;padding:10px 18px;background:rgba(255,255,255,.05);border:1px dashed rgba(255,255,255,.15);border-radius:10px;cursor:pointer;font-size:13.5px;color:#64748b;transition:all .2s;}
.file-btn:hover{border-color:var(--accent);color:var(--accent);background:rgba(59,130,246,.06);}
.file-name{font-family:var(--font-mono);font-size:12px;color:#64748b;margin-top:8px;min-height:18px;}
.file-error{font-size:12px;color:var(--red);margin-top:6px;display:none;}
.btn-upload{padding:10px 24px;background:rgba(16,185,129,.15);border:1px solid rgba(16,185,129,.3);border-radius:10px;color:#34d399;font-family:var(--font-head);font-size:14px;font-weight:700;cursor:pointer;transition:all .2s;margin-top:14px;}
.btn-upload:hover{background:rgba(16,185,129,.25);}
.btn-upload:disabled{opacity:.4;cursor:not-allowed;}
.info-grid{grid-template-columns:1fr}.content{padding:16px}}
</style></head><body>
<?php include '_sidebar.php'; ?>
<main class="main">
  <div class="topbar">
    <button class="hamburger" id="hamburger" aria-label="Toggle menu" ><span></span><span></span><span></span></button><div class="topbar-title">My Profile</div></div>
  <div class="content">
    <?php show_flash(); ?>
    <div class="section">
      <div class="section-title">Account Information</div>
      <div class="section-sub">Set at registration and cannot be changed.</div>
      <div class="info-grid">
        <div class="info-item"><label>Full Name</label><div class="info-value"><?=htmlspecialchars($p['name'],ENT_QUOTES,'UTF-8')?></div></div>
        <div class="info-item"><label>Email</label><div class="info-value"><?=htmlspecialchars($p['email'],ENT_QUOTES,'UTF-8')?></div></div>
        <div class="info-item"><label>Department</label><div class="info-value"><?=htmlspecialchars($p['department'],ENT_QUOTES,'UTF-8')?></div></div>
        <div class="info-item"><label>Register No</label><div class="info-value" style="font-family:var(--font-mono);letter-spacing:1px"><?=htmlspecialchars($p['reg_no'],ENT_QUOTES,'UTF-8')?></div></div>
      </div>
    </div>
    <div class="section">
      <div class="section-title">Academic Details</div>
      <div class="section-sub">Used for placement eligibility filtering.</div>
      <form method="POST" action="../actions/update_profile.php" novalidate>
        <div class="form-grid">
          <div class="field"><label>CGPA (0–10)</label><input type="number" name="cgpa" min="0" max="10" step="0.01" value="<?=htmlspecialchars($p['cgpa'],ENT_QUOTES,'UTF-8')?>" required></div>
          <div class="field"><label>Active Backlogs</label><input type="number" name="backlogs" min="0" max="20" step="1" value="<?=htmlspecialchars($p['backlogs'],ENT_QUOTES,'UTF-8')?>" required></div>
          <div class="field"><label>10th Percentage</label><input type="number" name="tenth_pct" min="0" max="100" step="0.01" value="<?=htmlspecialchars($p['tenth_pct'],ENT_QUOTES,'UTF-8')?>" required></div>
          <div class="field"><label>12th / Diploma %</label><input type="number" name="twelth_pct" min="0" max="100" step="0.01" value="<?=htmlspecialchars($p['twelth_pct'],ENT_QUOTES,'UTF-8')?>" required></div>
          <div class="field field-full"><label>Skills <span style="color:#334155;font-size:9px">(optional, comma-separated)</span></label><textarea name="skills" maxlength="500"><?=htmlspecialchars($p['skills']??'',ENT_QUOTES,'UTF-8')?></textarea><div class="field-hint">e.g. Java, Python, MySQL, React</div></div>
        </div>
        <button type="submit" class="btn-save">Save Changes</button>
      </form>
    </div>
    <div class="section">
      <div class="section-title">Resume</div>
      <div class="section-sub">PDF only · Max 2 MB · Shared with recruiters when you apply.</div>
      <?php if($resume_filename):?>
      <div class="resume-current">
        <span style="font-size:22px">📄</span>
        <div>
          <div class="resume-name"><?=htmlspecialchars($resume_filename,ENT_QUOTES,'UTF-8')?></div>
          <div style="font-size:11px;color:#334155;margin-top:2px">Current resume on file</div>
        </div>
        <a href="../view_resume.php" target="_blank" class="resume-view">View PDF</a>
      </div>
      <div style="font-size:12px;color:#334155;margin-bottom:14px">Uploading a new file will replace the current resume.</div>
      <?php endif;?>
      <form method="POST" action="../actions/upload_resume.php" enctype="multipart/form-data" id="resumeForm">
        <div class="file-area">
          <input type="file" name="resume" id="resumeInput" accept=".pdf,application/pdf" class="file-hidden">
          <label for="resumeInput" class="file-btn"><span>📁</span> <?=$resume_filename?'Replace PDF':'Choose PDF File'?></label>
          <div class="file-name" id="fileName">No file chosen</div>
          <div class="file-error" id="fileError"></div>
        </div>
        <button type="submit" class="btn-upload" id="uploadBtn" disabled>Upload Resume</button>
      </form>
    </div>
  </div>
</main>
<script>
const resumeInput=document.getElementById('resumeInput');
const fileName=document.getElementById('fileName');
const fileError=document.getElementById('fileError');
const uploadBtn=document.getElementById('uploadBtn');
resumeInput.addEventListener('change',function(){
  fileError.style.display='none';fileError.textContent='';uploadBtn.disabled=true;
  if(!this.files||!this.files[0]){fileName.textContent='No file chosen';return;}
  const file=this.files[0];
  if(file.type!=='application/pdf'&&!file.name.toLowerCase().endsWith('.pdf')){
    fileError.textContent='✕ Only PDF files are accepted.';fileError.style.display='block';
    fileName.textContent='Invalid type';this.value='';return;
  }
  if(file.size>2097152){
    fileError.textContent='✕ Max file size is 2 MB.';fileError.style.display='block';
    fileName.textContent='File too large';this.value='';return;
  }
  fileName.textContent=file.name+' ('+(file.size/1024).toFixed(1)+' KB)';
  uploadBtn.disabled=false;
});
document.getElementById('resumeForm').addEventListener('submit',function(){
  uploadBtn.textContent='Uploading…';uploadBtn.disabled=true;uploadBtn.style.opacity='.7';
});
</script>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<script src="../assets/js/main.js"></script>
</body></html>