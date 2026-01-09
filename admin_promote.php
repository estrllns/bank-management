<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors',0); error_reporting(0);
require_once 'db.php';

if (!isset($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    echo json_encode(['success'=>false,'error'=>'Not authorized']); exit;
}

$uid = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
if ($uid <= 0) { echo json_encode(['success'=>false,'error'=>'Invalid user id']); exit; }

$stmt = $mysqli->prepare('UPDATE users SET is_admin = 1 WHERE id = ?');
if (!$stmt) { echo json_encode(['success'=>false,'error'=>'DB error']); exit; }
$stmt->bind_param('i', $uid);
if (!$stmt->execute()) { $err = $stmt->error; $stmt->close(); echo json_encode(['success'=>false,'error'=>$err]); exit; }
$stmt->close();
$mysqli->close();

echo json_encode(['success'=>true]);
exit;

?>
