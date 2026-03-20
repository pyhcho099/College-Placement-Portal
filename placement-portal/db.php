<?php
/**
 * College Placement Portal — Database Connection
 * File  : db.php
 * Usage : require_once 'db.php';            (root-level files)
 *         require_once '../db.php';          (in subfolders: admin/, student/, tpo/)
 *         require_once '../../db.php';       (in actions/ folder)
 *
 * Provides a MySQLi connection object $conn.
 * All other PHP files use this — credentials are ONLY here.
 */

// ─── Database credentials ─────────────────────────────────────
// Change these to match your local XAMPP/WAMP setup.
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');           // Empty string for default XAMPP
define('DB_NAME', 'placement_portal');

// ─── Create connection ────────────────────────────────────────
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// ─── Check for errors ─────────────────────────────────────────
// Show a generic message — NEVER expose credentials or error details
if ($conn->connect_error) {
    // Log the actual error to PHP error log (not visible to user)
    error_log('[Placement Portal] DB Connection failed: ' . $conn->connect_error);

    // Show a safe message to the user
    http_response_code(503);
    die('
    <!DOCTYPE html>
    <html>
    <head>
        <title>Service Unavailable</title>
        <style>
            body { font-family: sans-serif; background: #080b12; color: #e2e8f0;
                   display: flex; align-items: center; justify-content: center;
                   min-height: 100vh; margin: 0; }
            .box { background: #0e1420; border: 1px solid rgba(239,68,68,0.3);
                   border-radius: 12px; padding: 32px; text-align: center; max-width: 400px; }
            h2  { color: #f87171; margin-bottom: 8px; }
            p   { color: #94a3b8; font-size: 14px; }
        </style>
    </head>
    <body>
        <div class="box">
            <h2>Database Unavailable</h2>
            <p>Could not connect to the database. Please ensure MySQL is running and the database has been set up.</p>
        </div>
    </body>
    </html>
    ');
}

// ─── Set charset ──────────────────────────────────────────────
// utf8mb4 supports full Unicode including emojis
$conn->set_charset('utf8mb4');
