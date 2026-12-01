<?php
// Protect this legacy route, then redirect administrators to the current dashboard.
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'auth.php';
require_role('admin');
header('Location: admin-dashboard.php');
exit;
