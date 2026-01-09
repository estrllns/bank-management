<?php
// Database configuration — update these values for your environment
$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = '';
$db_name = 'bank_db';

$mysqli = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($mysqli->connect_errno) {
    $err = $mysqli->connect_error;
    // Log connection error for debugging (both server.log and PHP error log)
    $msg = date('c') . " DB connect failed: " . $err . "\n";
    @file_put_contents(__DIR__ . '/server.log', $msg, FILE_APPEND);
    error_log($msg);

    // If the error is unknown database (errno 1049) try to create it (requires privileges)
    if ($mysqli->connect_errno == 1049 || stripos($err, 'unknown database') !== false) {
        @file_put_contents(__DIR__ . '/server.log', date('c') . " Attempting to create database {$db_name}\n", FILE_APPEND);
        // Try connecting without a DB selected
        $tmp = new mysqli($db_host, $db_user, $db_pass);
        if (!$tmp->connect_errno) {
            $createSql = "CREATE DATABASE IF NOT EXISTS `" . $tmp->real_escape_string($db_name) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
            if ($tmp->query($createSql)) {
                @file_put_contents(__DIR__ . '/server.log', date('c') . " Created or ensured database {$db_name}\n", FILE_APPEND);
            } else {
                @file_put_contents(__DIR__ . '/server.log', date('c') . " Create DB failed: " . $tmp->error . "\n", FILE_APPEND);
            }
            $tmp->close();
            // try reconnecting
            $mysqli = new mysqli($db_host, $db_user, $db_pass, $db_name);
            if (!$mysqli->connect_errno) {
                $mysqli->set_charset('utf8mb4');
                return;
            }
        } else {
            @file_put_contents(__DIR__ . '/server.log', date('c') . " Could not connect to server to create DB: " . $tmp->connect_error . "\n", FILE_APPEND);
        }
    }

    http_response_code(500);
    // Return the specific DB error to help debugging locally
    echo json_encode(['success'=>false,'error'=>'DB connection failed: ' . $err]);
    exit;
}
$mysqli->set_charset('utf8mb4');

// Ensure expected tables exist (users and customers)
$table_sql = [];
$table_sql[] = "CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);";
$table_sql[] = "CREATE TABLE IF NOT EXISTS customers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(50) DEFAULT NULL,
    message TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);";
// ensure transactions table exists with expected columns
$table_sql[] = "CREATE TABLE IF NOT EXISTS transactions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    type ENUM('in','out','transfer_in','transfer_out') NOT NULL,
    status ENUM('pending','confirmed','rejected') DEFAULT 'pending',
    entered_code VARCHAR(255) DEFAULT NULL,
    admin_id INT UNSIGNED DEFAULT NULL,
    qr_code_url VARCHAR(1024) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    confirmed_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);";

// If table exists but type enum is missing transfer_in/transfer_out, attempt to modify it
$res = $mysqli->query("SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'transactions'");
if ($res) {
    $row = $res->fetch_assoc();
    if (intval($row['cnt']) > 0) {
        // attempt to modify column to include transfer types
        $alter = "ALTER TABLE transactions MODIFY COLUMN type ENUM('in','out','transfer_in','transfer_out') NOT NULL";
        if (!$mysqli->query($alter)) {
            @file_put_contents(__DIR__ . '/server.log', date('c') . " Alter type enum failed: " . $mysqli->error . "\n", FILE_APPEND);
        }
    }
    $res->free();
}

foreach ($table_sql as $sql) {
        if (!$mysqli->query($sql)) {
                $m = date('c') . " Create table failed: " . $mysqli->error . "\n";
                @file_put_contents(__DIR__ . '/server.log', $m, FILE_APPEND);
                error_log($m);
        }
}

