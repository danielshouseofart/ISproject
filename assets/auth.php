<?php
// Start one session for the request so protected pages can read the signed-in identity.
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

// Redirect visitors who are signed out or have a role not allowed on this page.
function require_role($roles) {
  $roles = (array)$roles;
  $user = $_SESSION['user'] ?? null;
  if (!$user || !in_array($user['role'] ?? '', $roles, true)) {
    header('Location: login.php');
    exit;
  }
}
