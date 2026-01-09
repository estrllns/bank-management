<?php
// Ensure no stray output/warnings break JSON
ini_set('display_errors', '0');
error_reporting(0);
session_start();
ob_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';
require_once 'crypto.php';

$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

if ($name === '' || $email === '' || $password === '') {
    @file_put_contents(__DIR__ . '/server.log', date('c') . " signup: missing fields for email={$email} from=" . ($_SERVER['REMOTE_ADDR'] ?? 'cli') . "\n", FILE_APPEND);
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>'All fields required']);
    exit;
}

// check if email exists
$stmt = $mysqli->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
if ($stmt) {
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        @file_put_contents(__DIR__ . '/server.log', date('c') . " signup: email exists {$email} from=" . ($_SERVER['REMOTE_ADDR'] ?? 'cli') . "\n", FILE_APPEND);
        $stmt->close();
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Email already registered']);
        exit;
    }
    $stmt->close();
} else {
    @file_put_contents(__DIR__ . '/server.log', date('c') . " signup: prepare users select failed for email={$email} from=" . ($_SERVER['REMOTE_ADDR'] ?? 'cli') . "\n", FILE_APPEND);
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>'DB error']);
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$pin = isset($_POST['pin']) ? trim($_POST['pin']) : null;
// validate pin: optional but if provided must be exactly 4 digits
if ($pin !== null && $pin !== '') {
    if (!preg_match('/^[0-9]{4}$/', $pin)) {
        @file_put_contents(__DIR__ . '/server.log', date('c') . " signup: invalid pin format for email={$email}\n", FILE_APPEND);
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'PIN must be exactly 4 digits']);
        exit;
    }
    $pin_hash = password_hash($pin, PASSWORD_DEFAULT);
} else {
    $pin_hash = null;
}

// prepare encrypted pin for storage (reversible) as well as hash for compatibility
$pin_enc = null;
if ($pin !== null && $pin !== '') {
    $pin_enc = encrypt_pin($pin);
}

// insert including optional pin_hash and pin_enc
$ins = $mysqli->prepare('INSERT INTO users (name,email,password_hash,pin_hash,pin_enc) VALUES (?,?,?,?,?)');
if (!$ins) {
    @file_put_contents(__DIR__ . '/server.log', date('c') . " signup: prepare insert failed ({$mysqli->error}) for email={$email} from=" . ($_SERVER['REMOTE_ADDR'] ?? 'cli') . "\n", FILE_APPEND);
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>'Prepare failed']);
    exit;
}
$ins->bind_param('sssss', $name, $email, $hash, $pin_hash, $pin_enc);
$ok = $ins->execute();
if (!$ok) {
    $err = $ins->error;
    @file_put_contents(__DIR__ . '/server.log', date('c') . " signup: execute insert failed ({$err}) for email={$email} from=" . ($_SERVER['REMOTE_ADDR'] ?? 'cli') . "\n", FILE_APPEND);
    $ins->close();
    ob_end_clean();
    echo json_encode(['success'=>false,'error'=>$err]);
    exit;
} else {
    $_SESSION['user_id'] = $ins->insert_id;
    $id = $ins->insert_id;
    $ins->close();
    $mysqli->close();
    ob_end_clean();
    echo json_encode(['success'=>true,'id'=>$id]);
    exit;
}
