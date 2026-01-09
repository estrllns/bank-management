<?php
// Display a read-only transaction receipt for a given tx_id
session_start();
require_once 'db.php';
ini_set('display_errors',0); error_reporting(0);

$tx_id = isset($_GET['tx_id']) ? intval($_GET['tx_id']) : 0;
if ($tx_id <= 0) { http_response_code(400); echo 'Invalid transaction id'; exit; }

$stmt = $mysqli->prepare('SELECT t.id,t.user_id,u.name,u.email,t.amount,t.type,t.status,t.entered_code,t.created_at,t.confirmed_at,t.qr_code_url FROM transactions t JOIN users u ON u.id = t.user_id WHERE t.id = ? LIMIT 1');
if (!$stmt) { http_response_code(500); echo 'Server error'; exit; }
$stmt->bind_param('i',$tx_id); $stmt->execute(); $res = $stmt->get_result();
if (!$res || $res->num_rows === 0) { http_response_code(404); echo 'Not found'; exit; }
$row = $res->fetch_assoc(); $stmt->close(); $mysqli->close();

function pretty_type_label($t){
  switch($t){
    case 'in': return 'Cash In';
    case 'out': return 'Cash Out';
    case 'transfer_in': return 'Receive';
    case 'transfer_out': return 'Cash Sent';
    default: return htmlspecialchars($t);
  }
}

?><!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Transaction Receipt</title>
<link rel="stylesheet" href="style.css">
<style>.receipt{max-width:720px;margin:18px auto;padding:12px;background:#fff;border:2px solid #cfdff8}</style>
</head><body>
  <div class="container">
    <div class="receipt">
      <h2>Transaction Receipt</h2>
      <p><strong>ID:</strong> <?php echo htmlspecialchars($row['id']); ?></p>
      <p><strong>User:</strong> <?php echo htmlspecialchars($row['name']).' ('.htmlspecialchars($row['email']).')'; ?></p>
      <p><strong>Amount:</strong> <?php echo number_format((float)$row['amount'],2); ?></p>
      <p><strong>Type:</strong> <?php echo pretty_type_label($row['type']); ?></p>
      <p><strong>Status:</strong> <?php echo htmlspecialchars($row['status']); ?></p>
      <p><strong>Created At:</strong> <?php echo htmlspecialchars($row['created_at']); ?></p>
      <p><strong>Confirmed At:</strong> <?php echo htmlspecialchars($row['confirmed_at']); ?></p>
      <?php if (!empty($row['qr_code_url'])): ?>
        <h3>Shareable QR</h3>
        <div id="bigqr"></div>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
        <script>new QRCode(document.getElementById('bigqr'), { text: '<?php echo addslashes($row['qr_code_url']); ?>', width: 300, height: 300 });</script>
      <?php endif; ?>
    </div>
  </div>
</body></html>
