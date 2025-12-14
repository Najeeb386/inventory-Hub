<?php
include("../../db/DB.php");
session_start();
if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
  header("Location: ../../auth/login.php");
  exit;
}
$purchase_id = isset($_GET['purchase_id']) ? (int)$_GET['purchase_id'] : 0;
if ($purchase_id <= 0) {
  echo "Invalid purchase id"; exit;
}
// fetch purchase
$stmtP = $DB_con->prepare("SELECT p.*, s.name as supplier_name FROM purchases p LEFT JOIN suppliers s ON p.supplier_id = s.id WHERE p.id = :id LIMIT 1");
$stmtP->execute([':id'=>$purchase_id]);
$purchase = $stmtP->fetch(PDO::FETCH_ASSOC);
// fetch returns
$stmtR = $DB_con->prepare("SELECT pr.*, pi.product_name FROM purchase_returns pr LEFT JOIN purchase_items pi ON pr.purchase_item_id = pi.id WHERE pr.purchase_id = :pid ORDER BY pr.return_date ASC");
$stmtR->execute([':pid'=>$purchase_id]);
$returns = $stmtR->fetchAll(PDO::FETCH_ASSOC);
// sum of return payments
$stmtPRP = $DB_con->prepare("SELECT IFNULL(SUM(amount),0) FROM purchase_return_payments WHERE purchase_id = :pid");
$stmtPRP->execute([':pid'=>$purchase_id]);
$paid_return_amount = (float)$stmtPRP->fetchColumn();
// total refundable (sum of line_total) computed below in PHP as $sum
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Return Slip - Purchase #<?= htmlspecialchars($purchase_id) ?></title>
  <link rel="stylesheet" href="../../assets/css/app.min.css">
  <style>body{font-family:Arial,Helvetica,sans-serif} .slip{max-width:900px;margin:20px auto;padding:20px;border:1px solid #e5e5e5}</style>
</head>
<body>
  <div class="slip">
    <div class="d-flex justify-content-between align-items-center">
      <h3>Purchase Return Slip</h3>
      <div>
        <button onclick="window.print()" class="btn btn-primary">Print</button>
        <a href="return_purchase.php" class="btn btn-light">Back</a>
      </div>
    </div>
    <hr>
    <p>
      <strong>Purchase ID:</strong> PUR-<?= htmlspecialchars($purchase_id) ?>
      &nbsp;&nbsp; <strong>Supplier:</strong> <?= htmlspecialchars($purchase['supplier_name'] ?? '') ?>
      &nbsp;&nbsp; <strong>Purchase Date:</strong> <?= htmlspecialchars($purchase['purchase_date'] ?? '') ?>
      &nbsp;&nbsp; <strong>Total Refundable:</strong> <span id="totalRefundable">&mdash;</span>
      &nbsp;&nbsp; <strong>Paid (Refunds Received):</strong> <?= number_format($paid_return_amount,2) ?>
      &nbsp;&nbsp; <strong>Payable:</strong> <span id="payableAmount">&mdash;</span>
    </p>

    <table class="table table-bordered">
      <thead>
        <tr>
          <th>#</th>
          <th>Product</th>
          <th>Unit Price</th>
          <th>Qty</th>
          <th>Line Total</th>
          <th>Reason</th>
          <th>Returned At</th>
          <th>Processed By</th>
        </tr>
      </thead>
      <tbody>
        <?php $i=0; $sum=0; foreach($returns as $r): $i++; $sum += (float)$r['line_total']; ?>
          <tr>
            <td><?= $i ?></td>
            <td><?= htmlspecialchars($r['product_name'] ?? '') ?></td>
            <td><?= number_format($r['unit_price']?:0,2) ?></td>
            <td><?= number_format($r['quantity']?:0,2) ?></td>
            <td><?= number_format($r['line_total']?:0,2) ?></td>
            <td><?= htmlspecialchars($r['reason']) ?></td>
            <td><?= htmlspecialchars($r['return_date']) ?></td>
            <td><?= htmlspecialchars($r['processed_by']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="4" class="text-end"><strong>Total Refundable</strong></td>
          <td colspan="4"><?= number_format($sum,2) ?></td>
        </tr>
      </tfoot>
    </table>
  </div>
  <script>
    // populate totals
    (function(){
      var sum = <?= json_encode($sum) ?>;
      var paid = <?= json_encode($paid_return_amount) ?>;
      var payable = (sum - paid);
      document.getElementById('totalRefundable').innerText = sum.toFixed(2);
      document.getElementById('payableAmount').innerText = payable.toFixed(2);
    })();
  </script>
</body>
</html>