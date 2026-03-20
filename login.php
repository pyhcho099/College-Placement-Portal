<?php
/**
 * Placement Portal — Login Page
 * File : login.php
 */

session_start();

// Already logged in → redirect to their dashboard
if (!empty($_SESSION['user_id'])) {
    $dest = match($_SESSION['role']) {
        'admin'   => 'admin/dashboard.php',
        'tpo'     => 'tpo/dashboard.php',
        default   => 'student/dashboard.php',
    };
    header("Location: $dest");
    exit;
}

// Flash from register success
require_once 'flash.php';

$show_error = isset($_GET['error']) && $_GET['error'] === '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In — Placement Portal</title>
  <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>

  <!-- Animated background -->
  <div class="bg">
    <div class="bg-orb bg-orb-1"></div>
    <div class="bg-orb bg-orb-2"></div>
    <div class="bg-orb bg-orb-3"></div>
    <div class="bg-grid"></div>
    <div class="bg-noise"></div>
  </div>

  <div class="auth-wrap">

    <!-- Flash message (from register redirect) -->
    <?php show_flash(); ?>

    <div class="auth-card">

      <!-- Brand -->
      <div class="auth-brand">
        <div class="auth-brand-icon">🎓</div>
        <div class="auth-brand-title">Placement Portal</div>
        <div class="auth-brand-sub">Campus Recruitment System</div>
      </div>

      <!-- Error alert -->
      <?php if ($show_error): ?>
        <div class="alert alert-error">
          <span class="alert-icon">✕</span>
          <span class="alert-text">Invalid email or password. Please try again.</span>
        </div>
      <?php endif; ?>

      <!-- Login Form -->
      <form method="POST" action="actions/login_action.php" id="loginForm" novalidate>

        <div class="field" id="f-email">
          <label for="email">Email Address</label>
          <div class="field-wrap">
            <input
              type="email"
              id="email"
              name="email"
              placeholder="you@example.com"
              autocomplete="email"
              required
              value="<?= htmlspecialchars($_GET['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >
          </div>
          <span class="field-error">⚠ Please enter a valid email address.</span>
        </div>

        <div class="field" id="f-password">
          <label for="password">Password</label>
          <div class="field-wrap has-toggle">
            <input
              type="password"
              id="password"
              name="password"
              placeholder="••••••••"
              autocomplete="current-password"
              required
            >
            <button type="button" class="pw-toggle" id="pwToggle" aria-label="Toggle password visibility">
              <svg id="eyeOpen" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
              </svg>
              <svg id="eyeClosed" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="display:none">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.969 9.969 0 011.63-3.255M9.88 9.88a3 3 0 104.24 4.24M3 3l18 18"/>
              </svg>
            </button>
          </div>
          <span class="field-error">⚠ Password is required.</span>
        </div>

        <div class="field-check">
          <input type="checkbox" id="remember" name="remember" value="1">
          <label for="remember">Keep me signed in</label>
        </div>

        <button type="submit" class="btn-primary" id="submitBtn">
          Sign In →
        </button>

      </form>

      <div class="auth-footer">
        New student? <a href="register.php">Create an account</a>
      </div>

    </div><!-- .auth-card -->

    <!-- Quick credentials hint (dev mode — remove in production) -->
    <div style="margin-top:20px; text-align:center; font-family:'JetBrains Mono',monospace; font-size:10px; color:#1e293b; letter-spacing:1px; line-height:2;">
      ADMIN: admin@portal.com / Admin@123 &nbsp;·&nbsp;
      STUDENT: arjun@student.com / Student@1
    </div>

  </div><!-- .auth-wrap -->

<script>
// ── Password show/hide toggle ──────────────────────────────
const pwInput  = document.getElementById('password');
const pwToggle = document.getElementById('pwToggle');
const eyeOpen  = document.getElementById('eyeOpen');
const eyeClosed= document.getElementById('eyeClosed');

pwToggle.addEventListener('click', () => {
  const isText = pwInput.type === 'text';
  pwInput.type = isText ? 'password' : 'text';
  eyeOpen.style.display  = isText ? 'block' : 'none';
  eyeClosed.style.display= isText ? 'none'  : 'block';
});

// ── Client-side validation ─────────────────────────────────
document.getElementById('loginForm').addEventListener('submit', function(e) {
  let valid = true;

  // Email
  const emailField = document.getElementById('f-email');
  const emailVal   = document.getElementById('email').value.trim();
  const emailOk    = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal);
  emailField.classList.toggle('has-error', !emailOk);
  if (!emailOk) valid = false;

  // Password
  const pwField = document.getElementById('f-password');
  const pwVal   = document.getElementById('password').value;
  const pwOk    = pwVal.length > 0;
  pwField.classList.toggle('has-error', !pwOk);
  if (!pwOk) valid = false;

  if (!valid) {
    e.preventDefault();
    return;
  }

  // Loading state
  const btn = document.getElementById('submitBtn');
  btn.textContent = 'Signing in…';
  btn.disabled = true;
  btn.style.opacity = '0.7';
});

// Clear error state on input
['email', 'password'].forEach(id => {
  document.getElementById(id).addEventListener('input', function() {
    this.closest('.field').classList.remove('has-error');
  });
});
</script>

</body>
</html>
