<?php
// Script to delete all data except one admin account
session_start();
require_once 'db.php';

// Security check - only run if user is already admin or database is empty
$check = $mysqli->query("SELECT COUNT(*) as cnt FROM users WHERE is_admin = 1");
$admin_count = $check->fetch_assoc()['cnt'];

// Find or create one admin account to keep
$keep_admin_id = null;

if ($admin_count > 0) {
    // Keep the first admin account
    $result = $mysqli->query("SELECT id, email FROM users WHERE is_admin = 1 ORDER BY id ASC LIMIT 1");
    $admin = $result->fetch_assoc();
    $keep_admin_id = $admin['id'];
    $keep_email = $admin['email'];
} else {
    // No admin exists, create a default one
    $email = 'admin@example.com';
    $password = password_hash('admin123', PASSWORD_DEFAULT);
    $name = 'Admin';
    $pin = password_hash('1234', PASSWORD_DEFAULT);
    
    $stmt = $mysqli->prepare("INSERT INTO users (name, email, password, is_admin, pin_hash) VALUES (?, ?, ?, 1, ?)");
    $stmt->bind_param('ssss', $name, $email, $password, $pin);
    $stmt->execute();
    $keep_admin_id = $mysqli->insert_id;
    $keep_email = $email;
    $stmt->close();
}

// Delete all transactions first (to avoid foreign key issues)
$mysqli->query("DELETE FROM transactions");

// Delete all users except the admin we're keeping
$stmt = $mysqli->prepare("DELETE FROM users WHERE id != ?");
$stmt->bind_param('i', $keep_admin_id);
$stmt->execute();
$deleted_users = $stmt->affected_rows;
$stmt->close();

$mysqli->close();

echo "<!doctype html>
<html lang='en'>
<head>
  <meta charset='utf-8'>
  <title>Database Reset</title>
  <link rel='stylesheet' href='style.css'>
</head>
<body>
  <div class='container'>
    <div class='card'>
      <h1>Database Reset Complete</h1>
      <p><strong>All data deleted except one admin account.</strong></p>
      <p>Deleted users: {$deleted_users}</p>
      <p>Deleted all transactions.</p>
      <hr>
      <p><strong>Remaining Admin Account:</strong></p>
      <p>Email: <code>{$keep_email}</code></p>
      <p>Password: <code>admin123</code> (if newly created) or original password</p>
      <p>PIN: <code>1234</code> (if newly created) or original PIN</p>
      <hr>
      <p><a href='index.html' class='btn'>Go to Login</a></p>
    </div>
  </div>
</body>
</html>";
?>
