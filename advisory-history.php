<?php
// Require a farmer session before rendering private advisory history.
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'auth.php';
require_role('farmer');
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Advisory History</title>
    <link rel="stylesheet" href="style.css" />
  </head>
  <body data-role="farmer" class="app-shell page-advice-history">
    <!-- Farmer workspace navigation. -->
    <aside class="sidebar">
      <a class="brand" href="farmer-dashboard.php"
        ><img class="brand-logo" src="images/KAA-Logo.png" alt="Agro-Advisory"
      /></a>
      <nav class="sidebar-nav" aria-label="Farmer navigation">
        <a href="farmer-dashboard.php">Overview</a
        ><a href="request-advisory.php">Advice</a
        ><a href="chatbot.php">Ask a question</a
        ><a class="active" href="advisory-history.php">History</a
        ><a href="farmer-reports.php">Crop progress</a
        ><a href="farmer-feedback.php">Feedback</a
        ><a href="farm-profile.php">My profile</a>
      </nav>
      <div class="sidebar-footer">
        <button class="button danger full" type="button" data-signout>
          Sign out
        </button>
      </div>
    </aside>
    <div class="app-main">
      <!-- Shared user header. -->
      <header class="app-topbar">
        <button
          class="button small secondary mobile-menu-button"
          data-menu
          type="button"
        >
          Menu
        </button>
        <div class="profile-chip">
          <div>
            <strong data-user-name>Farmer</strong><br /><small data-user-role
              >Farmer</small
            >
          </div>
          <div class="avatar" data-user-avatar>F</div>
        </div>
      </header>
      <main class="app-content">
        <h1 class="page-title">Your advice history</h1>
        <p class="page-subtitle">Review the guidance you have requested.</p>
        <!-- JavaScript loads and renders only the signed-in farmer's advisory records. -->
        <section class="panel table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Crop</th>
                <th>Stage</th>
                <th>Status</th>
                <th>Created</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="history-table"></tbody>
          </table>
        </section>
      </main>
    </div>
    <script src="js/app.js" defer></script>
  </body>
</html>
