<?php
session_start();
require_once 'db.php';
require_once 'crypto.php';
// simple confirmation page: validate recipient exists and PIN, then show confirm form
if (!isset($_SESSION['user_id'])) { header('Location: index.html'); exit; }
$uid = $_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: home.php'); exit; }
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
$code = isset($_POST['code']) ? trim($_POST['code']) : '';
if ($email === '' || $amount <= 0 || !preg_match('/^[0-9]{4}$/',$code)) {
  echo "<p>Invalid input. <a href=\"home.php\">Back</a></p>"; exit;
}
// lookup recipient
$s = $mysqli->prepare('SELECT id,name,email FROM users WHERE email = ? LIMIT 1');
if (!$s) { echo '<p>Server error</p>'; exit; }
$s->bind_param('s',$email); $s->execute(); $res = $s->get_result();
if (!$res || $res->num_rows === 0) { echo '<p>Recipient not found. <a href="home.php">Back</a></p>'; exit; }
$recipient = $res->fetch_assoc(); $s->close();
// verify PIN for sender
$p = $mysqli->prepare('SELECT pin_enc,pin_hash FROM users WHERE id = ? LIMIT 1');
$p->bind_param('i',$uid); $p->execute(); $p->bind_result($pin_enc,$pin_hash); $ok = $p->fetch(); $p->close();
if (!$ok) { echo '<p>Sender not found</p>'; exit; }
if (!empty($pin_enc)) {
  $dec = decrypt_pin($pin_enc);
  if ($dec === null || $dec !== $code) { echo '<p>Invalid PIN. <a href="home.php">Back</a></p>'; exit; }
} else {
  if (empty($pin_hash) || !password_verify($code,$pin_hash)) { echo '<p>Invalid PIN. <a href="home.php">Back</a></p>'; exit; }
}
// check sufficient funds
$bq = $mysqli->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id = ? AND status = "confirmed"');
$bq->bind_param('i',$uid); $bq->execute(); $bq->bind_result($bal); $bq->fetch(); $bq->close();
if ($bal < $amount) { echo '<p>Insufficient funds. <a href="home.php">Back</a></p>'; exit; }
$mysqli->close();
// render confirmation page
?><!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Confirm Send</title>
<link rel="stylesheet" href="style.css"></head><body>
  <div class="container">
    <div class="card">
      <h2>Confirm Transfer</h2>
      <p>From: <strong><?php echo htmlspecialchars($_SESSION['user_id']); ?></strong></p>
      <p>To: <strong><?php echo htmlspecialchars($recipient['name']); ?> (<?php echo htmlspecialchars($recipient['email']); ?>)</strong></p>
      <p>Amount: <strong><?php echo number_format($amount,2); ?></strong></p>
      <form method="post" action="send_execute.php">
        <input type="hidden" name="recipient_id" value="<?php echo (int)$recipient['id']; ?>">
        <input type="hidden" name="recipient_email" value="<?php echo htmlspecialchars($recipient['email']); ?>">
        <input type="hidden" name="amount" value="<?php echo htmlspecialchars($amount); ?>">
        <input type="hidden" name="code" value="<?php echo htmlspecialchars($code); ?>">
        <div style="margin-top:12px">
          <button type="button" onclick="window.location='home.php'" class="btn ghost">Cancel</button>
          <button type="submit" class="btn">Confirm and Send</button>
        </div>
      </form>
    </div>
  </div>
</body></html>

<?php
exit;
