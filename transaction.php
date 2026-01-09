<?php
// Handle cash in / cash out transactions for authenticated users
ini_set('display_errors', '0');
error_reporting(0);
session_start();
ob_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';
require_once 'crypto.php';

if (!isset($_SESSION['user_id'])) {
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>'Not authenticated']);
    exit;
}

$uid = $_SESSION['user_id'];
$type = isset($_POST['type']) ? $_POST['type'] : '';
$amount = isset($_POST['amount']) ? $_POST['amount'] : '';
$code = isset($_POST['code']) ? $_POST['code'] : '';

if (!in_array($type, ['in','out'])) {
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>'Invalid type']);
    exit;
}
$amount = floatval($amount);
if ($amount <= 0) {
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>'Invalid amount']);
    exit;
}

// verify code (pin) and create a pending transaction
// fetch both encrypted PIN (pin_enc) and legacy pin_hash
$stmt = $mysqli->prepare('SELECT pin_enc, pin_hash FROM users WHERE id = ? LIMIT 1');
if (!$stmt) { ob_end_clean(); echo json_encode(['success'=>false,'error'=>'DB error']); exit; }
$stmt->bind_param('i', $uid);
$stmt->execute();
$stmt->bind_result($pin_enc, $pin_hash);
$ok = $stmt->fetch();
$stmt->close();
if (!$ok) { ob_end_clean(); echo json_encode(['success'=>false,'error'=>'User not found']); exit; }
// verify using encrypted PIN if present, otherwise fallback to hashed PIN
if (!empty($pin_enc)) {
    $dec = decrypt_pin($pin_enc);
    if ($dec === null || $dec !== $code) {
        @file_put_contents(__DIR__ . '/server.log', date('c') . " transaction: invalid PIN for user={$uid} from=" . ($_SERVER['REMOTE_ADDR'] ?? 'cli') . "\n", FILE_APPEND);
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Invalid PIN']);
        exit;
    }
} else {
    if (empty($pin_hash)) { ob_end_clean(); echo json_encode(['success'=>false,'error'=>'No PIN set. Please set a PIN during signup.']); exit; }
    if (!password_verify($code, $pin_hash)) {
        @file_put_contents(__DIR__ . '/server.log', date('c') . " transaction: invalid PIN for user={$uid} from=" . ($_SERVER['REMOTE_ADDR'] ?? 'cli') . "\n", FILE_APPEND);
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Invalid PIN']);
        exit;
    }
}


// store pending transaction (amount signed), will be applied when admin confirms
$signed = ($type === 'in') ? $amount : -$amount;
$status_pending = 'pending';
$ins = $mysqli->prepare('INSERT INTO transactions (user_id,amount,type,entered_code,status) VALUES (?,?,?,?,?)');
if (!$ins) { $err = $mysqli->error; @file_put_contents(__DIR__ . '/server.log', date('c') . " transaction: prepare failed ({$err}) user={$uid}\n", FILE_APPEND); ob_end_clean(); echo json_encode(['success'=>false,'error'=>'DB prepare failed: '.$err]); exit; }
$ins->bind_param('idsss', $uid, $signed, $type, $code, $status_pending);
if (!$ins->execute()) {
    $err = $ins->error;
    @file_put_contents(__DIR__ . '/server.log', date('c') . " transaction: execute failed ({$err}) user={$uid}\n", FILE_APPEND);
    $ins->close();
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>$err]);
    exit;
}
$txid = $ins->insert_id;
$ins->close();
$mysqli->close();

ob_end_clean();
echo json_encode(['success'=>true,'pending'=>true,'tx_id'=>$txid]);
exit;
