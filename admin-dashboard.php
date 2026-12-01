<?php
// Protect this account-management page so only administrators can open it.
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'auth.php';
require_role('admin');
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Admin Users | Kenya Agro-Advisory</title>
    <link rel="stylesheet" href="style.css" />
  </head>
  <body class="app-shell page-admin-dashboard">
    <!-- Administrator navigation links to accounts, reports and profile settings. -->
    <aside class="sidebar">
      <a class="brand" href="admin-dashboard.php"><img class="brand-logo" src="images/KAA-Logo.png" alt="Agro-Advisory" /></a>
      <nav class="sidebar-nav" aria-label="Administrator navigation">
        <a class="active" href="admin-dashboard.php">Users</a>
        <a href="admin-reports.php">Reports</a>
        <a href="admin-profile.php">My profile</a>
      </nav>
      <div class="sidebar-footer"><button class="button danger full" type="button" data-signout>Sign out</button></div>
    </aside>
    <div class="app-main">
      <!-- Shared top bar displays the current administrator identity. -->
      <header class="app-topbar">
        <button class="button small secondary mobile-menu-button" data-menu type="button">Menu</button>
        <div class="profile-chip"><div><strong data-user-name>Administrator</strong><br /><small data-user-role>Administrator</small></div><div class="avatar" data-user-avatar>A</div></div>
      </header>
      <main class="app-content">
        <h1 class="page-title">User accounts</h1>
        <p class="page-subtitle">View and manage farmer and administrator accounts.</p>
        <!-- JavaScript fills this table from the administrator-only API and handles deletion. -->
        <section class="panel">
          <div class="panel-header"><h2>Users</h2><p id="users-message" class="message" role="status"></p></div>
          <div class="table-wrap">
            <table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>County</th><th>Action</th></tr></thead><tbody id="admin-users"><tr><td colspan="5">Loading users...</td></tr></tbody></table>
          </div>
          <p>Deleting a user does not remove previously submitted reports.</p>
        </section>
      </main>
    </div>
    <script src="js/app.js" defer></script>
  </body>
</html>
