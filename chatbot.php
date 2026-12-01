<?php
// Only signed-in farmers can use the agricultural chat form.
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'auth.php';
require_role('farmer');
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Ask the Farming Chat</title>
    <link rel="stylesheet" href="style.css" />
  </head>
  <body class="app-shell page-chat">
    <!-- Farmer workspace navigation. -->
    <aside class="sidebar">
      <a class="brand" href="farmer-dashboard.php"><img class="brand-logo" src="images/KAA-Logo.png" alt="Agro-Advisory" /></a>
      <nav class="sidebar-nav" aria-label="Farmer navigation">
        <a href="farmer-dashboard.php">Overview</a>
        <a href="request-advisory.php">Crop advice</a>
        <a class="active" href="chatbot.php">Ask a question</a>
        <a href="advisory-history.php">My advice</a>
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
        <p class="page-subtitle">Ask a follow-up about a crop, stage, weather, pests, disease or field task. Include the crop and county to get more relevant guidance.</p>
        <!-- JavaScript sends questions to the rule-based API and displays replies and references. -->
        <section class="panel chat-panel">
          <div id="chat-messages" class="chat-transcript" aria-live="polite">
            <div class="chat-message bot-message"><strong>Agro-Advisory</strong><p>I can answer common crop-management questions using the advisory rules and trusted agricultural references. I cannot diagnose a disease from text alone or prescribe pesticide doses; for urgent problems, contact your county extension officer.</p></div>
          </div>
          <form id="chat-form" class="form-grid">
            <div class="field full"><label for="chat-question">Your question</label><textarea id="chat-question" name="message" maxlength="1500" required placeholder="For example: What should I check on my maize during flowering in Nakuru?"></textarea></div>
            <div class="field full form-actions"><button class="button" type="submit">Send question</button><a class="button secondary" href="request-advisory.php">Get structured crop advice</a></div>
            <p id="chat-status" class="field full message" role="status"></p>
          </form>
        </section>
      </main>
    </div>
    <script src="js/app.js" defer></script>
  </body>
</html>
