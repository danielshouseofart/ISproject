<?php
// Protect the administrator profile and retrieve this account's contact details.
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'auth.php';
require_role('admin');
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'conn.php';

$stmt = $conn->prepare('SELECT NAME AS name, email, phone FROM users WHERE id = ?');
$stmt->execute([(int)$_SESSION['user']['id']]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$profile) {
  http_response_code(404);
  exit('Administrator account was not found.');
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Admin Profile | Kenya Agro-Advisory</title>
    <link rel="stylesheet" href="style.css" />
  </head>
  <body class="app-shell page-admin-dashboard">
    <!-- Administrator navigation. -->
    <aside class="sidebar">
      <a class="brand" href="admin-dashboard.php"><img class="brand-logo" src="images/KAA-Logo.png" alt="Agro-Advisory" /></a>
      <nav class="sidebar-nav" aria-label="Administrator navigation">
        <a href="admin-dashboard.php">Users</a>
        <a href="admin-reports.php">Reports</a>
        <a class="active" href="admin-profile.php">My profile</a>
      </nav>
      <div class="sidebar-footer"><button class="button danger full" type="button" data-signout>Sign out</button></div>
    </aside>
    <div class="app-main">
      <!-- Shared user header. -->
      <header class="app-topbar">
        <button class="button small secondary mobile-menu-button" data-menu type="button">Menu</button>
        <div class="profile-chip"><div><strong data-user-name>Administrator</strong><br /><small data-user-role>Administrator</small></div><div class="avatar" data-user-avatar>A</div></div>
      </header>
      <main class="app-content">
        <h1 class="page-title">My profile</h1>
        <p class="page-subtitle">Manage your administrator contact details and profile photo.</p>
        <!-- The identity is read-only; contact fields and profile photo can be updated. -->
        <section class="panel profile-panel">
          <div class="profile-photo-row">
            <div class="avatar profile-avatar" data-user-avatar>A</div>
            <div>
              <h2>Profile photo</h2>
              <p>Upload a JPEG, PNG or WebP image smaller than 2 MB. It will be saved to your account.</p>
              <form id="profile-photo-form" class="profile-photo-form">
                <div class="field">
                  <label for="profile-photo">Choose photo</label>
                  <input id="profile-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" required />
                </div>
                <button class="button" type="submit">Save photo</button>
                <p id="profile-photo-message" class="message" role="status"></p>
              </form>
            </div>
          </div>
          <div class="form-grid">
            <div class="field">
              <label for="profile-email">Email address</label>
              <input id="profile-email" type="email" readonly value="<?= htmlspecialchars((string)$profile['email'], ENT_QUOTES, 'UTF-8') ?>" />
            </div>
            <div class="field">
              <label for="profile-role">Account role</label>
              <input id="profile-role" type="text" readonly value="Administrator" />
            </div>
          </div>
          <form id="profile-form" class="form-grid" data-profile-action="update-admin-profile">
            <div class="field full">
              <label for="profile-name">Full name</label>
              <input id="profile-name" name="name" type="text" maxlength="100" autocomplete="name" required value="<?= htmlspecialchars((string)$profile['name'], ENT_QUOTES, 'UTF-8') ?>" />
            </div>
            <div class="field full">
              <label for="profile-phone">Phone number</label>
              <input id="profile-phone" name="phone" type="tel" maxlength="20" autocomplete="tel" value="<?= htmlspecialchars((string)($profile['phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" />
            </div>
            <div class="field full">
              <button class="button" type="submit">Save profile</button>
              <p id="profile-message" class="message" role="status"></p>
            </div>
          </form>
        </section>
      </main>
    </div>
    <script src="js/app.js" defer></script>
  </body>
</html>
