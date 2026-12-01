<?php
// Local XAMPP database settings; use environment-based credentials for deployment.
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "agro_advisory_db";

try {
  // Enable PDO exceptions and use UTF-8 for all database text.
  $conn = new PDO(
    "mysql:host={$servername};dbname={$dbname};charset=utf8mb4",
    $username,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
  );
} catch (PDOException $e) {
  // Log technical details privately and return a non-sensitive setup message.
  error_log('Agro-Advisory database connection failed: ' . $e->getMessage());
  http_response_code(500);
  exit("Database unavailable. Start MySQL in XAMPP and confirm the agro_advisory_db database exists.");
}
?>