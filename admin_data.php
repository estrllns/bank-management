<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors',0); error_reporting(0);
require_once 'db.php';

if (!isset($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    echo json_encode(['success'=>false,'error'=>'Not authorized']); exit;
}

$out = ['success'=>true,'rows'=>[]];

$sql = "SELECT t.id, t.user_id, u.email, t.amount, t.type, t.entered_code, t.created_at
        FROM transactions t
        JOIN users u ON u.id = t.user_id
        WHERE t.status = 'pending'
        ORDER BY t.created_at ASC";
$res = $mysqli->query($sql);
if ($res) {
    while ($r = $res->fetch_assoc()) {
        $bq = $mysqli->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id = ? AND status = "confirmed"');
        if ($bq) {
            $bq->bind_param('i', $r['user_id']);
            $bq->execute();
            $bq->bind_result($bal);
            $bq->fetch();
            $bq->close();
            $r['balance'] = sprintf('%.2f', $bal);
        } else {
            $r['balance'] = '0.00';
        }
        $out['rows'][] = $r;
    }
    $res->close();
}

echo json_encode($out);
exit;

?>
