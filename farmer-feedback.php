<?php
// Restrict this feedback page to signed-in farmers.
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'auth.php';
require_role('farmer');
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>System Feedback</title>
    <link rel="stylesheet" href="style.css" />
  </head>
  <body class="app-shell page-feedback">
    <!-- Farmer workspace navigation. -->
    <aside class="sidebar">
      <a class="brand" href="farmer-dashboard.php"><img class="brand-logo" src="images/KAA-Logo.png" alt="Agro-Advisory" /></a>
      <nav class="sidebar-nav" aria-label="Farmer navigation">
        <a href="farmer-dashboard.php">Overview</a>
        <a href="request-advisory.php">Advice</a>
        <a href="chatbot.php">Ask a question</a>
        <a href="advisory-history.php">History</a>
        <a href="farmer-reports.php">Crop progress</a>
        <a class="active" href="farmer-feedback.php">Feedback</a>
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
      <main class="app-content">
        <h1 class="page-title">Feedback</h1>
        <p class="page-subtitle">Tell us whether the guidance is useful and what would make it better.</p>
        <!-- Farmers submit a one-to-five rating and view their own feedback history. -->
        <section class="panel">
          <h2>Rate your experience</h2>
          <form class="form-grid" data-farmer-report-form>
            <input type="hidden" name="type" value="feedback" />
            <div class="field full"><label for="feedback-rating">How helpful is the system?</label><select id="feedback-rating" name="rating" required><option value="">Choose a rating</option><option value="5">5 - Very helpful</option><option value="4">4 - Helpful</option><option value="3">3 - Somewhat helpful</option><option value="2">2 - Not very helpful</option><option value="1">1 - Not helpful</option></select></div>
            <div class="field full"><label for="feedback-content">Your feedback</label><textarea id="feedback-content" name="content" maxlength="4000" required placeholder="What worked well, or what should we improve?"></textarea></div>
            <div class="field full"><button class="button" type="submit">Send feedback</button><p class="message" role="status"></p></div>
          </form>
        </section>
        <section class="panel" style="margin-top:20px">
          <h2>Your feedback history</h2>
          <div class="table-wrap"><table><thead><tr><th>Rating</th><th>Details</th><th>Date</th></tr></thead><tbody id="farmer-reports-table" data-report-type="feedback"><tr><td colspan="3">Loading feedback...</td></tr></tbody></table></div>
        </section>
      </main>
    </div>
    <script src="js/app.js" defer></script>
  </body>
</html>
