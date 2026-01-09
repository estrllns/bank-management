<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors',0); error_reporting(0);
require_once 'db.php';

if (!isset($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    echo json_encode(['success'=>false,'error'=>'Not authorized']); exit;
}

$tx_id = isset($_POST['tx_id']) ? intval($_POST['tx_id']) : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';
if ($tx_id <= 0 || !in_array($action, ['confirm','reject'])) { echo json_encode(['success'=>false,'error'=>'Invalid request']); exit; }

// fetch transaction
$stmt = $mysqli->prepare('SELECT id,user_id,amount,status FROM transactions WHERE id = ? LIMIT 1');
if (!$stmt) { echo json_encode(['success'=>false,'error'=>'DB error']); exit; }
$stmt->bind_param('i', $tx_id);
$stmt->execute();
$stmt->bind_result($id,$user_id,$amount,$status);
if (!$stmt->fetch()) { $stmt->close(); echo json_encode(['success'=>false,'error'=>'Not found']); exit; }
$stmt->close();
if ($status !== 'pending') { echo json_encode(['success'=>false,'error'=>'Not pending']); exit; }

if ($action === 'reject') {
    $u = $mysqli->prepare('UPDATE transactions SET status = "rejected", admin_id = ?, confirmed_at = NOW() WHERE id = ?');
    $u->bind_param('ii', $_SESSION['user_id'], $tx_id);
    $ok = $u->execute(); $u->close();
    if (!$ok) { echo json_encode(['success'=>false,'error'=>'DB update failed']); exit; }
    echo json_encode(['success'=>true]); exit;
}

// confirm: set status confirmed and set admin_id and confirmed_at
$u = $mysqli->prepare('UPDATE transactions SET status = "confirmed", admin_id = ?, confirmed_at = NOW() WHERE id = ?');
if (!$u) { echo json_encode(['success'=>false,'error'=>'DB update failed']); exit; }
$u->bind_param('ii', $_SESSION['user_id'], $tx_id);
if (!$u->execute()) { $u->close(); echo json_encode(['success'=>false,'error'=>'DB update failed']); exit; }
$u->close();
$
// build qr_code_url pointing to transaction receipt page and save it
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
$qr_url = $scheme . '://' . $host . $base . '/transaction_view.php?tx_id=' . intval($tx_id);
$v = $mysqli->prepare('UPDATE transactions SET qr_code_url = ? WHERE id = ?');
if ($v) { $v->bind_param('si', $qr_url, $tx_id); $v->execute(); $v->close(); }

// return new balance for that user
$b = $mysqli->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id = ? AND status = "confirmed"');
$b->bind_param('i', $user_id);
$b->execute();
$b->bind_result($bal);
$b->fetch();
$b->close();
echo json_encode(['success'=>true,'balance'=>sprintf('%.2f',$bal),'qr_url'=>$qr_url]);
exit;
