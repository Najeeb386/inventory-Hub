<?php
// get_balance.php
require_once "../../db/DB.php";

// Return JSON { balance: <number>, formatted: "xx.xx" }
header('Content-Type: application/json; charset=utf-8');

$cid = (int)($_GET['customer_id'] ?? 0);
if ($cid > 0) {
    $stmt = $DB_con->prepare("
        SELECT (IFNULL(SUM(debit),0) - IFNULL(SUM(credit),0)) as balance
        FROM ledger
        WHERE account_id = :cid AND account_type = 'Customer'
    ");
    $stmt->execute([':cid' => $cid]);
    $bal = (float)$stmt->fetchColumn();
    echo json_encode(['balance' => $bal, 'formatted' => number_format($bal,2)]);
} else {
    echo json_encode(['balance' => 0.0, 'formatted' => '0.00']);
}
?>