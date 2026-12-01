<?php
// Require a farmer session before showing farmer-specific actions.
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'auth.php';
require_role('farmer');
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Farmer Dashboard</title>
    <link rel="stylesheet" href="style.css" />
  </head>
  <body class="app-shell page-farmer-dashboard">
    <!-- Farmer navigation links to advice, reports and account settings. -->
    <aside class="sidebar">
      <a class="brand" href="farmer-dashboard.php"><img class="brand-logo" src="images/KAA-Logo.png" alt="Agro-Advisory" /></a>
      <nav class="sidebar-nav" aria-label="Farmer navigation">
        <a class="active" href="farmer-dashboard.php">Overview</a>
        <a href="request-advisory.php">Advice</a>
        <a href="chatbot.php">Ask a question</a>
        <a href="advisory-history.php">History</a>
        <a href="farmer-reports.php">Crop progress</a>
        <a href="farmer-feedback.php">Feedback</a>
        <a href="farm-profile.php">My profile</a>
      </nav>
      <div class="sidebar-footer"><button class="button danger full" type="button" data-signout>Sign out</button></div>
    </aside>
    <div class="app-main">
      <!-- The shared header shows the farmer identity and mobile navigation control. -->
      <header class="app-topbar">
        <button class="button small secondary mobile-menu-button" data-menu type="button">Menu</button>
        <div class="profile-chip"><div><strong data-user-name>Farmer</strong><br /><small data-user-role>Farmer</small></div><div class="avatar" data-user-avatar>F</div></div>
      </header>
      <main class="app-content">
        <h1 class="page-title">Welcome, <span data-user-name>Farmer</span></h1>
        <p class="page-subtitle">Get context-aware farming guidance and share your crop progress or feedback.</p>
        <!-- Cards provide the main farmer workflows. -->
        <section class="dashboard-grid">
          <article class="panel">
            <h2>Ask for advice</h2>
            <p>Choose your crop, county, current stage and seasonal conditions for county-aware, stage-specific guidance.</p>
            <a class="button" href="request-advisory.php">Request advice</a>
          </article>
          <article class="panel">
            <h2>Report crop progress</h2>
            <p>Keep the advisory team informed about crop growth and field challenges.</p>
            <a class="button secondary" href="farmer-reports.php">Report progress</a>
          </article>
          <article class="panel">
            <h2>Share feedback</h2>
            <p>Rate the guidance and tell us what would make the service better.</p>
            <a class="button secondary" href="farmer-feedback.php">Give feedback</a>
          </article>
        </section>
        <section class="panel" style="margin-top:20px">
          <h2>Ask a follow-up question</h2>
          <p>Continue the conversation about crop care, seasonal conditions or a field challenge.</p>
          <a class="button secondary" href="chatbot.php">Open farming chat</a>
        </section>
      </main>
    </div>
    <script src="js/app.js" defer></script>
  </body>
</html>
