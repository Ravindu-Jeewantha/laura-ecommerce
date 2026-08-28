<?php
/**
 * logout.php
 * ---------------------------------------------------------------
 * Logs the current user out (clears session + remember-me token)
 * and redirects to the homepage.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';

logUserOut();

// Start a fresh session just so we can show a flash message.
session_start();
setFlash('success', 'You have been logged out.');
redirect('index.php');
