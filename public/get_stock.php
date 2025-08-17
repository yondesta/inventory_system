<?php
require_once "../app/config.php";
if (!isset($_GET['item_id'])) {
    echo "-";
    exit;
}

$item_id = intval($_GET['item_id']);
$stmt = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN txn_type='receive' THEN qty ELSE -qty END), 0) as stock FROM stock_txn WHERE item_id=?");
$stmt->execute([$item_id]);
echo $stmt->fetchColumn();
