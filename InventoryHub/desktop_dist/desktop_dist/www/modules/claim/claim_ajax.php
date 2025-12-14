<?php
include("../../db/DB.php");
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $customer_name = $_POST['customer_name'];
        $brand = $_POST['brand'];
        $claim_date = $_POST['claim_date'];
        $invoice_no = $_POST['invoice_no'] ?? null;
        $code = $_POST['code'] ?? null;
        $status = $_POST['status'] ?? 'claimed';
        $products = $_POST['products'] ?? [];

        if (empty($products)) {
            throw new Exception("No products added.");
        }

        // Ensure DB has columns `code` and `status` for claims table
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

        $stmt = $DB_con->prepare("INSERT INTO claims (customer_name, brand, claim_date, invoice_no, code, status) VALUES (:name, :brand, :date, :inv, :code, :status)");
        $stmt->execute([
            ':name' => $customer_name,
            ':brand' => $brand,
            ':date' => $claim_date,
            ':inv' => $invoice_no,
            ':code' => $code,
            ':status' => $status
        ]);
        $claim_id = $DB_con->lastInsertId();

        $stmtItem = $DB_con->prepare("INSERT INTO claim_items (claim_id, product_name, quantity) VALUES (:cid, :pname, :qty)");
        foreach ($products as $prod) {
            $stmtItem->execute([
                ':cid' => $claim_id,
                ':pname' => $prod['name'],
                ':qty' => $prod['qty']
            ]);
        }

        $DB_con->commit();
        echo json_encode(['success' => true]);

    } catch (Exception $e) {
        $DB_con->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>