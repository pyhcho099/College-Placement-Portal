<?php
/**
 * Placement Portal — Student Registration
 * File : register.php
 *
 * Two-step registration form (Account Info → Academic Details).
 * Step navigation is handled client-side; both steps submit together.
 */

session_start();

// Already logged in
if (!empty($_SESSION['user_id'])) {
    header('Location: student/dashboard.php');
    exit;
}

require_once 'flash.php';

// Carry back any server-side errors passed via session
$errors = $_SESSION['reg_errors'] ?? [];
$old    = $_SESSION['reg_old']    ?? [];
unset($_SESSION['reg_errors'], $_SESSION['reg_old']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Account — Placement Portal</title>
  <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>

  <div class="bg">
    <div class="bg-orb bg-orb-1"></div>
    <div class="bg-orb bg-orb-2"></div>
    <div class="bg-orb bg-orb-3"></div>
    <div class="bg-grid"></div>
    <div class="bg-noise"></div>
  </div>

  <div class="auth-wrap">

    <?php show_flash(); ?>

    <div class="auth-card wide">

      <!-- Brand -->
      <div class="auth-brand">
        <div class="auth-brand-icon">🎓</div>
        <div class="auth-brand-title">Create Account</div>
        <div class="auth-brand-sub">Student Registration</div>
      </div>

      <!-- Step progress indicator -->
      <div class="step-progress">
        <div class="step-dot active" id="stepDot1">
          <div class="step-dot-circle">1</div>
          <div class="step-dot-label">Account</div>
        </div>
        <div class="step-line" id="stepLine"></div>
        <div class="step-dot" id="stepDot2">
          <div class="step-dot-circle">2</div>
          <div class="step-dot-label">Academics</div>
        </div>
      </div>

      <!-- Server-side error banner (only if redirected back) -->
      <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
          <span class="alert-icon">✕</span>
          <div class="alert-text">
            <?php foreach ($errors as $e): ?>
              <div><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <form method="POST" action="actions/register_action.php" id="regForm" novalidate>

        <!-- ══ STEP 1 — Account Info ══════════════════════════ -->
        <div id="step1">
          <div class="auth-section-title">Account Information</div>
          <div class="auth-section-sub">Your login credentials and personal details.</div>

          <div class="field <?= isset($errors['name']) ? 'has-error' : '' ?>" id="f-name">
            <label for="name">Full Name</label>
            <div class="field-wrap">
              <input type="text" id="name" name="name"
                     placeholder="e.g. Arjun Nair"
                     maxlength="100"
                     value="<?= htmlspecialchars($old['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                     autocomplete="name">
            </div>
            <span class="field-error">⚠ Name must be 2–100 letters and spaces only.</span>
          </div>

          <div class="field <?= isset($errors['email']) ? 'has-error' : '' ?>" id="f-email">
            <label for="email">Email Address</label>
            <div class="field-wrap">
              <input type="email" id="email" name="email"
                     placeholder="you@college.edu"
                     autocomplete="email"
                     value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <span class="field-error" id="emailErr">⚠ Please enter a valid email address.</span>
          </div>

          <div class="field <?= isset($errors['password']) ? 'has-error' : '' ?>" id="f-password">
            <label for="password">Password</label>
            <div class="field-wrap has-toggle">
              <input type="password" id="password" name="password"
                     placeholder="Min 8 chars with a number"
                     autocomplete="new-password">
              <button type="button" class="pw-toggle" id="pwToggle1" aria-label="Show password">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="eye-open">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                  <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="eye-closed" style="display:none">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.969 9.969 0 011.63-3.255M9.88 9.88a3 3 0 104.24 4.24M3 3l18 18"/>
                </svg>
              </button>
            </div>
            <!-- Password strength meter -->
            <div class="pw-strength" id="pwStrength">
              <div class="pw-strength-bar"><div class="pw-strength-fill" id="pwFill"></div></div>
              <div class="pw-strength-label" id="pwLabel">Enter a password</div>
            </div>
            <span class="field-error">⚠ Password must be at least 8 characters with a letter and number.</span>
          </div>

          <div class="field <?= isset($errors['confirm_password']) ? 'has-error' : '' ?>" id="f-confirm">
            <label for="confirm_password">Confirm Password</label>
            <div class="field-wrap has-toggle">
              <input type="password" id="confirm_password" name="confirm_password"
                     placeholder="Re-enter password"
                     autocomplete="new-password">
              <button type="button" class="pw-toggle" id="pwToggle2" aria-label="Show confirm password">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="eye-open">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                  <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="eye-closed" style="display:none">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.969 9.969 0 011.63-3.255M9.88 9.88a3 3 0 104.24 4.24M3 3l18 18"/>
                </svg>
              </button>
            </div>
            <span class="field-error">⚠ Passwords do not match.</span>
          </div>

          <div class="field <?= isset($errors['department']) ? 'has-error' : '' ?>" id="f-dept">
            <label for="department">Department</label>
            <div class="field-wrap">
              <select id="department" name="department">
                <option value="" disabled <?= empty($old['department']) ? 'selected' : '' ?>>Select your department</option>
                <?php foreach (['CS','IT','ECE','ME','EE','CE'] as $dept): ?>
                  <option value="<?= $dept ?>"
                    <?= (($old['department'] ?? '') === $dept) ? 'selected' : '' ?>>
                    <?= $dept ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <span class="field-error">⚠ Please select your department.</span>
          </div>

          <button type="button" class="btn-primary" id="nextBtn">
            Continue to Academic Details →
          </button>

        </div><!-- #step1 -->

        <!-- ══ STEP 2 — Academic Details ═════════════════════ -->
        <div id="step2" style="display:none">
          <div class="auth-section-title">Academic Details</div>
          <div class="auth-section-sub">Used for placement eligibility filtering.</div>

          <div class="field <?= isset($errors['reg_no']) ? 'has-error' : '' ?>" id="f-regno">
            <label for="reg_no">Register Number</label>
            <div class="field-wrap">
              <input type="text" id="reg_no" name="reg_no"
                     placeholder="e.g. KTU21CS001"
                     maxlength="25"
                     value="<?= htmlspecialchars($old['reg_no'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                     style="font-family:'JetBrains Mono',monospace; letter-spacing:1px;">
            </div>
            <span class="field-error" id="regNoErr">⚠ Register number is required (max 25 alphanumeric chars).</span>
          </div>

          <div class="field-grid">
            <div class="field <?= isset($errors['cgpa']) ? 'has-error' : '' ?>" id="f-cgpa">
              <label for="cgpa">CGPA</label>
              <div class="field-wrap">
                <input type="number" id="cgpa" name="cgpa"
                       placeholder="e.g. 8.50"
                       min="0" max="10" step="0.01"
                       value="<?= htmlspecialchars($old['cgpa'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
              </div>
              <span class="field-error">⚠ CGPA must be between 0 and 10.</span>
            </div>

            <div class="field <?= isset($errors['backlogs']) ? 'has-error' : '' ?>" id="f-backlogs">
              <label for="backlogs">Active Backlogs</label>
              <div class="field-wrap">
                <input type="number" id="backlogs" name="backlogs"
                       placeholder="0"
                       min="0" max="20" step="1"
                       value="<?= htmlspecialchars($old['backlogs'] ?? '0', ENT_QUOTES, 'UTF-8') ?>">
              </div>
              <span class="field-error">⚠ Backlogs must be 0–20.</span>
            </div>
          </div>

          <div class="field-grid">
            <div class="field <?= isset($errors['tenth_pct']) ? 'has-error' : '' ?>" id="f-tenth">
              <label for="tenth_pct">10th Percentage (%)</label>
              <div class="field-wrap">
                <input type="number" id="tenth_pct" name="tenth_pct"
                       placeholder="e.g. 89.50"
                       min="0" max="100" step="0.01"
                       value="<?= htmlspecialchars($old['tenth_pct'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
              </div>
              <span class="field-error">⚠ Enter a percentage between 0 and 100.</span>
            </div>

            <div class="field <?= isset($errors['twelth_pct']) ? 'has-error' : '' ?>" id="f-twelth">
              <label for="twelth_pct">12th / Diploma (%)</label>
              <div class="field-wrap">
                <input type="number" id="twelth_pct" name="twelth_pct"
                       placeholder="e.g. 87.00"
                       min="0" max="100" step="0.01"
                       value="<?= htmlspecialchars($old['twelth_pct'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
              </div>
              <span class="field-error">⚠ Enter a percentage between 0 and 100.</span>
            </div>
          </div>

          <button type="submit" class="btn-primary" id="submitBtn">
            Create Account →
          </button>
          <button type="button" class="btn-secondary" id="backBtn">
            ← Back to Account Info
          </button>

        </div><!-- #step2 -->

      </form>

      <div class="auth-footer">
        Already have an account? <a href="login.php">Sign in</a>
      </div>

    </div><!-- .auth-card -->
  </div><!-- .auth-wrap -->

<script>
// ── Step navigation ────────────────────────────────────────
const step1    = document.getElementById('step1');
const step2    = document.getElementById('step2');
const stepDot1 = document.getElementById('stepDot1');
const stepDot2 = document.getElementById('stepDot2');
const stepLine = document.getElementById('stepLine');

function showStep(n) {
  step1.style.display = n === 1 ? 'block' : 'none';
  step2.style.display = n === 2 ? 'block' : 'none';
  if (n === 1) {
    stepDot1.classList.add('active');    stepDot1.classList.remove('done');
    stepDot2.classList.remove('active','done');
    stepLine.classList.remove('done');
  } else {
    stepDot1.classList.remove('active'); stepDot1.classList.add('done');
    stepDot2.classList.add('active');
    stepLine.classList.add('done');
  }
}

// On page load: if there are server errors about step-2 fields,
// go straight to step 2
<?php if (!empty($errors) && (isset($errors['reg_no']) || isset($errors['cgpa']) || isset($errors['backlogs']))): ?>
  showStep(2);
<?php else: ?>
  showStep(1);
<?php endif; ?>

document.getElementById('backBtn').addEventListener('click', () => showStep(1));

// ── Password show/hide toggles ─────────────────────────────
function makePwToggle(btnId, inputId) {
  const btn   = document.getElementById(btnId);
  const input = document.getElementById(inputId);
  btn.addEventListener('click', () => {
    const isText = input.type === 'text';
    input.type = isText ? 'password' : 'text';
    btn.querySelector('.eye-open').style.display  = isText ? 'block' : 'none';
    btn.querySelector('.eye-closed').style.display= isText ? 'none'  : 'block';
  });
}
makePwToggle('pwToggle1', 'password');
makePwToggle('pwToggle2', 'confirm_password');

// ── Password strength meter ────────────────────────────────
const pwInput  = document.getElementById('password');
const pwFill   = document.getElementById('pwFill');
const pwLabel  = document.getElementById('pwLabel');
const pwMeter  = document.getElementById('pwStrength');

pwInput.addEventListener('input', function() {
  const v = this.value;
  pwMeter.classList.toggle('visible', v.length > 0);

  let score = 0;
  if (v.length >= 8)                     score++;
  if (/[A-Za-z]/.test(v))               score++;
  if (/[0-9]/.test(v))                  score++;
  if (/[^A-Za-z0-9]/.test(v))           score++;

  const configs = [
    { w:'0%',   bg:'#ef4444', label:'Too short' },
    { w:'25%',  bg:'#ef4444', label:'Weak' },
    { w:'50%',  bg:'#f59e0b', label:'Fair' },
    { w:'75%',  bg:'#3b82f6', label:'Good' },
    { w:'100%', bg:'#10b981', label:'Strong ✓' },
  ];
  const cfg = configs[score] || configs[0];
  pwFill.style.width      = cfg.w;
  pwFill.style.background = cfg.bg;
  pwLabel.textContent     = cfg.label;
  pwLabel.style.color     = cfg.bg;
});

// ── Step 1 validation (Next button) ───────────────────────
document.getElementById('nextBtn').addEventListener('click', function() {
  let valid = true;

  // Name: 2–100 chars, only letters & spaces
  const nameField = document.getElementById('f-name');
  const nameVal   = document.getElementById('name').value.trim();
  const nameOk    = /^[A-Za-z\s]{2,100}$/.test(nameVal);
  nameField.classList.toggle('has-error', !nameOk);
  if (!nameOk) valid = false;

  // Email
  const emailField = document.getElementById('f-email');
  const emailVal   = document.getElementById('email').value.trim();
  const emailOk    = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal);
  emailField.classList.toggle('has-error', !emailOk);
  if (!emailOk) valid = false;

  // Password: min 8, has letter + number
  const pwField = document.getElementById('f-password');
  const pwVal   = document.getElementById('password').value;
  const pwOk    = pwVal.length >= 8 && /[A-Za-z]/.test(pwVal) && /[0-9]/.test(pwVal);
  pwField.classList.toggle('has-error', !pwOk);
  if (!pwOk) valid = false;

  // Confirm password
  const confField = document.getElementById('f-confirm');
  const confVal   = document.getElementById('confirm_password').value;
  const confOk    = confVal === pwVal && confVal.length > 0;
  confField.classList.toggle('has-error', !confOk);
  if (!confOk) valid = false;

  // Department
  const deptField = document.getElementById('f-dept');
  const deptVal   = document.getElementById('department').value;
  const deptOk    = deptVal !== '';
  deptField.classList.toggle('has-error', !deptOk);
  if (!deptOk) valid = false;

  if (valid) showStep(2);
});

