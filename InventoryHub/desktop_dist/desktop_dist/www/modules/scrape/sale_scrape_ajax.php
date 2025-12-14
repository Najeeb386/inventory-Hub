<?php
include("../../db/DB.php");
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $customer_name = $_POST['customer_name'] ?? 'Walk-in';
        $sale_date = $_POST['sale_date'] ?? date('Y-m-d');
        $grand_total = 0;

        // Start transaction
        $DB_con->beginTransaction();

        // 1. Insert into scraped_sales
        $stmt = $DB_con->prepare("INSERT INTO scraped_sales (customer_name, sale_date, total_amount, created_at) VALUES (?, ?, 0, NOW())");
        $stmt->execute([$customer_name, $sale_date]);
        $sale_id = $DB_con->lastInsertId();

        // 2. Process items
        $products = $_POST['products'] ?? [];

        foreach ($products as $item) {
            $id = $item['id'];
            $name = $item['product_name'];
            $brand = $item['brand'] ?? '';
            $qty = (int) ($item['quantity'] ?? 0);
            $weight = (float) ($item['weight'] ?? 0);
            $price = (float) ($item['price'] ?? 0);
            $total = $qty * $price;

            if ($qty <= 0)
                continue;

            $grand_total += $total;

            // Insert into scraped_sale_items
            $stmtItem = $DB_con->prepare("INSERT INTO scraped_sale_items (sale_id, product_name, quantity, weight, price, total) VALUES (?, ?, ?, ?, ?, ?)");
            $stmtItem->execute([$sale_id, $name, $qty, $weight, $price, $total]);

            // Update scraped_products (Stock management)
            // Decrease stock and weight
            $stmtUpdate = $DB_con->prepare("UPDATE scraped_products SET stock = stock - ?, weight = weight - ? WHERE id = ?");
            $stmtUpdate->execute([$qty, $weight, $id]);
        }

        // 3. Update grand total with discount
        $discount = (float) ($_POST['discount'] ?? 0);
        $final_total = $grand_total - $discount;

        $stmtTotal = $DB_con->prepare("UPDATE scraped_sales SET total_amount = ?, discount = ? WHERE id = ?");
        $stmtTotal->execute([$final_total, $discount, $sale_id]);

        $DB_con->commit();

        echo json_encode(['success' => true, 'message' => 'Scrape sale completed successfully!', 'sale_id' => $sale_id]);

    } catch (Exception $e) {
        $DB_con->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}
?>