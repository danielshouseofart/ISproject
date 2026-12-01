<?php
// Record who is signing out before clearing their server-side session.
session_start();
$userId = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;
if ($userId !== null) {
  // Clear the session first so a database/audit issue cannot keep the user signed in.
  $_SESSION = [];
  session_destroy();

  require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'conn.php';
  require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'audit.php';
  ensure_audit_table($conn);
  write_audit_event($conn, $userId, 'LOGOUT', '');
} else {
  $_SESSION = [];
  session_destroy();
}

// Return to sign-in after the server-side session has ended.
header('Location: login.php');
exit;