// Ensure users table has pin_hash column (for PIN verification)
$res = $mysqli->query("SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'pin_hash'");
if ($res) {
    $row = $res->fetch_assoc();
    if (intval($row['cnt']) === 0) {
        if (!$mysqli->query("ALTER TABLE users ADD COLUMN pin_hash VARCHAR(255) DEFAULT NULL")) {
            $m = date('c') . " Add pin_hash failed: " . $mysqli->error . "\n";
            @file_put_contents(__DIR__ . '/server.log', $m, FILE_APPEND);
            error_log($m);
        }
    }
    $res->free();
}

// Ensure users table has is_admin column
$res = $mysqli->query("SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'is_admin'");
if ($res) {
    $row = $res->fetch_assoc();
    if (intval($row['cnt']) === 0) {
        if (!$mysqli->query("ALTER TABLE users ADD COLUMN is_admin TINYINT(1) DEFAULT 0")) {
            $m = date('c') . " Add is_admin failed: " . $mysqli->error . "\n";
            @file_put_contents(__DIR__ . '/server.log', $m, FILE_APPEND);
            error_log($m);
        }
    }
    $res->free();
}

// Ensure transactions table has status, entered_code, admin_id, confirmed_at columns
$checkCols = [
    'status' => "ALTER TABLE transactions ADD COLUMN status ENUM('pending','confirmed','rejected') DEFAULT 'pending'",
    'entered_code' => "ALTER TABLE transactions ADD COLUMN entered_code VARCHAR(255) DEFAULT NULL",
    'admin_id' => "ALTER TABLE transactions ADD COLUMN admin_id INT UNSIGNED DEFAULT NULL",
    'confirmed_at' => "ALTER TABLE transactions ADD COLUMN confirmed_at TIMESTAMP NULL DEFAULT NULL"
];
foreach ($checkCols as $col => $alterSql) {
    $res = $mysqli->query("SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'transactions' AND COLUMN_NAME = '" . $col . "'");
    if ($res) {
        $row = $res->fetch_assoc();
        if (intval($row['cnt']) === 0) {
            if (!$mysqli->query($alterSql)) {
                $m = date('c') . " Alter transactions add {$col} failed: " . $mysqli->error . "\n";
                @file_put_contents(__DIR__ . '/server.log', $m, FILE_APPEND);
                error_log($m);
            }
        }
        $res->free();
    }
}

// Ensure transactions table has qr_code_url column
$res = $mysqli->query("SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'transactions' AND COLUMN_NAME = 'qr_code_url'");
if ($res) {
    $row = $res->fetch_assoc();
    if (intval($row['cnt']) === 0) {
        if (!$mysqli->query("ALTER TABLE transactions ADD COLUMN qr_code_url VARCHAR(1024) DEFAULT NULL")) {
            $m = date('c') . " Add qr_code_url failed: " . $mysqli->error . "\n";
            @file_put_contents(__DIR__ . '/server.log', $m, FILE_APPEND);
            error_log($m);
        }
    }
    $res->free();
}

// Ensure users table has pin_enc column for reversible encrypted PINs
$res = $mysqli->query("SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'pin_enc'");
if ($res) {
    $row = $res->fetch_assoc();
    if (intval($row['cnt']) === 0) {
        if (!$mysqli->query("ALTER TABLE users ADD COLUMN pin_enc VARCHAR(255) DEFAULT NULL")) {
            $m = date('c') . " Add pin_enc failed: " . $mysqli->error . "\n";
            @file_put_contents(__DIR__ . '/server.log', $m, FILE_APPEND);
            error_log($m);
        }
    }
    $res->free();
}
// Ensure users table has qr_token column for public QR view tokens
$res = $mysqli->query("SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'qr_token'");
if ($res) {
    $row = $res->fetch_assoc();
    if (intval($row['cnt']) === 0) {
        if (!$mysqli->query("ALTER TABLE users ADD COLUMN qr_token VARCHAR(128) DEFAULT NULL")) {
            $m = date('c') . " Add qr_token failed: " . $mysqli->error . "\n";
            @file_put_contents(__DIR__ . '/server.log', $m, FILE_APPEND);
            error_log($m);
        }
    }
    $res->free();
}

?>
