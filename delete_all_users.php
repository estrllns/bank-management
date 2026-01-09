<?php
// Script to delete all non-admin user accounts and their data
session_start();
require_once 'db.php';

// Security check - only admins can run this
if (!isset($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    header('Location: index.html');
    exit;
}

// Get list of non-admin user IDs
$result = $mysqli->query("SELECT id, email FROM users WHERE is_admin = 0");
$users_to_delete = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $users_to_delete[] = $row;
    }
    $result->close();
}

// Delete all transactions for non-admin users
$mysqli->query("DELETE FROM transactions WHERE user_id IN (SELECT id FROM users WHERE is_admin = 0)");
$deleted_transactions = $mysqli->affected_rows;

// Delete all non-admin users
$mysqli->query("DELETE FROM users WHERE is_admin = 0");
$deleted_users = $mysqli->affected_rows;

$mysqli->close();

// Log out if the current user was deleted (shouldn't happen if admin)
if ($deleted_users > 0) {
    session_destroy();
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Users Deleted</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <div class="card">
      <h1>All Non-Admin Users Deleted</h1>
      <p><strong>Deleted <?php echo $deleted_users; ?> user account(s)</strong></p>
      <p><strong>Deleted <?php echo $deleted_transactions; ?> transaction(s)</strong></p>
      <hr>
      <?php if (!empty($users_to_delete)): ?>
      <p><strong>Deleted accounts:</strong></p>
      <ul>
        <?php foreach ($users_to_delete as $user): ?>
        <li><?php echo htmlspecialchars($user['email']); ?> (ID: <?php echo $user['id']; ?>)</li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
      <p>No non-admin users found to delete.</p>
      <?php endif; ?>
      <hr>
      <p><a href="users.php" class="btn">Back to Users</a> <a href="admin.php" class="btn">Admin Dashboard</a></p>
    </div>
  </div>
</body>
</html>
