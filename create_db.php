<?php
// create_db.php
// Reads DB credentials from db.php if possible, then creates the database and runs schema.sql
ini_set('display_errors',1);
error_reporting(E_ALL);
@header('Content-Type: text/plain; charset=utf-8');

$base = __DIR__;
$db_php = $base . '/db.php';
$host = '127.0.0.1';
$user = 'root';
$pass = '';
$db = 'bank_db';

if (file_exists($db_php)) {
    $src = file_get_contents($db_php);
    if (preg_match("/\$db_host\s*=\s*'([^']+)'/", $src, $m)) $host = $m[1];
    if (preg_match("/\$db_user\s*=\s*'([^']+)'/", $src, $m)) $user = $m[1];
    if (preg_match("/\$db_pass\s*=\s*'([^']*)'/", $src, $m)) $pass = $m[1];
    if (preg_match("/\$db_name\s*=\s*'([^']+)'/", $src, $m)) $db = $m[1];
}

echo "Using MySQL host={$host}, user={$user}, db={$db}\n";

$mysqli = @new mysqli($host, $user, $pass);
if ($mysqli->connect_errno) {
    echo "Connection failed ({$mysqli->connect_errno}): {$mysqli->connect_error}\n";
    exit(1);
}

// read schema.sql
$schemaFile = $base . '/schema.sql';
if (!file_exists($schemaFile)) {
    echo "schema.sql not found at {$schemaFile}\n";
    $mysqli->close();
    exit(1);
}
$sql = file_get_contents($schemaFile);
if ($sql === false) { echo "Failed to read schema.sql\n"; $mysqli->close(); exit(1); }

// Replace CREATE DATABASE line DB name with the one parsed (safe)
$sql = preg_replace_callback('/CREATE\s+DATABASE\s+IF\s+NOT\s+EXISTS\s+([`\w]+)/i', function($m) use ($db){
    return "CREATE DATABASE IF NOT EXISTS `".addslashes($db)."`";
}, $sql);

// Execute statements using multi_query
echo "Running schema.sql...\n";
$ok = $mysqli->multi_query($sql);
if (!$ok) {
    echo "multi_query failed: " . $mysqli->error . "\n";
    @file_put_contents($base . '/server.log', date('c') . " create_db multi_query failed: " . $mysqli->error . "\n", FILE_APPEND);
    $mysqli->close();
    exit(1);
}

// consume results
do {
    if ($res = $mysqli->store_result()) { $res->free(); }
} while ($mysqli->more_results() && $mysqli->next_result());

echo "Schema applied. Now verifying connection to {$db}...\n";
$mysqli->close();

$m2 = @new mysqli($host, $user, $pass, $db);
if ($m2->connect_errno) {
    echo "Reconnect to {$db} failed ({$m2->connect_errno}): {$m2->connect_error}\n";
    @file_put_contents($base . '/server.log', date('c') . " create_db reconnect failed: " . $m2->connect_error . "\n", FILE_APPEND);
    exit(1);
}
echo "Database {$db} is present and reachable.\n";
$m2->close();
@file_put_contents($base . '/server.log', date('c') . " create_db success for db={$db}\n", FILE_APPEND);
echo "Done. You can now try signing up at /signup.html\n";
exit(0);
