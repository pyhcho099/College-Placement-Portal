<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>College Placement Portal — Your Future, Engineered.</title>
  <meta name="description" content="A professional placement management portal for campus recruitment drives, student applications, and placement analytics.">
  <link rel="stylesheet" href="assets/css/landing.css">
</head>
<body>

  <!-- ═══════════════════════════════════════════════
       NAVBAR
       ═══════════════════════════════════════════════ -->
  <nav class="navbar" id="navbar">
    <div class="navbar-inner">
      <a href="#" class="nav-logo">
        <div class="nav-logo-icon">PP</div>
        Placement Portal
      </a>

      <ul class="nav-links" id="navLinks">
        <li><a href="#features">Features</a></li>
        <li><a href="#analytics">Analytics</a></li>
        <li><a href="login.php" class="nav-cta">Enter Portal →</a></li>
      </ul>

      <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation">
        <span></span><span></span><span></span>
      </button>
    </div>
  </nav>

  <!-- ═══════════════════════════════════════════════
       HERO
       ═══════════════════════════════════════════════ -->
  <section class="hero" id="hero">
    <!-- Animated orb background -->
    <div class="hero-bg">
      <div class="hero-orb hero-orb-1"></div>
      <div class="hero-orb hero-orb-2"></div>
      <div class="hero-orb hero-orb-3"></div>
    </div>
    <div class="hero-fade"></div>

    <div class="hero-content">
      <div class="hero-tag hero-animate hero-animate-1">Campus Recruitment Reimagined</div>

      <h1 class="hero-animate hero-animate-2">
        Your Future,<br>
        <span class="gradient-text">Engineered.</span>
      </h1>

      <p class="hero-sub hero-animate hero-animate-3">
        One portal. Three roles. Every placement drive orchestrated 
        with precision — from first application to final offer letter.
      </p>

      <a href="login.php" class="hero-cta hero-animate hero-animate-4">
        <span>Enter Portal</span>
        <span class="cta-arrow">→</span>
      </a>

      <!-- Glass UI preview card -->
      <div class="hero-glass-card hero-animate hero-animate-5">
        <div class="hero-glass-inner">
          <div class="hero-stat">
            <div class="stat-num">3</div>
            <div class="stat-label">User Roles</div>
          </div>
          <div class="hero-stat">
            <div class="stat-num">7</div>
            <div class="stat-label">DB Tables</div>
          </div>
          <div class="hero-stat">
            <div class="stat-num">∞</div>
            <div class="stat-label">Possibilities</div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ═══════════════════════════════════════════════
       FEATURES — ZIG-ZAG
       ═══════════════════════════════════════════════ -->
  <section class="features section" id="features">
    <div class="section-label">Features</div>
    <h2 class="section-title">Total control.<br>Days, not months.</h2>
    <p class="section-subtitle">
      Every workflow — from company onboarding to final placement — distilled into 
      a clean, role-separated interface that just works.
    </p>

    <!-- Row 1: Admin power (text left, media right) -->
    <div class="feature-row reveal">
      <div class="feature-text">
        <span class="feature-badge admin-badge">Admin</span>
        <h3>Command everything.<br>Miss nothing.</h3>
        <p>
          Manage companies, schedule drives, define rounds, publish results — 
          all from a dense-data dashboard built for speed. No page reloads. 
          No wasted clicks.
        </p>
        <ul class="feature-list">
          <li><span class="check red">✓</span> CRUD companies with eligibility criteria</li>
          <li><span class="check red">✓</span> Live AJAX drive status toggles</li>
          <li><span class="check red">✓</span> Per-round pass/fail with bulk actions</li>
          <li><span class="check red">✓</span> Printable placement reports</li>
        </ul>
      </div>
      <div class="feature-media">
        <div class="feature-media-inner glass">
          <div class="media-placeholder">
            <div style="font-size: 48px; margin-bottom: 12px; opacity: 0.3;">⚡</div>
            Admin Dashboard Preview
          </div>
        </div>
      </div>
    </div>

    <!-- Row 2: Student tracking (media left, text right) -->
    <div class="feature-row reverse reveal">
      <div class="feature-text">
        <span class="feature-badge student-badge">Student</span>
        <h3>You dream it.<br>We track it.</h3>
        <p>
          Build your profile. Upload your resume. Browse every drive you're 
          eligible for — and track your journey from "applied" to "placed" 
          with round-by-round clarity.
        </p>
        <ul class="feature-list">
          <li><span class="check blue">✓</span> Auto-filtered eligible drives</li>
          <li><span class="check blue">✓</span> One-click applications</li>
          <li><span class="check blue">✓</span> Round-by-round status tracking</li>
          <li><span class="check blue">✓</span> Resume upload &amp; profile builder</li>
        </ul>
      </div>
      <div class="feature-media">
        <div class="feature-media-inner glass">
          <div class="media-placeholder">
            <div style="font-size: 48px; margin-bottom: 12px; opacity: 0.3;">📊</div>
            Student Dashboard Preview
          </div>
        </div>
      </div>
    </div>

    <!-- Row 3: Smart eligibility (text left, media right) -->
    <div class="feature-row reveal">
      <div class="feature-text">
        <span class="feature-badge smart-badge">Smart Filtering</span>
        <h3>The right drive.<br>The right student.</h3>
        <p>
          Eligibility isn't a guess. CGPA thresholds, backlog limits, and 
          department targeting — enforced at the database level. Every match 
          is intentional. Every rejection is transparent.
        </p>
        <ul class="feature-list">
          <li><span class="check green">✓</span> CGPA &amp; backlog eligibility gates</li>
          <li><span class="check green">✓</span> Duplicate application prevention</li>
          <li><span class="check green">✓</span> Database-level constraint enforcement</li>
          <li><span class="check green">✓</span> Transparent status at every stage</li>
        </ul>
      </div>
      <div class="feature-media">
        <div class="feature-media-inner glass">
          <div class="media-placeholder">
            <div style="font-size: 48px; margin-bottom: 12px; opacity: 0.3;">🎯</div>
            Eligibility Engine Preview
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ═══════════════════════════════════════════════
       TPO ANALYTICS
       ═══════════════════════════════════════════════ -->
  <section class="tpo-section" id="analytics">
    <div class="tpo-bg"></div>
    <div class="tpo-bg-fade-top"></div>
    <div class="tpo-bg-fade-bottom"></div>

    <div class="section" style="position: relative; z-index: 2;">
      <div class="section-label">TPO Analytics</div>
      <h2 class="section-title">The numbers that matter.<br>Nothing else.</h2>
      <p class="section-subtitle">
        Real-time placement intelligence for training &amp; placement officers — 
        department-wise breakdowns, trend charts, and actionable insights.
      </p>

      <div class="tpo-grid">
        <div class="tpo-card reveal reveal-delay-1">
          <div class="tpo-card-icon">📈</div>
          <h4>Department Analytics</h4>
          <p>Filter by department. See eligible vs. applied vs. placed breakdowns at a glance.</p>
          <div class="tpo-stat-big">98%</div>
        </div>

        <div class="tpo-card reveal reveal-delay-2">
          <div class="tpo-card-icon">🎯</div>
          <h4>Placement Rate</h4>
          <p>Live placement tracking with Chart.js doughnut and bar visualizations per company.</p>
          <div class="tpo-stat-big">340+</div>
        </div>

        <div class="tpo-card reveal reveal-delay-3">
          <div class="tpo-card-icon">🏢</div>
          <h4>Company Pipeline</h4>
          <p>Upcoming, ongoing, and closed drives — see the full recruitment calendar in one view.</p>
          <div class="tpo-stat-big">25</div>
        </div>
      </div>
    </div>
  </section>

  <!-- ═══════════════════════════════════════════════
       BOTTOM CTA
       ═══════════════════════════════════════════════ -->
  <section class="bottom-cta section">
    <div class="bottom-cta-card reveal">
      <h2>The difference<br>is <span class="gradient-text">everything.</span></h2>
      <p>
        Stop coordinating placements over spreadsheets and WhatsApp groups. 
        Start with the portal that was built to replace all of it.
      </p>
      <div class="bottom-cta-buttons">
        <a href="register.php" class="btn-primary">
          Create Account
          <span>→</span>
        </a>
        <a href="login.php" class="btn-secondary">
          Sign In
        </a>
      </div>
    </div>
  </section>

  <!-- ═══════════════════════════════════════════════
       FOOTER
       ═══════════════════════════════════════════════ -->
  <footer class="footer">
    <div class="footer-inner">
      <div class="footer-left">
        <div class="footer-brand">College Placement Portal</div>
        <div class="footer-note">Open Ended Experiment M4.01 · CO4</div>
      </div>

      <ul class="footer-links">
        <li><a href="login.php">Login</a></li>
        <li><a href="register.php">Register</a></li>
        <li><a href="#features">Features</a></li>
        <li><a href="#analytics">Analytics</a></li>
      </ul>

      <div class="footer-tech">HTML · CSS · JS · PHP · MySQL</div>
    </div>
  </footer>

  <!-- ═══════════════════════════════════════════════
       SCRIPTS
       ═══════════════════════════════════════════════ -->
  <script>
    // ─── Navbar scroll effect ──────────────────────
    const navbar = document.getElementById('navbar');
    window.addEventListener('scroll', () => {
      navbar.classList.toggle('scrolled', window.scrollY > 40);
    });

    // ─── Mobile nav toggle ─────────────────────────
    const navToggle = document.getElementById('navToggle');
    const navLinks  = document.getElementById('navLinks');
    navToggle.addEventListener('click', () => {
      navLinks.classList.toggle('open');
    });

    // Close mobile nav on link click
    navLinks.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', () => navLinks.classList.remove('open'));
    });

    // ─── Scroll reveal (IntersectionObserver) ──────
    const revealElements = document.querySelectorAll('.reveal');
    const revealObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
          revealObserver.unobserve(entry.target);
        }
      });
    }, {
      threshold: 0.15,
      rootMargin: '0px 0px -60px 0px'
    });

    revealElements.forEach(el => revealObserver.observe(el));

    // ─── Smooth anchor scrolling ───────────────────
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
      anchor.addEventListener('click', function(e) {
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
          e.preventDefault();
          target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
    });
  </script>

</body>
</html>
