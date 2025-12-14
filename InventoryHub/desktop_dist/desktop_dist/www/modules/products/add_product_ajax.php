<?php
// Minimal AJAX handler for desktop package to add product and return JSON only
header('Content-Type: application/json');
require_once __DIR__ . '/../../db/DB.php';
if (session_status() == PHP_SESSION_NONE) session_start();
error_log('desktop add_product_ajax.php session: ' . json_encode($_SESSION));
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') != 'admin') {
    error_log('Unauthorized access to desktop add_product_ajax.php - session missing or role not admin');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}
// Read inputs
$productname = trim($_POST['product_name'] ?? '');
$category = trim($_POST['category'] ?? '');
$brand = trim($_POST['brand'] ?? '');
$stock = isset($_POST['stock']) ? (int)$_POST['stock'] : 0;
$unit = trim($_POST['unit'] ?? '');
$status = trim($_POST['status'] ?? 'Active');
$purchaseprice = isset($_POST['purchase_price']) ? (float)$_POST['purchase_price'] : 0;
$sellprice = isset($_POST['sell_price']) ? (float)$_POST['sell_price'] : 0;
$profit = isset($_POST['profit']) ? (float)$_POST['profit'] : ($sellprice - $purchaseprice);
$expirydate = !empty($_POST['expiry_date']) ? trim($_POST['expiry_date']) : null;
$warrenty = trim($_POST['warrenty'] ?? '');
$supplier = trim($_POST['supplier'] ?? '');

// Validate
$errors = [];
if ($productname === '') $errors[] = 'Product name required';
if ($category === '') $errors[] = 'Category required';
if ($unit === '') $errors[] = 'Unit required';
if ($purchaseprice <= 0) $errors[] = 'Purchase price must be > 0';
if ($sellprice <= 0) $errors[] = 'Sell price must be > 0';
if ($supplier === '') $errors[] = 'Supplier required';
if (!empty($errors)) { echo json_encode(['success'=>false,'message'=>implode(', ',$errors)]); exit; }

try {
    $result = $auth->add_product($productname, $category, $brand, $stock, $unit, $status, $purchaseprice, $sellprice, $profit, $expirydate, $supplier, $warrenty);
    echo json_encode(is_array($result) ? $result : ['success'=>false,'message'=>'Unknown error']);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'message'=>'Exception: ' . $e->getMessage()]);
}
exit;
