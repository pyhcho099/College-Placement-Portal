/**
 * College Placement Portal — Main JavaScript (Phase 5 Final)
 * File : assets/js/main.js
 *
 * Handles:
 *   - Hamburger sidebar toggle (mobile)
 *   - Sidebar overlay dismiss
 *   - Flash auto-dismiss (backup)
 *   - Confirm dialogs on delete links
 */

(function () {
  'use strict';

  /* ── Hamburger sidebar ──────────────────────────────── */
  const hamburger = document.querySelector('.hamburger');
  const sidebar   = document.getElementById('sidebar');
  const overlay   = document.querySelector('.sidebar-overlay');

  function openSidebar() {
    if (sidebar)   sidebar.classList.add('open');
    if (overlay)   overlay.classList.add('show');
    if (hamburger) hamburger.classList.add('open');
    document.body.style.overflow = 'hidden';
  }

  function closeSidebar() {
    if (sidebar)   sidebar.classList.remove('open');
    if (overlay)   overlay.classList.remove('show');
    if (hamburger) hamburger.classList.remove('open');
    document.body.style.overflow = '';
  }

  if (hamburger) {
    hamburger.addEventListener('click', function () {
      sidebar && sidebar.classList.contains('open') ? closeSidebar() : openSidebar();
    });
  }

  if (overlay) {
    overlay.addEventListener('click', closeSidebar);
  }

  // Close sidebar on Escape
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && sidebar && sidebar.classList.contains('open')) {
      closeSidebar();
    }
  });

  // Close sidebar if window resizes past mobile breakpoint
  window.addEventListener('resize', function () {
    if (window.innerWidth > 768) closeSidebar();
  });

  /* ── Flash backup dismiss ───────────────────────────── */
  // flash.php already handles this inline, but as safety net:
  var flash = document.getElementById('flash-msg');
  if (flash && !flash.dataset.handled) {
    flash.dataset.handled = '1';
    setTimeout(function () {
      flash.classList.add('flash-hide');
      setTimeout(function () { if (flash.parentNode) flash.parentNode.removeChild(flash); }, 400);
    }, 4000);
  }

  /* ── Topbar scroll shadow ───────────────────────────── */
  var topbar = document.querySelector('.topbar');
  if (topbar) {
    var main = document.querySelector('.main') || window;
    var scrollTarget = main === window ? window : main;
    scrollTarget.addEventListener('scroll', function () {
      var scrollTop = main === window ? window.scrollY : main.scrollTop;
      topbar.style.boxShadow = scrollTop > 10
        ? '0 4px 24px rgba(0,0,0,0.4)'
        : '';
    });
  }

})();
