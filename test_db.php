<?php
// Quick DB connection tester — open in browser to diagnose MySQL issues
$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = '';
$db_name = 'bank_db';

$mysqli = @new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($mysqli->connect_errno) {
    echo "Connection failed: (" . $mysqli->connect_errno . ") " . htmlspecialchars($mysqli->connect_error);
    exit;
}
echo "Connected to MySQL successfully. Database: " . htmlspecialchars($db_name);
$mysqli->close();

?>
