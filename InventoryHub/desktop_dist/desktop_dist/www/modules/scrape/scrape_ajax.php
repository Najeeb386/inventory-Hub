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
        $supplier_name = $_POST['supplier_name'] ?? 'Unknown';
        $purchase_date = $_POST['purchase_date'] ?? date('Y-m-d');
        $grand_total = 0;

        // Start transaction
        $DB_con->beginTransaction();

        // 1. Insert into scraped_purchases
        $stmt = $DB_con->prepare("INSERT INTO scraped_purchases (supplier_name, purchase_date, total_amount, created_at) VALUES (?, ?, 0, NOW())");
        $stmt->execute([$supplier_name, $purchase_date]);
        $purchase_id = $DB_con->lastInsertId();

        // 2. Process items
        $product_names = $_POST['product_name'] ?? [];
        $brands = $_POST['brand'] ?? [];
        $weights = $_POST['weight'] ?? [];
        $quantities = $_POST['quantity'] ?? [];
        $prices = $_POST['price'] ?? [];

        for ($i = 0; $i < count($product_names); $i++) {
            $name = $product_names[$i];
            $brand = $brands[$i] ?? '';
            $weight = (float) ($weights[$i] ?? 0);
            $qty = (int) ($quantities[$i] ?? 0);
            $price = (float) ($prices[$i] ?? 0);
            $total = $qty * $price; // Or weight * price if priced by weight? Assuming qty * price for now based on request "multiple scrape products"

            if (empty($name))
                continue;

            $grand_total += $total;

            // Insert into scraped_purchase_items
            $stmtItem = $DB_con->prepare("INSERT INTO scraped_purchase_items (purchase_id, product_name, quantity, weight, price, total) VALUES (?, ?, ?, ?, ?, ?)");
            $stmtItem->execute([$purchase_id, $name, $qty, $weight, $price, $total]);

            // Update or Insert into scraped_products (Stock management)
            // Check if product exists
            $stmtCheck = $DB_con->prepare("SELECT id, stock, weight FROM scraped_products WHERE name = ? AND brand = ? LIMIT 1");
            $stmtCheck->execute([$name, $brand]);
            $existing = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                // Update stock and weight
                $newStock = $existing['stock'] + $qty;
                $newWeight = $existing['weight'] + $weight;
                $stmtUpdate = $DB_con->prepare("UPDATE scraped_products SET stock = ?, weight = ? WHERE id = ?");
                $stmtUpdate->execute([$newStock, $newWeight, $existing['id']]);
            } else {
                // Insert new product
                $stmtInsert = $DB_con->prepare("INSERT INTO scraped_products (name, brand, stock, weight, cost_price) VALUES (?, ?, ?, ?, ?)");
                $stmtInsert->execute([$name, $brand, $qty, $weight, $price]);
            }
        }

        // 3. Update grand total
        $stmtTotal = $DB_con->prepare("UPDATE scraped_purchases SET total_amount = ? WHERE id = ?");
        $stmtTotal->execute([$grand_total, $purchase_id]);

        $DB_con->commit();

        echo json_encode(['success' => true, 'message' => 'Scrape purchase added successfully!', 'purchase_id' => $purchase_id]);

    } catch (Exception $e) {
        $DB_con->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}
?>