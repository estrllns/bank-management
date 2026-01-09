<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    header('Location: index.html');
    exit;
}

$user_filter = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$sql = "SELECT t.id, t.user_id, u.email AS user_email, t.amount, t.type, t.status, t.entered_code, t.created_at, t.confirmed_at, a.email AS admin_email
        FROM transactions t
        JOIN users u ON u.id = t.user_id
        LEFT JOIN users a ON a.id = t.admin_id";
if ($user_filter > 0) {
    $sql .= " WHERE t.user_id = " . $user_filter;
}
$sql .= " ORDER BY t.created_at DESC LIMIT 1000";

$res = $mysqli->query($sql);
$rows = [];
if ($res) {
    while ($r = $res->fetch_assoc()) { $rows[] = $r; }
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
  <title>Admin — All Transactions</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <div class="site-header">
      <div>
        <div class="logo">Admin — Transactions</div>
        <div class="small muted">Recent activity (limit 1000)</div>
      </div>
      <div class="nav-links">
        <a href="admin.php">Pending</a>
        <a href="users.php">Users</a>
        <a href="logout.php" class="logout">Log out</a>
      </div>
    </div>
    <div class="card">
      <div class="table-wrapper">
      <table>
        <thead>
            <tr><th>ID</th><th>User</th><th>Amount</th><th>Type</th><th>Status</th><th>Entered Code</th><th>Created At</th><th>Confirmed At</th></tr>
          </thead>
        <tbody>
<?php if (!empty($rows)): foreach($rows as $r): ?>
        <tr>
          <td><?php echo $r['id']; ?></td>
          <td><a href="admin_history.php?user_id=<?php echo $r['user_id']; ?>"><?php echo htmlspecialchars($r['user_email']); ?></a></td>
          <td><?php echo number_format((float)$r['amount'],2); ?></td>
          <td class="type-<?php echo htmlspecialchars($r['type']); ?>"><?php echo pretty_type_label($r['type']); ?></td>
          <td><?php
                $s = $r['status'];
                if ($s === 'pending') echo '<span class="badge pending">Pending</span>';
                elseif ($s === 'confirmed') echo '<span class="badge confirmed">Confirmed</span>';
                elseif ($s === 'rejected') echo '<span class="badge rejected">Rejected</span>';
                else echo htmlspecialchars($s);
              ?></td>
          <td><?php echo htmlspecialchars($r['entered_code']); ?></td>
          <td><?php echo htmlspecialchars($r['created_at']); ?></td>
          <td><?php echo htmlspecialchars($r['confirmed_at']); ?></td>
        </tr>
<?php endforeach; else: ?>
        <tr><td colspan="8">No transactions found</td></tr>
<?php endif; ?>
        </tbody>
      </table>
      </div>
    </div>
    <div style="margin-top: 20px; text-align: right;">
      <a href="home.php" class="btn" style="margin-right: 10px;">Home</a>
      <a href="admin_settings.php" class="btn primary">Settings</a>
    </div>
  </div>
</body>
</html>
