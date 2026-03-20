<?php
/**
 * College Placement Portal — Flash Messages
 * File  : flash.php
 * Usage : require_once '../flash.php';
 *         set_flash('success', 'Profile updated.');  // Before redirect
 *         show_flash();                              // In the page HTML
 *
 * Types: 'success' | 'error' | 'warning' | 'info'
 */

/**
 * Store a flash message in the session.
 * Call before a redirect — the message survives ONE page load.
 */
function set_flash(string $type, string $message): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'] = ['type' => $type, 'msg' => $message];
}

/**
 * Render the flash message if one exists, then clear it.
 * Call once in your page layout, just after <body> opens.
 */
function show_flash(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();

    if (empty($_SESSION['flash'])) return;

    $type = htmlspecialchars($_SESSION['flash']['type'], ENT_QUOTES, 'UTF-8');
    $msg  = htmlspecialchars($_SESSION['flash']['msg'],  ENT_QUOTES, 'UTF-8');
    unset($_SESSION['flash']);

    $icons = [
        'success' => '✓',
        'error'   => '✕',
        'warning' => '⚠',
        'info'    => 'ℹ',
    ];
    $icon = $icons[$type] ?? 'ℹ';

    echo <<<HTML
    <div class="flash flash-{$type}" id="flash-msg" role="alert">
        <span class="flash-icon">{$icon}</span>
        <span class="flash-text">{$msg}</span>
        <button class="flash-close" onclick="this.parentElement.remove()" aria-label="Close">✕</button>
    </div>
    <script>
        // Auto-dismiss after 4 seconds
        setTimeout(function() {
            var el = document.getElementById('flash-msg');
            if (el) { el.classList.add('flash-hide'); setTimeout(function(){ el.remove(); }, 400); }
        }, 4000);
    </script>
    HTML;
}
