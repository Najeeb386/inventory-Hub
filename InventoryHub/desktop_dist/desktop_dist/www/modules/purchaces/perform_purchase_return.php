<?php
include("../../db/DB.php");
session_start();
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
  http_response_code(403);
  echo json_encode(['error' => 'Unauthorized']);
  exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['error' => 'POST required']);
  exit;
}
$purchase_id = isset($_POST['purchase_id']) ? (int) $_POST['purchase_id'] : 0;
$return_qtys = $_POST['return_qty'] ?? [];
$reasons = $_POST['reason'] ?? [];
$refund_amount = isset($_POST['refund_amount']) ? (float) $_POST['refund_amount'] : 0;
$refund_method = isset($_POST['refund_method']) ? trim($_POST['refund_method']) : '';
if ($purchase_id <= 0) { echo json_encode(['error'=>'Invalid purchase id']); exit; }

try {
  // get purchase supplier info; supplier_type may be stored on suppliers table in some schemas
  $stmtP = $DB_con->prepare("SELECT p.supplier_id, COALESCE(s.type, 'Supplier') AS supplier_type FROM purchases p LEFT JOIN suppliers s ON p.supplier_id = s.id WHERE p.id = :id LIMIT 1");
  $stmtP->execute([':id' => $purchase_id]);
  $purchaseRow = $stmtP->fetch(PDO::FETCH_ASSOC);
  $supplier_id = $purchaseRow ? $purchaseRow['supplier_id'] : null;
  $supplier_type = $purchaseRow ? $purchaseRow['supplier_type'] : 'Supplier';
  // ensure purchase_returns table exists (simple migration)
  $DB_con->exec("CREATE TABLE IF NOT EXISTS purchase_returns (
    id INT AUTO_INCREMENT PRIMARY KEY,
    purchase_id INT NOT NULL,
    purchase_item_id INT NOT NULL,
    product_id INT NULL,
    quantity DECIMAL(14,2) DEFAULT 0,
    unit_price DECIMAL(14,2) DEFAULT 0,
    line_total DECIMAL(14,2) DEFAULT 0,
    reason TEXT,
    return_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    processed_by VARCHAR(255) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  // If the table existed from an earlier version it may lack new columns; add them if missing
  $dbName = $DB_con->query('SELECT DATABASE()')->fetchColumn();
  $checkUnit = $DB_con->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = :db AND TABLE_NAME = 'purchase_returns' AND COLUMN_NAME = 'unit_price'");
  $checkUnit->execute([':db' => $dbName]);
  if ((int)$checkUnit->fetchColumn() === 0) {
    $DB_con->exec("ALTER TABLE purchase_returns ADD COLUMN unit_price DECIMAL(14,2) DEFAULT 0");
  }
  $checkLine = $DB_con->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = :db AND TABLE_NAME = 'purchase_returns' AND COLUMN_NAME = 'line_total'");
  $checkLine->execute([':db' => $dbName]);
  if ((int)$checkLine->fetchColumn() === 0) {
    $DB_con->exec("ALTER TABLE purchase_returns ADD COLUMN line_total DECIMAL(14,2) DEFAULT 0");
  }
  $checkReturnDate = $DB_con->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = :db AND TABLE_NAME = 'purchase_returns' AND COLUMN_NAME = 'return_date'");
  $checkReturnDate->execute([':db' => $dbName]);
  if ((int)$checkReturnDate->fetchColumn() === 0) {
    $DB_con->exec("ALTER TABLE purchase_returns ADD COLUMN return_date DATETIME DEFAULT CURRENT_TIMESTAMP");
  }
  $checkProcessedBy = $DB_con->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = :db AND TABLE_NAME = 'purchase_returns' AND COLUMN_NAME = 'processed_by'");
  $checkProcessedBy->execute([':db' => $dbName]);
  if ((int)$checkProcessedBy->fetchColumn() === 0) {
    $DB_con->exec("ALTER TABLE purchase_returns ADD COLUMN processed_by VARCHAR(255) DEFAULT NULL");
  }

  $DB_con->beginTransaction();
  $stmtGetItem = $DB_con->prepare("SELECT id, product_id, quantity, unit_price FROM purchase_items WHERE id = :iid AND purchase_id = :pid LIMIT 1");
  $stmtUpdateItem = $DB_con->prepare("UPDATE purchase_items SET quantity = quantity - :q WHERE id = :iid");
  $stmtInsertReturn = $DB_con->prepare("INSERT INTO purchase_returns (purchase_id, purchase_item_id, product_id, quantity, unit_price, line_total, reason, return_date, processed_by) VALUES (:purchase_id, :purchase_item_id, :product_id, :quantity, :unit_price, :line_total, :reason, :return_date, :processed_by)");
  $stmtUpdateProduct = $DB_con->prepare("UPDATE products SET stock = stock - :q WHERE id = :pid");

  $stmtDeleteItem = $DB_con->prepare("DELETE FROM purchase_items WHERE id = :iid AND quantity <= 0");

  $returned_total = 0;
  foreach ($return_qtys as $item_id => $qty) {
    $qty = (float) $qty;
    if ($qty <= 0) continue;
    $stmtGetItem->execute([':iid' => (int)$item_id, ':pid' => $purchase_id]);
    $item = $stmtGetItem->fetch(PDO::FETCH_ASSOC);
    if (!$item) continue;
    $available = (float)$item['quantity'];
    if ($qty > $available) {
      // clamp to available
      $qty = $available;
    }
    // compute line total using unit_price
    $unit_price = isset($item['unit_price']) ? (float)$item['unit_price'] : 0;
    $line_total = $unit_price * $qty;
    $returned_total += $line_total;
    // insert return record (record unit price and line total)
    $stmtInsertReturn->execute([
      ':purchase_id' => $purchase_id,
      ':purchase_item_id' => $item['id'],
      ':product_id' => $item['product_id'],
      ':quantity' => $qty,
      ':unit_price' => $unit_price,
      ':line_total' => $line_total,
      ':reason' => trim($reasons[$item_id] ?? ''),
      ':return_date' => date('Y-m-d H:i:s'),
      ':processed_by' => isset($_SESSION['email']) ? $_SESSION['email'] : null
    ]);

    // reduce purchase_items quantity
    $stmtUpdateItem->execute([':q' => $qty, ':iid' => $item['id']]);

    // reduce product stock because items are returned to supplier
    if (!empty($item['product_id'])) {
      $stmtUpdateProduct->execute([':q' => $qty, ':pid' => $item['product_id']]);
    }
    // delete purchase_items row if quantity becomes zero or less
    $remaining = $available - $qty;
    if ($remaining <= 0) {
      $stmtDeleteItem->execute([':iid' => $item['id']]);
    }
  }

  // Optionally update purchase totals/ledger - here we will recompute total_amount
  $stmtRecalc = $DB_con->prepare("SELECT IFNULL(SUM(total_price),0) FROM purchase_items WHERE purchase_id = :pid");
  $stmtRecalc->execute([':pid' => $purchase_id]);
  $newTotal = (float)$stmtRecalc->fetchColumn();
  $DB_con->prepare("UPDATE purchases SET total_amount = :total WHERE id = :id")->execute([':total' => $newTotal, ':id' => $purchase_id]);

  // validate refund amount does not exceed returned_total
  if ($refund_amount > 0 && $refund_amount > $returned_total + 0.0001) {
    if ($DB_con->inTransaction()) { $DB_con->rollBack(); }
    echo json_encode(['error' => "Refund amount ({$refund_amount}) exceeds refundable value ({$returned_total})."]);
    exit;
  }

  // If a refund amount was provided, record it and write ledger entry
  if ($refund_amount > 0) {
    // create payments table for returns if not exists
    $DB_con->exec("CREATE TABLE IF NOT EXISTS purchase_return_payments (
      id INT AUTO_INCREMENT PRIMARY KEY,
      purchase_id INT NOT NULL,
      amount DECIMAL(14,2) DEFAULT 0,
      method VARCHAR(100),
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $stmtInsertReturnPay = $DB_con->prepare("INSERT INTO purchase_return_payments (purchase_id, amount, method) VALUES (:purchase_id, :amount, :method)");
    $stmtInsertReturnPay->execute([':purchase_id'=>$purchase_id, ':amount'=>$refund_amount, ':method'=>$refund_method]);

    // Ensure ledger.transaction_type can hold our labels
    try {
      $dbName = $DB_con->query('SELECT DATABASE()')->fetchColumn();
      $col = $DB_con->prepare("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = :db AND TABLE_NAME = 'ledger' AND COLUMN_NAME = 'transaction_type'");
      $col->execute([':db' => $dbName]);
      $ctype = $col->fetchColumn();
      if ($ctype && stripos($ctype, 'enum(') === 0) {
        // Convert enum to varchar to avoid truncation
        $DB_con->exec("ALTER TABLE ledger MODIFY COLUMN transaction_type VARCHAR(50) DEFAULT ''");
      } elseif ($ctype && preg_match('/varchar\((\d+)\)/i', $ctype, $m) && (int)$m[1] < 20) {
        $DB_con->exec("ALTER TABLE ledger MODIFY COLUMN transaction_type VARCHAR(50) DEFAULT ''");
      }
    } catch (Exception $ex) {
      // ignore migration errors
    }

    // Insert a ledger entry recording the return value (goods returned)
    if (!empty($supplier_id) && $returned_total > 0) {
      $stmtLedgerReturn = $DB_con->prepare("INSERT INTO ledger (account_id, account_type, transaction_type, debit, credit, description, related_id, status, created_at) VALUES (:account_id, :account_type, :ttype, :debit, 0, :description, :related_id, 'active', NOW())");
      $descReturn = "ret for purchase #{$purchase_id} to supplier #{$supplier_id}";
      $stmtLedgerReturn->execute([
        ':account_id' => $supplier_id,
        ':account_type' => $supplier_type,
        ':ttype' => 'return',
        ':debit' => $returned_total,
        ':description' => $descReturn,
        ':related_id' => $purchase_id
      ]);
    }

    // Insert ledger/payment entry for refund so it appears in ledger and updates purchase balance
    if (!empty($supplier_id) && $refund_amount > 0) {
      $stmtLedgerPayment = $DB_con->prepare("INSERT INTO ledger (account_id, account_type, transaction_type, debit, credit, description, related_id, status, created_at) VALUES (:account_id, :account_type, :ttype, 0, :credit, :description, :related_id, 'active', NOW())");
      $stmtLedgerPayment->execute([
        ':account_id' => $supplier_id,
        ':account_type' => $supplier_type,
        ':ttype' => 'return_payment',
        ':credit' => $refund_amount,
        ':description' => "payment for purchase return : {$purchase_id}",
        ':related_id' => $purchase_id
      ]);

      // Recompute purchases paid_amount by subtracting return payments
      $stmtPaid = $DB_con->prepare("SELECT IFNULL((SELECT SUM(amount) FROM purchase_payments WHERE purchase_id = :pid),0) - IFNULL((SELECT SUM(amount) FROM purchase_return_payments WHERE purchase_id = :pid),0) AS paid_amount");
      $stmtPaid->execute([':pid' => $purchase_id]);
      $paid_amount_new = (float)$stmtPaid->fetchColumn();
      $stmtUpdatePurchasePaid = $DB_con->prepare("UPDATE purchases SET paid_amount = :paid, balance = total_amount - :paid WHERE id = :pid");
      $stmtUpdatePurchasePaid->execute([':paid' => $paid_amount_new, ':pid' => $purchase_id]);
    }
  }

  $DB_con->commit();
  echo json_encode(['success' => true, 'message' => 'Return processed successfully', 'purchase_id' => $purchase_id]);
  exit;
} catch (Exception $e) {
  if ($DB_con->inTransaction()) { $DB_con->rollBack(); }
  http_response_code(500);
  echo json_encode(['error' => $e->getMessage()]);
  exit;
}
