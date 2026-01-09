<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors',0); error_reporting(0);
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'error'=>'Not authenticated']);
    exit;
}

$uid = $_SESSION['user_id'];

// set is_admin flag for this user
$stmt = $mysqli->prepare('UPDATE users SET is_admin = 1 WHERE id = ?');
if (!$stmt) { echo json_encode(['success'=>false,'error'=>'DB error']); exit; }
$stmt->bind_param('i', $uid);
if (!$stmt->execute()) {
    $err = $stmt->error;
    $stmt->close();
    @file_put_contents(__DIR__ . '/server.log', date('c') . " become_admin: update failed ({$err}) user={$uid}\n", FILE_APPEND);
    echo json_encode(['success'=>false,'error'=>'DB update failed']);
    exit;
}
$stmt->close();
$mysqli->close();

// update session and redirect
$_SESSION['is_admin'] = 1;
echo json_encode(['success'=>true,'message'=>'Account is now admin']);
exit;
