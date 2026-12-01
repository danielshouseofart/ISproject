<?php
// Protect the farmer profile and retrieve this account's saved farm details.
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'auth.php';
require_role('farmer');
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'conn.php';
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'agricultural_data.php';

$stmt = $conn->prepare('SELECT NAME AS name, phone, county, zone, soil_type, farm_size FROM users WHERE id = ?');
$stmt->execute([(int)$_SESSION['user']['id']]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$profile) {
  http_response_code(404);
  exit('Farmer account was not found.');
}
$counties = agro_county_profiles();
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>My Profile | Kenya Agro-Advisory</title>
    <link rel="stylesheet" href="style.css" />
  </head>
  <body class="app-shell page-farmer-profile">
    <!-- Farmer workspace navigation. -->
    <aside class="sidebar">
      <a class="brand" href="farmer-dashboard.php"><img class="brand-logo" src="images/KAA-Logo.png" alt="Agro-Advisory" /></a>
      <nav class="sidebar-nav" aria-label="Farmer navigation">
        <a href="farmer-dashboard.php">Overview</a>
        <a href="request-advisory.php">Advice</a>
        <a href="chatbot.php">Ask a question</a>
        <a href="advisory-history.php">History</a>
        <a href="farmer-reports.php">Crop progress</a>
        <a href="farmer-feedback.php">Feedback</a>
        <a class="active" href="farm-profile.php">My profile</a>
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
        <h1 class="page-title">My profile</h1>
        <p class="page-subtitle">Update your contact details and farm information.</p>
        <!-- Profile photo and farm/contact fields are saved through authenticated API actions. -->
        <section class="panel profile-panel">
          <div class="profile-photo-row">
            <div class="avatar profile-avatar" data-user-avatar>F</div>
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
          <form id="profile-form" class="form-grid">
            <div class="field full">
              <label for="profile-name">Full name</label>
              <input id="profile-name" name="name" type="text" maxlength="100" required value="<?= htmlspecialchars((string)$profile['name'], ENT_QUOTES, 'UTF-8') ?>" />
            </div>
            <div class="field">
              <label for="profile-phone">Phone number</label>
              <input id="profile-phone" name="phone" type="tel" maxlength="20" autocomplete="tel" value="<?= htmlspecialchars((string)($profile['phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" />
            </div>
            <div class="field">
              <label for="profile-county">County</label>
              <select id="profile-county" name="county">
                <option value="">Select county</option>
                <?php foreach (array_keys($counties) as $county): ?>
                  <option value="<?= htmlspecialchars($county, ENT_QUOTES, 'UTF-8') ?>" <?= $profile['county'] === $county ? 'selected' : '' ?>><?= htmlspecialchars($county, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="profile-farm-size">Farm size</label>
              <input id="profile-farm-size" name="farmSize" type="text" maxlength="50" placeholder="For example, 2 acres" value="<?= htmlspecialchars((string)($profile['farm_size'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" />
            </div>
            <div class="field">
              <label for="profile-soil-type">Soil type</label>
              <input id="profile-soil-type" name="soilType" type="text" maxlength="20" placeholder="For example, loam" value="<?= htmlspecialchars((string)($profile['soil_type'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" />
            </div>
            <div class="field full">
              <label for="profile-zone">Farm zone</label>
              <input id="profile-zone" name="zone" type="text" maxlength="10" placeholder="Optional, up to 10 characters" value="<?= htmlspecialchars((string)($profile['zone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" />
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
