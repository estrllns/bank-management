<?php
session_start();
require_once 'db.php';
require_once 'crypto.php';
if (!isset($_SESSION['user_id'])) { header('Location: index.html'); exit; }
$sender_id = $_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: home.php'); exit; }
$recipient_id = isset($_POST['recipient_id']) ? intval($_POST['recipient_id']) : 0;
$recipient_email = isset($_POST['recipient_email']) ? trim($_POST['recipient_email']) : '';
$amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
$code = isset($_POST['code']) ? trim($_POST['code']) : '';
if ($recipient_id <= 0 || $amount <= 0 || !preg_match('/^[0-9]{4}$/',$code)) { echo 'Invalid request'; exit; }
// verify recipient exists
$r = $mysqli->prepare('SELECT id,email FROM users WHERE id = ? LIMIT 1');
$r->bind_param('i',$recipient_id); $r->execute(); $res = $r->get_result();
if (!$res || $res->num_rows === 0) { echo 'Recipient not found'; exit; }
$rec = $res->fetch_assoc(); $r->close();
// ensure the posted email matches the recipient's email in DB
if ($recipient_email === '' || strcasecmp($rec['email'], $recipient_email) !== 0) { echo 'Recipient mismatch'; exit; }
// prevent sending to self
if ($recipient_id === $sender_id) { echo 'Cannot send to yourself'; exit; }
// verify PIN again
$p = $mysqli->prepare('SELECT pin_enc,pin_hash FROM users WHERE id = ? LIMIT 1');
$p->bind_param('i',$sender_id); $p->execute(); $p->bind_result($pin_enc,$pin_hash); $ok = $p->fetch(); $p->close();
if (!$ok) { echo 'Sender not found'; exit; }
if (!empty($pin_enc)) { $dec = decrypt_pin($pin_enc); if ($dec === null || $dec !== $code) { echo 'Invalid PIN'; exit; } }
else { if (empty($pin_hash) || !password_verify($code,$pin_hash)) { echo 'Invalid PIN'; exit; } }

// perform transfer within DB transaction
try {
  $mysqli->begin_transaction();
  // re-check sender balance with row lock
  $lock = $mysqli->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id = ? AND status = "confirmed" FOR UPDATE');
  $lock->bind_param('i',$sender_id); $lock->execute(); $lock->bind_result($bal); $lock->fetch(); $lock->close();
  if ($bal < $amount) { $mysqli->rollback(); echo 'Insufficient funds'; exit; }
  // insert sender transaction (negative amount) - mark as transfer_out
  $type_out = 'transfer_out';
  $entered = $code;
  $signed_out = -1 * $amount;
  $ins = $mysqli->prepare('INSERT INTO transactions (user_id,amount,type,entered_code,status,created_at,confirmed_at) VALUES (?,?,?,?,?,NOW(),NOW())');
  if (!$ins) { $mysqli->rollback(); echo 'DB prepare error'; exit; }
  $status_confirmed = 'confirmed';
  $ins->bind_param('idsss', $sender_id, $signed_out, $type_out, $entered, $status_confirmed);
  if (!$ins->execute()) { $err = $ins->error; $ins->close(); $mysqli->rollback(); echo 'DB error: '.$err; exit; }
  $sender_tx = $ins->insert_id; $ins->close();
  // insert recipient transaction (positive amount) - mark as transfer_in
  $type_in = 'transfer_in';
  $ins2 = $mysqli->prepare('INSERT INTO transactions (user_id,amount,type,entered_code,status,created_at,confirmed_at) VALUES (?,?,?,?,?,NOW(),NOW())');
  if (!$ins2) { $mysqli->rollback(); echo 'DB prepare error'; exit; }
  $ins2->bind_param('idsss', $recipient_id, $amount, $type_in, $entered, $status_confirmed);
  if (!$ins2->execute()) { $err = $ins2->error; $ins2->close(); $mysqli->rollback(); echo 'DB error: '.$err; exit; }
  $recipient_tx = $ins2->insert_id; $ins2->close();
  // generate qr url for sender transaction and update
  $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
  $host = $_SERVER['HTTP_HOST'];
  $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
  $qr_url = $scheme . '://' . $host . $base . '/transaction_view.php?tx_id=' . $sender_tx;
  $u = $mysqli->prepare('UPDATE transactions SET qr_code_url = ? WHERE id = ?');
  $u->bind_param('si', $qr_url, $sender_tx); $u->execute(); $u->close();

  $mysqli->commit();
  $mysqli->close();
  // redirect to receipt for sender transaction
  header('Location: transaction_view.php?tx_id=' . $sender_tx);
  exit;
} catch (Exception $e) {
  if ($mysqli->errno) $mysqli->rollback();
  echo 'Server error'; exit;
}
