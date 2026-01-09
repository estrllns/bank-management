<?php
// Public QR view: show total confirmed balance and latest confirmed transaction for a token
ini_set('display_errors',0); error_reporting(0);
header('Content-Type: text/html; charset=utf-8');
require_once 'db.php';

$token = isset($_GET['token']) ? trim($_GET['token']) : '';
if ($token === '') {
    http_response_code(400);
    echo '<h2>Invalid token</h2>'; exit;
}

$stmt = $mysqli->prepare('SELECT id,name,email FROM users WHERE qr_token = ? LIMIT 1');
if (!$stmt) { http_response_code(500); echo '<h2>Server error</h2>'; exit; }
$stmt->bind_param('s', $token);
$stmt->execute();
$res = $stmt->get_result();
if (!$res || $res->num_rows === 0) { http_response_code(404); echo '<h2>Not found</h2>'; exit; }
$user = $res->fetch_assoc();
$stmt->close();

$uid = intval($user['id']);
// balance
$b = $mysqli->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id = ? AND status = "confirmed"');
$b->bind_param('i',$uid); $b->execute(); $b->bind_result($bal); $b->fetch(); $b->close();

// latest confirmed transaction
$t = $mysqli->prepare('SELECT id,amount,type,created_at,confirmed_at FROM transactions WHERE user_id = ? AND status = "confirmed" ORDER BY confirmed_at DESC LIMIT 1');
$latest = null;
if ($t) { $t->bind_param('i',$uid); $t->execute(); $res2 = $t->get_result(); if ($res2 && $res2->num_rows>0) { $latest = $res2->fetch_assoc(); } $t->close(); }

$mysqli->close();

?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Account Summary</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <div class="site-header">
      <div>
        <div class="logo">Bank Database</div>
        <div class="small muted">Public Account View</div>
      </div>
      <div class="nav-links">
        <!-- Home link intentionally removed for public QR view -->
      </div>
    </div>
    <div class="card" style="max-width:680px;margin:18px auto;text-align:left">
      <h2>Account Summary</h2>
      <p><strong>Name:</strong> <?php echo htmlspecialchars($user['name']); ?></p>
      <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
      <p><strong>Total Confirmed Balance:</strong> <?php echo number_format((float)$bal,2); ?></p>
      <h3>Latest Confirmed Transaction</h3>
      <?php if ($latest): ?>
        <p><strong>ID:</strong> <?php echo htmlspecialchars($latest['id']); ?></p>
        <p><strong>Amount:</strong> <?php echo number_format((float)$latest['amount'],2); ?></p>
        <p><strong>Type:</strong> <?php echo htmlspecialchars($latest['type']); ?></p>
        <p><strong>Confirmed At:</strong> <?php echo htmlspecialchars($latest['confirmed_at']); ?></p>
      <?php else: ?>
        <p>No confirmed transactions yet.</p>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
