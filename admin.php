<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    header('Location: index.html');
    exit;
}

// fetch pending transactions
$sql = "SELECT t.id, t.user_id, u.email, t.amount, t.type, t.entered_code, t.created_at
        FROM transactions t
        JOIN users u ON u.id = t.user_id
        WHERE t.status = 'pending'
        ORDER BY t.created_at ASC";
$res = $mysqli->query($sql);
$rows = [];
if ($res) {
    while ($r = $res->fetch_assoc()) {
        // compute user's current confirmed balance
        $bq = $mysqli->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id = ? AND status = "confirmed"');
        $bq->bind_param('i', $r['user_id']);
        $bq->execute();
        $bq->bind_result($bal);
        $bq->fetch();
        $bq->close();
        $r['balance'] = sprintf('%.2f', $bal);
        $rows[] = $r;
    }
    $res->close();
}
$mysqli->close();
?>
<?php
function pretty_type_label($t){
  switch($t){
    case 'in': return 'Cash In';
    case 'out': return 'Cash Out';
    case 'transfer_in': return 'Receive';
    case 'transfer_out': return 'Cash Sent';
    default: return htmlspecialchars($t);
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin — Pending Transactions</title>
  <link rel="stylesheet" href="style.css">
  <style>table{width:100%;border-collapse:collapse}td,th{border:1px solid #ddd;padding:8px}</style>
</head>
<body>
  <div class="container">
    <div class="site-header">
      <div>
        <div class="logo">Admin Console</div>
        <div class="small muted">Pending Transactions</div>
      </div>
      <div class="nav-links">
        <a href="admin_history.php">All Transactions</a> |
        <a href="users.php">Users</a> |
        <a href="logout.php" class="logout">Log out</a>
      </div>
    </div>
    <div class="card">
      <div class="table-wrapper">
        <table>
          <thead>
            <tr><th>ID</th><th>Email</th><th>Current Balance</th><th>Requested Amount</th><th>Type</th><th>Entered Code</th><th>Created At</th><th>Action</th></tr>
          </thead>
          <tbody>
<?php foreach($rows as $r): ?>
            <tr id="tx-<?php echo $r['id']; ?>">
              <td><?php echo $r['id']; ?></td>
              <td><?php echo htmlspecialchars($r['email']); ?></td>
              <td><?php echo htmlspecialchars($r['balance']); ?></td>
              <td><?php echo number_format((float)$r['amount'],2); ?></td>
              <td><?php echo pretty_type_label($r['type']); ?></td>
              <td><?php echo htmlspecialchars($r['entered_code']); ?></td>
              <td><?php echo $r['created_at']; ?></td>
              <td>
                <button class="btn-sm primary" onclick="adminAction(<?php echo $r['id']; ?>,'confirm')">Confirm</button>
                <button class="btn-sm danger" onclick="adminAction(<?php echo $r['id']; ?>,'reject')">Reject</button>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div style="margin-top: 20px; text-align: right;">
      <a href="home.php" class="btn" style="margin-right: 10px;">Home</a>
      <a href="admin_settings.php" class="btn primary">Settings</a>
    </div>
  </div>
  <script>
    async function adminAction(id,action){
      if (!confirm(action+' transaction #'+id+' ?')) return;
      const form = new FormData(); form.append('tx_id', id); form.append('action', action);
      try{
        const res = await fetch('admin_action.php',{method:'POST',body:form,credentials:'same-origin'});
        const json = await res.json();
        if (json.success){
          document.getElementById('tx-'+id).remove();
          alert('Done');
        } else alert('Error: '+(json.error||'unknown'));
      }catch(e){alert('Network error')}
    }
  </script>
</body>
</html>
