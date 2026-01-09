<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    header('Location: index.html');
    exit;
}

$res = $mysqli->query('SELECT id,name,email,created_at,is_admin,pin_hash,pin_enc FROM users ORDER BY created_at DESC');
$users = [];
if ($res) { while ($r = $res->fetch_assoc()) { $users[] = $r; } $res->close(); }
$mysqli->close();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin — Users</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <div class="site-header">
      <div>
        <div class="logo">Admin — Users</div>
        <div class="small muted">Manage user accounts</div>
      </div>
      <div class="nav-links">
        <a href="admin.php">Pending</a>
        <a href="admin_history.php">All Transactions</a>
        <a href="logout.php" class="logout">Log out</a>
      </div>
    </div>
    <div class="card">
      <div class="table-wrapper">
      <table>
        <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Admin</th><th>Created At</th><th>Action</th></tr></thead>
      <tbody>
<?php if (!empty($users)): foreach($users as $u): ?>
        <tr>
          <td><?php echo $u['id']; ?></td>
          <td><?php echo htmlspecialchars($u['name']); ?></td>
          <td><?php echo htmlspecialchars($u['email']); ?></td>
          <td><?php echo $u['is_admin'] ? 'Yes' : 'No'; ?></td>
          <td><?php echo $u['created_at']; ?></td>
          <td>
            <?php if (!$u['is_admin']): ?>
              <button class="promote" data-id="<?php echo $u['id']; ?>">Promote</button>
            <?php else: ?>
              —
            <?php endif; ?>
          </td>
        </tr>
<?php endforeach; else: ?>
        <tr><td colspan="6">No users found</td></tr>
<?php endif; ?>
      </tbody>
    </table>
    </div>
    <div style="margin-top: 20px; text-align: right;">
      <a href="home.php" class="btn" style="margin-right: 10px;">Home</a>
      <a href="admin_settings.php" class="btn primary">Settings</a>
    </div>
  </div>
  <script>
    document.addEventListener('click', async function(e){
      if (!e.target.matches('button.promote')) return;
      const id = e.target.getAttribute('data-id');
      if (!confirm('Promote user #'+id+' to admin?')) return;
      try{
        const fd = new FormData(); fd.append('user_id', id);
        const res = await fetch('admin_promote.php', { method: 'POST', body: fd, credentials: 'same-origin' });
        const j = await res.json();
        if (j.success) { alert('User promoted'); window.location.reload(); } else alert('Error: '+(j.error||'unknown'));
      }catch(err){ alert('Network error'); }
    });
  </script>
  </div>
</body>
</html>
