<?php
// Prevent the development seeder from being run through a public web request.
if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  exit('Run this seeder from the command line.');
}

// Load the database and reference data, then create/update the demo dataset.
require __DIR__ . DIRECTORY_SEPARATOR . 'conn.php';
require __DIR__ . DIRECTORY_SEPARATOR . 'agricultural_data.php';
require __DIR__ . DIRECTORY_SEPARATOR . 'agricultural_seed.php';

$conn->exec("ALTER TABLE users MODIFY role VARCHAR(20) NOT NULL DEFAULT 'farmer'");
$conn->exec("UPDATE users SET role = 'admin' WHERE role IN ('officer', 'curator')");
// Ensure a demo administrator exists without replacing an existing account's password.
$sql = "INSERT IGNORE INTO users (name,email,password_hash,role) VALUES (?,?,?,?)";
$stmt = $conn->prepare($sql);
$stmt->execute(['Administrator', 'admin@agro.test', password_hash('Admin123!', PASSWORD_DEFAULT), 'admin']);

$counts = seed_agricultural_data($conn);
// Print a concise import summary for the person running the command.
echo sprintf(
  "Agricultural data ready: %d crops, %d farming stages, %d county profiles and %d rules (%d county-specific).%s",
  $counts['crops'],
  $counts['stages'],
  $counts['counties'],
  $counts['rules'],
  $counts['county_rules'],
  $counts['already_seeded'] ? ' Existing dataset was already current.' : ' Dataset was updated.'
);