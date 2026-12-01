<?php
// Load the role guard and allowed crop, county and stage values for the form.
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'auth.php';
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'agricultural_data.php';
require_role('farmer');
$advisoryData = agro_crop_rules();
$countyProfiles = agro_county_profiles();
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Ask for Farming Advice</title>
    <link rel="stylesheet" href="style.css" />
  </head>
  <body class="app-shell page-request-advisory">
    <!-- Farmer workspace navigation. -->
    <aside class="sidebar">
      <a class="brand" href="farmer-dashboard.php"><img class="brand-logo" src="images/KAA-Logo.png" alt="Agro-Advisory" /></a>
      <nav class="sidebar-nav" aria-label="Farmer navigation">
        <a href="farmer-dashboard.php">Overview</a>
        <a class="active" href="request-advisory.php">Advice</a>
        <a href="chatbot.php">Ask a question</a>
        <a href="advisory-history.php">History</a>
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
      <main class="app-content">
        <h1 class="page-title">Ask the farming assistant</h1>
        <p class="page-subtitle">Choose your crop, county, current farming stage and seasonal conditions. County profiles provide a starting point; your field and local forecast should guide final decisions.</p>
        <!-- Form options come from the reference catalogue; the API validates them again. -->
        <section class="chat-panel panel">
          <div class="chat-message bot-message"><strong>Agro-Advisory</strong><p>Hi! I’ll match crop and stage guidance from the advisory rules and include your county context. For a follow-up question, open the farming chat.</p></div>
          <form id="request-form" class="form-grid">
            <div class="field"><label for="crop">Crop</label><select id="crop" name="crop" required><option value="" selected disabled>Choose a crop</option><?php foreach (array_keys($advisoryData['crops']) as $crop): ?><option value="<?= htmlspecialchars($crop, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($crop, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="county">County</label><select id="county" name="county" required><option value="" selected disabled>Choose a county</option><?php foreach (array_keys($countyProfiles) as $county): ?><option value="<?= htmlspecialchars($county, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($county, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="stage">Farming stage</label><select id="stage" name="stage" required><option value="" selected disabled>Choose a stage</option><?php foreach (array_keys($advisoryData['stages']) as $stage): ?><option value="<?= htmlspecialchars($stage, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($stage, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="weather">Seasonal conditions</label><select id="weather" name="weather" required><option value="" selected disabled>Choose conditions</option><option>Normal rains</option><option>Dry spell</option><option>Heavy rains</option><option>Uncertain</option></select></div>
            <div class="field full notice">Kenya is divided into varied local climates and soil types. This advisory uses county context only; confirm soil-specific decisions, input rates and planting dates with local extension staff.</div>
            <div class="field full form-actions"><button class="button" type="submit">Send for advice</button></div>
            <p id="form-message" class="field full message" role="status"></p>
          </form>
          <p><a class="button secondary" href="chatbot.php">Ask another question in the farming chat</a></p>
        </section>
      </main>
    </div>
    <script src="js/app.js" defer></script>
  </body>
</html>
