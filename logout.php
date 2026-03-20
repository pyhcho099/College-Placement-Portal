<?php
/**
 * Placement Portal — Logout
 * File : logout.php
 *
 * Destroys the session completely and redirects to login.
 * Works from any subfolder depth via the Location header.
 */

session_start();
session_unset();
session_destroy();

// Delete the session cookie
setcookie(session_name(), '', time() - 42000, '/');

// Redirect to login regardless of which subfolder called this
header('Location: login.php');
exit;
