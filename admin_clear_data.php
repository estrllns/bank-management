<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors',0); error_reporting(0);
require_once 'db.php';

if (!isset($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    echo json_encode(['success'=>false,'error'=>'Not authorized']); exit;
}

$errors = [];
// Delete transactions and reset auto-increment
if (!$mysqli->query('DELETE FROM transactions')) {
  $errors[] = 'transactions delete failed: '.$mysqli->error;
} else {
  $mysqli->query('ALTER TABLE transactions AUTO_INCREMENT=1');
}
// Delete customers and reset auto-increment
if (!$mysqli->query('DELETE FROM customers')) {
  $errors[] = 'customers delete failed: '.$mysqli->error;
} else {
  $mysqli->query('ALTER TABLE customers AUTO_INCREMENT=1');
}

// remove cached QR images
$qrDir = __DIR__ . '/qrcodes';
if (is_dir($qrDir)){
  $files = glob($qrDir . '/*');
  foreach($files as $f){ if (is_file($f)) @unlink($f); }
}

// option: clear server log
@file_put_contents(__DIR__ . '/server.log', date('c') . " admin_clear_data: performed by user=" . ($_SESSION['user_id'] ?? 'unknown') . "\n");

$mysqli->close();
if (!empty($errors)) echo json_encode(['success'=>false,'errors'=>$errors]); else echo json_encode(['success'=>true]);
exit;

?>
