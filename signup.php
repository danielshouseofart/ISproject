<?php
// Load the database connection and prepare a form message for this request.
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'conn.php';
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'audit.php';
ensure_audit_table($conn);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Read submitted fields, require valid email/password and explicit consent.
  $name   = trim($_POST['name'] ?? '');
  $email  = trim($_POST['email'] ?? '');
  $pass   = $_POST['password'] ?? '';
  $county = '';
  $soil   = '';
  $consent = isset($_POST['consent']) ? 1 : 0;

  if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6 || !$consent) {
    $error = 'Please fill in every field correctly and accept consent.';
  } else {
    // Check email uniqueness, hash the password, create a farmer-only account and redirect.
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->execute([$email]);
    if ($check->fetch()) {
      $error = 'That email is already registered.';
    } else {
      $ins = $conn->prepare("INSERT INTO users (name,email,password_hash,role,county,soil_type,consent) VALUES (?,?,?,?,?,?,?)");
      $conn->beginTransaction();
      $ins->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), 'farmer', $county, $soil, $consent]);
      write_audit_event($conn, (int)$conn->lastInsertId(), 'ACCOUNT_REGISTERED', 'role=farmer');
      $conn->commit();
      header('Location: login.php');
      exit;
    }
  }
}
?>

<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Create Account | Agro-Advisory</title>
    <link rel="stylesheet" href="style.css" />
  </head>
  <body class="auth-page">
    <!-- The main panel contains registration fields and server-side validation feedback. -->
    <main class="auth-panel">
      <a class="brand" href="index.php">
        <img class="brand-logo" src="images/KAA-Logo.png" alt="Agro-Advisory"
      /></a>
      <h1>Create a farmer account</h1>
      <p>Register to request context-aware advisory support.</p>
      <form id="signup-form" class="form-grid" action="signup.php" method="post">
        <div class="field full">
          <label for="name">Full name</label
          ><input
            type="text"
            id="name"
            name="name"
            autocomplete="name"
            required
          />
        </div>
        <div class="field">
          <label for="email">Email address</label
          ><input
            type="email"
            id="email"
            name="email"
            autocomplete="email"
            required
          />
        </div>
        <div class="field">
          <label for="password">Password</label
          ><input
            type="password"
            id="password"
            name="password"
            minlength="6"
            autocomplete="new-password"
            required
          />
        </div>
        <div class="field full checkbox-row">
          <input type="checkbox" id="consent" name="consent" required /><label
            for="consent"
            >I consent to the collection and processing of my account and advisory
              data.</label
          >
        </div>
        <div class="field full">
          <button class="button full" type="submit">Create account</button>
        </div>
      </form>
      <p id="form-message" class="message" role="status"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
      <p>Already registered? <a href="login.php">Sign in</a></p>
    </main>
    <!-- This supporting visual panel explains the service beside the form. -->
    <aside class="auth-art">
      <a class="auth-art-brand" href="index.php"><img src="images/KAA-Logo.png" alt="" /><span>Kenya Agro-Advisory</span></a>
      <img class="auth-art-seedlings" src="images/seedlings.jpg" alt="" />
      <div class="auth-art-inner">
        <p class="eyebrow">Farmer-centred support</p>
        <h2>Get support that starts with your needs.</h2>
        <ul class="auth-benefits">
          <li>Create your farmer account.</li>
          <li>Request advisory support when you need it.</li>
          <li>Share farm reports for review.</li>
        </ul>
      </div>
    </aside>
    <script src="js/app.js" defer></script>
  </body>
</html>
