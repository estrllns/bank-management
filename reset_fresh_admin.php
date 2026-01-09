<?php
// Script to delete ALL accounts and create a fresh admin
require_once 'db.php';

// Delete all transactions
$mysqli->query("DELETE FROM transactions");
$deleted_transactions = $mysqli->affected_rows;

// Delete all users
$mysqli->query("DELETE FROM users");
$deleted_users = $mysqli->affected_rows;

// Create a fresh new admin account
$email = 'admin@gmail.com';
$password = password_hash('admin123', PASSWORD_DEFAULT);
$name = 'admin';
$pin = password_hash('1234', PASSWORD_DEFAULT);

$stmt = $mysqli->prepare("INSERT INTO users (name, email, password_hash, is_admin, pin_hash) VALUES (?, ?, ?, 1, ?)");
$stmt->bind_param('ssss', $name, $email, $password, $pin);
$stmt->execute();
$new_admin_id = $mysqli->insert_id;
$stmt->close();

$mysqli->close();

echo "<!doctype html>
<html lang='en'>
<head>
  <meta charset='utf-8'>
  <title>Database Reset Complete</title>
  <link rel='stylesheet' href='style.css'>
</head>
<body>
  <div class='container'>
    <div class='card'>
      <h1>✓ Database Reset Complete</h1>
      <p><strong>All accounts deleted and fresh admin created.</strong></p>
      <hr>
      <p><strong>Deleted:</strong></p>
      <ul>
        <li>{$deleted_users} user account(s)</li>
        <li>{$deleted_transactions} transaction(s)</li>
      </ul>
      <hr>
      <p><strong>New Admin Account Created:</strong></p>
      <p>ID: <code>{$new_admin_id}</code></p>
      <p>Email: <code>{$email}</code></p>
      <p>Password: <code>admin123</code></p>
      <p>PIN: <code>1234</code></p>
      <hr>
      <p><a href='index.html' class='btn primary'>Go to Login</a></p>
    </div>
  </div>
</body>
</html>";
?>
