<?php
// Ensure clean JSON output and suppress warnings
ini_set('display_errors', '0');
error_reporting(0);
session_start();
ob_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';

$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

if ($email === '' || $password === '') {
    @file_put_contents(__DIR__ . '/server.log', date('c') . " login: missing fields for email={$email} from=" . ($_SERVER['REMOTE_ADDR'] ?? 'cli') . "\n", FILE_APPEND);
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>'Email and password required']);
    exit;
}

// fetch id, password_hash and is_admin
$stmt = $mysqli->prepare('SELECT id,password_hash,is_admin FROM users WHERE email = ? LIMIT 1');
if (!$stmt) {
    @file_put_contents(__DIR__ . '/server.log', date('c') . " login: prepare failed ({$mysqli->error}) for email={$email} from=" . ($_SERVER['REMOTE_ADDR'] ?? 'cli') . "\n", FILE_APPEND);
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>'DB prepare failed']);
    exit;
}
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->bind_result($id, $hash, $is_admin);
if ($stmt->fetch()) {
    if (password_verify($password, $hash)) {
        // Treat specific email as temporary admin
        $tempAdminEmail = 'realadmin@gmail.com';
        $is_admin = ($is_admin ? 1 : 0);
        if (strcasecmp($email, $tempAdminEmail) === 0) { $is_admin = 1; }
        $_SESSION['user_id'] = $id;
        $_SESSION['is_admin'] = ($is_admin ? 1 : 0);
        $stmt->close();
        $mysqli->close();
        ob_end_clean();
        echo json_encode(['success'=>true,'id'=>$id,'is_admin'=>($_SESSION['is_admin']?true:false)]);
        exit;
    } else {
        @file_put_contents(__DIR__ . '/server.log', date('c') . " login: invalid password for email={$email} from=" . ($_SERVER['REMOTE_ADDR'] ?? 'cli') . "\n", FILE_APPEND);
        $stmt->close();
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Invalid credentials']);
        exit;
    }
} else {
    @file_put_contents(__DIR__ . '/server.log', date('c') . " login: no user found for email={$email} from=" . ($_SERVER['REMOTE_ADDR'] ?? 'cli') . "\n", FILE_APPEND);
    $stmt->close();
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>'Invalid credentials']);
    exit;
}
