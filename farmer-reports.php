<?php
// Load farmer access control and the catalogue used for crop and stage choices.
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'auth.php';
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'agricultural_data.php';
require_role('farmer');
$advisoryData = agro_crop_rules();
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Crop Progress</title>
    <link rel="stylesheet" href="style.css" />
  </head>
  <body class="app-shell page-crop-progress">
    <!-- Farmer workspace navigation. -->
    <aside class="sidebar">
      <a class="brand" href="farmer-dashboard.php"><img class="brand-logo" src="images/KAA-Logo.png" alt="Agro-Advisory" /></a>
      <nav class="sidebar-nav" aria-label="Farmer navigation">
        <a href="farmer-dashboard.php">Overview</a>
        <a href="request-advisory.php">Advice</a>
        <a href="chatbot.php">Ask a question</a>
        <a href="advisory-history.php">History</a>
        <a class="active" href="farmer-reports.php">Crop progress</a>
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
      <main class="app-content">
        <h1 class="page-title">Crop progress</h1>
        <p class="page-subtitle">Share crop progress and field challenges with the advisory team.</p>
        <!-- The form submits field observations; the table below is loaded for this farmer. -->
        <div class="dashboard-grid">
          <section class="panel">
            <h2>Report crop progress</h2>
            <form class="form-grid" data-farmer-report-form>
              <input type="hidden" name="type" value="progress" />
              <div class="field"><label for="progress-crop">Crop</label><select id="progress-crop" name="crop" required><option value="">Select crop</option><?php foreach (array_keys($advisoryData['crops']) as $crop): ?><option value="<?= htmlspecialchars($crop, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($crop, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?><option>Other</option></select></div>
              <div class="field"><label for="progress-stage">Current stage</label><select id="progress-stage" name="stage" required><option value="">Select stage</option><?php foreach (array_keys($advisoryData['stages']) as $stage): ?><option value="<?= htmlspecialchars($stage, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($stage, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
              <div class="field full"><label for="progress-content">Progress or challenge</label><textarea id="progress-content" name="content" maxlength="4000" required placeholder="What is happening with your crop?"></textarea></div>
              <div class="field full"><button class="button full" type="submit">Send progress report</button><p class="message" role="status"></p></div>
            </form>
          </section>
        </div>
        <section class="panel" style="margin-top:20px">
          <h2>Your progress reports</h2>
          <div class="table-wrap"><table><thead><tr><th>Crop</th><th>Stage</th><th>Details</th><th>Date</th></tr></thead><tbody id="farmer-reports-table" data-report-type="progress"><tr><td colspan="4">Loading reports...</td></tr></tbody></table></div>
        </section>
      </main>
    </div>
    <script src="js/app.js" defer></script>
  </body>
</html>
