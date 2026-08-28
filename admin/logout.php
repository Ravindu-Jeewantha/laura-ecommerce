<?php
require_once __DIR__ . '/../config/config.php';
logUserOut();
session_start();
setFlash('success', 'Admin logged out.');
redirect('login.php');
