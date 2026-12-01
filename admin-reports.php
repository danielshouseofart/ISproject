<?php
// Require the administrator role before rendering platform-wide reports.
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'auth.php';
require_role('admin');
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Admin Reports | Kenya Agro-Advisory</title>
    <link rel="stylesheet" href="style.css" />
  </head>
  <body class="app-shell page-admin-dashboard">
    <!-- Shared administrator navigation. -->
    <aside class="sidebar">
      <a class="brand" href="admin-dashboard.php"><img class="brand-logo" src="images/KAA-Logo.png" alt="Agro-Advisory" /></a>
      <nav class="sidebar-nav" aria-label="Administrator navigation">
        <a href="admin-dashboard.php">Users</a>
        <a class="active" href="admin-reports.php">Reports</a>
        <a href="admin-profile.php">My profile</a>
      </nav>
      <div class="sidebar-footer"><button class="button danger full" type="button" data-signout>Sign out</button></div>
    </aside>
    <div class="app-main">
      <!-- Shared header identifies the current administrator. -->
      <header class="app-topbar">
        <button class="button small secondary mobile-menu-button" data-menu type="button">Menu</button>
        <div class="profile-chip"><div><strong data-user-name>Administrator</strong><br /><small data-user-role>Administrator</small></div><div class="avatar" data-user-avatar>A</div></div>
      </header>
      <main class="app-content">
        <h1 class="page-title">Reports</h1>
        <p class="page-subtitle">Review advisory requests, crop progress, and farmer feedback.</p>
        <p id="reports-message" class="message" role="status"></p>
        <!-- API-loaded tables show advisory results and farmer-submitted reports. -->
        <section class="panel">
          <div class="panel-header"><h2>Advisory reports</h2><button id="export-reports" class="button small secondary" type="button">Export all reports (CSV)</button></div>
          <div class="table-wrap">
            <table><thead><tr><th>Date</th><th>Farmer</th><th>Crop / stage</th><th>County</th><th>Advice</th></tr></thead><tbody id="admin-advisories"><tr><td colspan="5">Loading reports...</td></tr></tbody></table>
          </div>
        </section>
        <section class="panel" style="margin-top:20px">
          <div class="panel-header"><h2>Farmer progress and feedback</h2></div>
          <div class="table-wrap">
            <table><thead><tr><th>Date</th><th>Farmer</th><th>Type</th><th>Crop / stage</th><th>Rating</th><th>Details</th></tr></thead><tbody id="admin-farmer-reports"><tr><td colspan="6">Loading reports...</td></tr></tbody></table>
          </div>
        </section>
        <section class="panel" style="margin-top:20px">
          <div class="panel-header"><h2>Audit log</h2><p>Recent account and data changes. Entries are read-only.</p></div>
          <div class="table-wrap">
            <table><thead><tr><th>Date</th><th>User</th><th>Action</th><th>Details</th></tr></thead><tbody id="admin-audit-log"><tr><td colspan="4">Loading audit history...</td></tr></tbody></table>
          </div>
        </section>
      </main>
    </div>
    <script src="js/app.js?v=20261201-audit" defer></script>
  </body>
</html>
