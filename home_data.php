<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors',0); error_reporting(0);
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false,'error'=>'Not authenticated']); exit; }
$uid = $_SESSION['user_id'];

$out = ['success'=>true,'balance'=>0,'pending'=>[],'confirmed'=>[]];

$b = $mysqli->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id = ? AND status = "confirmed"');
$b->bind_param('i',$uid); $b->execute(); $b->bind_result($bal); $b->fetch(); $b->close();
$out['balance'] = sprintf('%.2f',$bal);

$p = $mysqli->prepare('SELECT id, amount, type, created_at FROM transactions WHERE user_id = ? AND status = "pending" ORDER BY created_at DESC');
if ($p) { $p->bind_param('i',$uid); $p->execute(); $res = $p->get_result(); if ($res) { while($r=$res->fetch_assoc()){ $out['pending'][]=$r; } $res->free(); } $p->close(); }

$c = $mysqli->prepare('SELECT id, amount, type, created_at, confirmed_at, qr_code_url FROM transactions WHERE user_id = ? AND status = "confirmed" ORDER BY created_at DESC');
if ($c) { $c->bind_param('i',$uid); $c->execute(); $res = $c->get_result(); if ($res) { while($r=$res->fetch_assoc()){ $out['confirmed'][]=$r; } $res->free(); } $c->close(); }

$mysqli->close();
echo json_encode($out);
exit;

?>
