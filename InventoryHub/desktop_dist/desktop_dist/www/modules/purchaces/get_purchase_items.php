<?php
include("../../db/DB.php");
session_start();
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
  http_response_code(403);
  echo json_encode(['error' => 'Unauthorized']);
  exit;
}
$pid = isset($_GET['purchase_id']) ? (int) $_GET['purchase_id'] : 0;
if ($pid <= 0) { echo json_encode(['error'=>'Invalid purchase id']); exit; }
try {
  $stmt = $DB_con->prepare("SELECT pi.id AS item_id, pi.product_id, pi.product_name, pi.brand, pi.quantity, pi.unit_price, pi.total_price, p.stock FROM purchase_items pi LEFT JOIN products p ON pi.product_id = p.id WHERE pi.purchase_id = :pid");
  $stmt->execute([':pid'=>$pid]);
  $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
  ob_start();
  ?>
  <form id="returnForm">
    <input type="hidden" name="purchase_id" value="<?= $pid ?>">
    <div class="table-responsive">
      <table class="table table-bordered">
        <thead>
          <tr>
            <th>#</th>
            <th>Product</th>
            <th>Brand</th>
            <th>Unit Price</th>
            <th>Purchased Qty</th>
            <th>Available Stock</th>
            <th>Return Qty</th>
            <th>Reason</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $i => $it): ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td><?= htmlspecialchars($it['product_name']) ?></td>
              <td><?= htmlspecialchars($it['brand']) ?></td>
              <td><?= number_format((float)($it['unit_price'] ?? 0),2) ?></td>
              <td><?= number_format($it['quantity'],2) ?></td>
              <td><?= number_format($it['stock'] ?? 0,2) ?></td>
              <td>
                <input type="number" step="1" min="0" max="<?= (int)$it['quantity'] ?>" name="return_qty[<?= (int)$it['item_id'] ?>]" class="form-control" value="0">
                <input type="hidden" name="unit_price[<?= (int)$it['item_id'] ?>]" value="<?= htmlspecialchars($it['unit_price'] ?? 0) ?>">
              </td>
              <td><input type="text" name="reason[<?= (int)$it['item_id'] ?>]" class="form-control" placeholder="Optional reason"></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="row mt-3">
      <div class="col-md-6">
        <label>Amount Received (Refund from Supplier)</label>
        <input type="number" step="0.01" min="0" name="refund_amount" class="form-control" value="0">
      </div>
      <div class="col-md-6">
        <label>Payment Method</label>
        <select name="refund_method" class="form-control">
          <option value="Cash">Cash</option>
          <option value="Bank">Bank</option>
          <option value="Easypaisa">Easypaisa</option>
          <option value="JazzCash">JazzCash</option>
        </select>
      </div>
    </div>
    <div class="text-end mt-3">
      <button type="button" id="submitReturn" class="btn btn-danger">Submit Return</button>
    </div>
  </form>
  <?php
  $html = ob_get_clean();
  echo json_encode(['html'=>$html]);
  exit;
} catch (PDOException $e) {
  http_response_code(500);
  echo json_encode(['error'=>$e->getMessage()]);
  exit;
}
