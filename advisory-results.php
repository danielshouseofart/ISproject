<?php
// Require a farmer session; the API rechecks ownership before returning an advisory.
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'auth.php';
require_role('farmer');
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Farming Advice</title>
    <link rel="stylesheet" href="style.css" />
  </head>
  <body class="app-shell page-advice-result">
    <!-- Farmer workspace navigation. -->
    <aside class="sidebar">
      <a class="brand" href="farmer-dashboard.php"><img class="brand-logo" src="images/KAA-Logo.png" alt="Agro-Advisory" /></a>
      <nav class="sidebar-nav" aria-label="Farmer navigation">
        <a href="farmer-dashboard.php">Overview</a>
        <a href="request-advisory.php">Advice</a>
        <a href="chatbot.php">Ask a question</a>
        <a class="active" href="advisory-history.php">History</a>
        <a href="farmer-reports.php">Crop progress</a>
        <a href="farmer-feedback.php">Feedback</a>
        <a href="farm-profile.php">My profile</a>
      </nav>
      <div class="sidebar-footer"><button class="button danger full" type="button" data-signout>Sign out</button></div>
    </aside>
    <div class="app-main">
      <!-- Shared user header. -->
      <header class="app-topbar">
        <button class="button small secondary mobile-menu-button" data-menu type="button">Menu</button>
        <div class="profile-chip"><div><strong data-user-name>Farmer</strong><br /><small data-user-role>Farmer</small></div><div class="avatar" data-user-avatar>F</div></div>
      </header>
      <main id="advisory-result" class="app-content">
        <div class="advisory-header">
          <div><h1 id="advisory-title" class="page-title">Your farming advice</h1><div class="advisory-meta"><span id="advisory-status" class="badge approved">Ready</span><span class="badge">Source-linked</span></div></div>
          <div class="nav-actions">
            <a class="button secondary" href="chatbot.php">Ask another question</a>
            <a class="button" href="request-advisory.php">Get new crop advice</a>
          </div>
        </div>
        <!-- JavaScript fills the stored recommendation, selected context and trusted sources. -->
        <article class="panel">
          <p id="advisory-message" class="notice" style="font-size:18px;white-space:pre-line">Loading your advice...</p>
          <div class="advisory-sections" style="margin-top:18px">
            <section class="card advisory-section"><h3>Your selections</h3><p>Crop: <strong id="meta-crop">-</strong><br />Country: <strong id="meta-country">Kenya</strong><br />County: <strong id="meta-county">-</strong><br />Stage: <strong id="meta-stage">-</strong><br />Season: <strong id="meta-weather">-</strong></p></section>
            <section class="card advisory-section"><h3>Trusted sources</h3><p id="meta-sources">Loading sources...</p></section>
          </div>
        </article>
      </main>
    </div>
    <script src="js/app.js" defer></script>
  </body>
</html>
