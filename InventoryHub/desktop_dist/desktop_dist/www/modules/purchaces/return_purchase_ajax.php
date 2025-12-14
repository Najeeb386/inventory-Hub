<?php
include("../../db/DB.php");
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
  http_response_code(403);
  echo json_encode(['error' => 'Unauthorized']);
  exit;
}

$supplier = $_GET['supplier_id'] ?? null;
$purchase_id = $_GET['purchase_id'] ?? null;
$start = $_GET['start_date'] ?? null;
$end = $_GET['end_date'] ?? null;

// Basic validation
if ($start && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) $start = null;
if ($end && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) $end = null;

try {
  $query = "SELECT p.id, p.purchase_date, COALESCE(s.name, '') AS supplier, p.total_amount, p.paid_amount, p.balance, p.delivery_status
            FROM purchases p
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE 1=1";
  $params = [];
  if (!empty($supplier)) { $query .= " AND p.supplier_id = :sup"; $params[':sup'] = $supplier; }
  if (!empty($purchase_id)) { $query .= " AND p.id = :pid"; $params[':pid'] = $purchase_id; }
  if ($start) { $query .= " AND DATE(p.purchase_date) >= :start"; $params[':start'] = $start; }
  if ($end) { $query .= " AND DATE(p.purchase_date) <= :end"; $params[':end'] = $end; }
  $query .= " ORDER BY p.purchase_date DESC";

  $stmt = $DB_con->prepare($query);
  $stmt->execute($params);
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

  // prepare statement to check if purchase has returns
  $stmtHasReturns = $DB_con->prepare("SELECT COUNT(*) FROM purchase_returns WHERE purchase_id = :pid");

  ob_start();
  ?>
  <div class="table-responsive">
    <table class="table table-striped table-hover" id="purchasesTable">
      <thead>
        <tr>
          <th>Purchase ID</th>
          <th>Supplier</th>
          <th>Date</th>
          <th>Total</th>
          <th>Paid</th>
          <th>Balance</th>
          <th>Delivery</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= 'PUR-' . htmlspecialchars($r['id']) ?></td>
            <td><?= htmlspecialchars($r['supplier']) ?></td>
            <td><?= htmlspecialchars($r['purchase_date']) ?></td>
            <td class="text-right"><?= number_format($r['total_amount'] ?: 0, 2) ?></td>
            <td class="text-right"><?= number_format($r['paid_amount'] ?: 0, 2) ?></td>
            <td class="text-right"><?= number_format($r['balance'] ?: 0, 2) ?></td>
            <td><?= htmlspecialchars($r['delivery_status'] ?? '') ?></td>
            <td class="text-center">
              <button class="btn btn-warning btn-sm btn-return" data-pid="<?= (int)$r['id'] ?>">Return</button>
              <?php
                // show Slip button only if there are returns for this purchase
                $stmtHasReturns->execute([':pid' => (int)$r['id']]);
                $has = (int)$stmtHasReturns->fetchColumn();
                if ($has > 0):
              ?>
                <a href="return_slip.php?purchase_id=<?= (int)$r['id'] ?>" target="_blank" class="btn btn-info btn-sm ml-1">Slip</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php
  $html = ob_get_clean();
  echo json_encode(['html' => $html]);
  exit;
} catch (PDOException $e) {
  http_response_code(500);
  echo json_encode(['error' => $e->getMessage()]);
  exit;
}
