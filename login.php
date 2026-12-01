<?php
// Start the login session and load the database connection.
session_start();
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'conn.php';
require __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'audit.php';
ensure_audit_table($conn);

$error = '';
$home = [
  'farmer'  => 'farmer-dashboard.php',
  'admin' => 'admin-dashboard.php',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Validate the requested role, find the account and verify the stored password hash.
  $email    = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  $role     = $_POST['role'] ?? '';
  if (!in_array($role, ['farmer', 'admin'], true)) $role = '';

  $stmt = $conn->prepare("SELECT *, NAME AS name FROM users WHERE email = ?");
  $stmt->execute([$email]);
  $u = $stmt->fetch(PDO::FETCH_ASSOC);
  $storedRole = $u ? strtolower((string)$u['role']) : '';
  $accountRole = in_array($storedRole, ['admin', 'officer', 'curator'], true)
    ? 'admin'
    : $storedRole;

  if (
    $u &&
    $role === $accountRole &&
    isset($home[$accountRole]) &&
    password_verify($password, $u['password_hash'])
  ) {
    // Rotate the session ID, save the authorized identity and redirect to its dashboard.
    write_audit_event($conn, (int)$u['id'], 'LOGIN_SUCCESS', 'role=' . $accountRole);
    if ($storedRole !== $accountRole) {
      $upgrade = $conn->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
      $upgrade->execute([$u['id']]);
    }
    session_regenerate_id(true);
    $user = [
      'id'       => (int)$u['id'],
      'name'     => $u['name'],
      'email'    => $u['email'],
      'role'     => $accountRole,
      'phone'    => $u['phone'],
      'county'   => $u['county'],
      'zone'     => $u['zone'],
      'soilType' => $u['soil_type'],
      'farmSize' => $u['farm_size'],
      'consent'  => (bool)$u['consent'],
    ];
    $_SESSION['user'] = $user;
    $json = json_encode($user, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    $go = $home[$accountRole];
    echo "<script>localStorage.setItem('agroAdvisoryCurrentUser', $json); location.replace('$go');</script>";
    exit;
  }
  write_audit_event($conn, null, 'LOGIN_FAILED', 'role=' . ($role !== '' ? $role : 'invalid'));
  $error = 'Wrong email, password or role.';
}
?>

<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Sign In | Agro-Advisory</title>
    <link rel="stylesheet" href="style.css" />
  </head>
  <body class="auth-page">
    <!-- Sign-in form accepts a role and credentials; the server decides access. -->
    <main class="auth-panel">
      <a class="brand" href="index.php"
        ><img class="brand-logo" src="images/KAA-Logo.png" alt="Agro-Advisory"
      /></a>
      <h1>Welcome back</h1>
      <p>Sign in to continue to your dashboard.</p>
      <form id="login-form" class="form-grid" action="login.php" method="post">
        <div class="field full">
          <label for="role">Account role</label
          ><select id="role" name="role">
            <option value="farmer">Farmer</option>
            <option value="admin">Administrator</option>
          </select>
        </div>
        <div class="field full">
          <label for="email">Email address</label
          ><input
            type="email"
            id="email"
            name="email"
            autocomplete="email"
            required
          />
        </div>
        <div class="field full">
          <label for="password">Password</label
          ><input
            type="password"
            id="password"
            name="password"
            autocomplete="current-password"
            required
          />
        </div>
        <div class="field full">
          <button class="button full" type="submit">Sign in</button>
        </div>
      </form>
      <p id="form-message" class="message" role="status"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
      <p>New farmer? <a href="signup.php">Create an account</a></p>
    </main>
    <!-- Supporting illustration and brief product context. -->
    <aside class="auth-art">
      <a class="auth-art-brand" href="index.php"><img src="images/KAA-Logo.png" alt="" /><span>Kenya Agro-Advisory</span></a>
      <img class="auth-art-seedlings" src="images/seedlings.jpg" alt="" />
      <div class="auth-art-inner">
        <p class="eyebrow">Support for every role</p>
        <h2>Guidance should be traceable and reviewed.</h2>
        <ul class="auth-benefits">
          <li>Farmers can request advice and submit reports.</li>
          <li>Administrators can manage accounts and review reports.</li>
        </ul>
      </div>
    </aside>
    <script src="js/app.js" defer></script>
  </body>
</html>
