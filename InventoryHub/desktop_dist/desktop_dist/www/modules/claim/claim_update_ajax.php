<?php
include("../../db/DB.php");
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    $claim_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    if ($claim_id <= 0) throw new Exception('Invalid claim id');

    $customer_name = $_POST['customer_name'] ?? '';
    $brand = $_POST['brand'] ?? '';
    $claim_date = $_POST['claim_date'] ?? date('Y-m-d');
    $invoice_no = $_POST['invoice_no'] ?? null;
    $code = $_POST['code'] ?? null;
    $status = $_POST['status'] ?? 'claimed';
    $products = $_POST['products'] ?? [];

    if (empty($customer_name)) throw new Exception('Customer name required');
    if (empty($products)) throw new Exception('At least one product required');

    // Ensure columns exist
    $colCheck = $DB_con->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'claims' AND COLUMN_NAME IN ('code','status')");
    $colCheck->execute();
    $existingCols = $colCheck->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('code', $existingCols)) {
        $DB_con->exec("ALTER TABLE claims ADD COLUMN code VARCHAR(100) DEFAULT NULL");
    }
    if (!in_array('status', $existingCols)) {
        $DB_con->exec("ALTER TABLE claims ADD COLUMN status VARCHAR(20) DEFAULT 'claimed'");
    }

    $DB_con->beginTransaction();

    $stmt = $DB_con->prepare("UPDATE claims SET customer_name = :name, brand = :brand, claim_date = :cdate, invoice_no = :inv, code = :code, status = :status WHERE id = :id");
    $stmt->execute([
        ':name' => $customer_name,
        ':brand' => $brand,
        ':cdate' => $claim_date,
        ':inv' => $invoice_no,
        ':code' => $code,
        ':status' => $status,
        ':id' => $claim_id
    ]);

    // Delete existing items
    $stmtDel = $DB_con->prepare("DELETE FROM claim_items WHERE claim_id = ?");
    $stmtDel->execute([$claim_id]);

    // Insert new items
    $stmtItem = $DB_con->prepare("INSERT INTO claim_items (claim_id, product_name, quantity) VALUES (:cid, :pname, :qty)");
    foreach ($products as $prod) {
        $pname = $prod['name'] ?? '';
        $qty = intval($prod['qty'] ?? 0);
        if (empty($pname) || $qty <= 0) continue;
        $stmtItem->execute([
            ':cid' => $claim_id,
            ':pname' => $pname,
            ':qty' => $qty
        ]);
    }

    $DB_con->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    if ($DB_con->inTransaction()) $DB_con->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
