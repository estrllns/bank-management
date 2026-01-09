<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    header('Location: index.html'); exit;
}
$mysqli->close();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Settings</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <div class="site-header">
      <div>
        <div class="logo">Admin — Settings</div>
        <div class="small muted">Dangerous actions</div>
      </div>
      <div class="nav-links">
        <a href="admin.php">Pending</a>
        <a href="admin_history.php">All Transactions</a>
        <a href="users.php">Users</a>
        <a href="logout.php">Log out</a>
      </div>
    </div>
    <div class="card">
      <h2>Clear Input Data</h2>
      <p>This will delete all <strong>transactions</strong> and <strong>customers</strong> records and remove cached QR images. This cannot be undone.</p>
      <form id="clearForm" method="post" action="admin_clear_data.php">
        <div style="margin-top:12px">
          <button type="button" class="btn ghost" onclick="window.location='admin.php'">Cancel</button>
          <button type="submit" class="btn btn-danger">Clear All Data</button>
        </div>
      </form>
    </div>
  </div>
  <script>
    document.getElementById('clearForm').addEventListener('submit', async function(e){
      e.preventDefault();
      if (!confirm('Are you sure? This will permanently delete transactions and customer records.')) return;
      try{
        const res = await fetch('admin_clear_data.php', { method: 'POST', credentials: 'same-origin' });
        const j = await res.json();
        if (j.success){
          alert('Data cleared. Returning to admin.');
          window.location = 'admin.php';
        } else {
          alert('Error clearing data: ' + (j.errors ? j.errors.join('\n') : (j.error || 'unknown')));
        }
      } catch(err){ alert('Network error'); }
    });
  </script>
</body>
</html>