// ── Full form validation (Submit) ──────────────────────────
document.getElementById('regForm').addEventListener('submit', function(e) {
  let valid = true;

  // Register number: alphanumeric, 1–25 chars
  const regField = document.getElementById('f-regno');
  const regVal   = document.getElementById('reg_no').value.trim();
  const regOk    = /^[A-Za-z0-9]{1,25}$/.test(regVal);
  regField.classList.toggle('has-error', !regOk);
  if (!regOk) valid = false;

  // CGPA
  const cgpaField = document.getElementById('f-cgpa');
  const cgpaVal   = parseFloat(document.getElementById('cgpa').value);
  const cgpaOk    = !isNaN(cgpaVal) && cgpaVal >= 0 && cgpaVal <= 10;
  cgpaField.classList.toggle('has-error', !cgpaOk);
  if (!cgpaOk) valid = false;

  // Backlogs
  const blField = document.getElementById('f-backlogs');
  const blVal   = parseInt(document.getElementById('backlogs').value, 10);
  const blOk    = !isNaN(blVal) && blVal >= 0 && blVal <= 20;
  blField.classList.toggle('has-error', !blOk);
  if (!blOk) valid = false;

  // 10th %
  const tenthField = document.getElementById('f-tenth');
  const tenthVal   = parseFloat(document.getElementById('tenth_pct').value);
  const tenthOk    = !isNaN(tenthVal) && tenthVal >= 0 && tenthVal <= 100;
  tenthField.classList.toggle('has-error', !tenthOk);
  if (!tenthOk) valid = false;

  // 12th %
  const twelthField = document.getElementById('f-twelth');
  const twelthVal   = parseFloat(document.getElementById('twelth_pct').value);
  const twelthOk    = !isNaN(twelthVal) && twelthVal >= 0 && twelthVal <= 100;
  twelthField.classList.toggle('has-error', !twelthOk);
  if (!twelthOk) valid = false;

  if (!valid) {
    e.preventDefault();
    return;
  }

  // Loading state
  const btn = document.getElementById('submitBtn');
  btn.textContent = 'Creating account…';
  btn.disabled = true;
  btn.style.opacity = '0.7';
});

// Clear error states on input
document.querySelectorAll('.field input, .field select').forEach(el => {
  el.addEventListener('input', function() {
    this.closest('.field').classList.remove('has-error');
  });
  el.addEventListener('change', function() {
    this.closest('.field').classList.remove('has-error');
  });
});
</script>

</body>
</html>
