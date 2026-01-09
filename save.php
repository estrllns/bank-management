<?php
// Ensure clean JSON output and log errors
ini_set('display_errors', '0');
error_reporting(0);
ob_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';

$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
$message = isset($_POST['message']) ? trim($_POST['message']) : '';

if ($name === '' || $email === '') {
    @file_put_contents(__DIR__ . '/server.log', date('c') . " save: missing name/email from=" . ($_SERVER['REMOTE_ADDR'] ?? 'cli') . "\n", FILE_APPEND);
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>'Name and email required']);
    exit;
}

$stmt = $mysqli->prepare('INSERT INTO customers (name,email,phone,message) VALUES (?,?,?,?)');
if (!$stmt) {
    $err = $mysqli->error;
    @file_put_contents(__DIR__ . '/server.log', date('c') . " save: prepare failed: {$err}\n", FILE_APPEND);
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>'Prepare failed']);
    exit;
}
$stmt->bind_param('ssss', $name, $email, $phone, $message);
$ok = $stmt->execute();
if (!$ok) {
    $err = $stmt->error;
    @file_put_contents(__DIR__ . '/server.log', date('c') . " save: execute failed: {$err}\n", FILE_APPEND);
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>$err]);
    $stmt->close();
    $mysqli->close();
    exit;
} else {
    $id = $stmt->insert_id;
    $stmt->close();
    $mysqli->close();
    ob_end_clean();
    echo json_encode(['success'=>true,'id'=>$id]);
    exit;
}
