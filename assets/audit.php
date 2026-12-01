<?php

// Keep the audit table available even when an older database has not imported it yet.
function ensure_audit_table(PDO $conn) {
  $conn->exec("CREATE TABLE IF NOT EXISTS audit_log (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    actor_name VARCHAR(100) NULL,
    `ACTION` VARCHAR(60) NOT NULL,
    details VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_log_created_at (created_at),
    CONSTRAINT audit_log_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  $columns = $conn->query('SHOW COLUMNS FROM audit_log')->fetchAll(PDO::FETCH_COLUMN);
  if (!in_array('actor_name', $columns, true)) {
    $conn->exec('ALTER TABLE audit_log ADD actor_name VARCHAR(100) NULL AFTER user_id');
  }
}

// Store a concise event and actor-name snapshot, without passwords or submitted content.
function write_audit_event(PDO $conn, ?int $userId, string $action, string $details = '') {
  if ($action === '' || strlen($action) > 60) {
    throw new InvalidArgumentException('Audit action must be between 1 and 60 characters.');
  }

  $actorName = null;
  if ($userId !== null) {
    $actor = $conn->prepare('SELECT NAME FROM users WHERE id = ?');
    $actor->execute([$userId]);
    $actorName = $actor->fetchColumn() ?: null;
  }

  $stmt = $conn->prepare('INSERT INTO audit_log (user_id, actor_name, `ACTION`, details) VALUES (?, LEFT(?, 100), ?, ?)');
  $stmt->execute([
    $userId,
    $actorName,
    $action,
    $details !== '' ? substr($details, 0, 255) : null,
  ]);
}
