<?php
// AJAX endpoint to return sale/purchase report table + totals
include("../../db/DB.php");
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
  http_response_code(403);
  echo json_encode(['error' => 'Unauthorized']);
  exit;
}

$type = $_GET['type'] ?? 'sales';
$start = $_GET['start_date'] ?? null;
$end = $_GET['end_date'] ?? null;
$supplier = $_GET['supplier_id'] ?? null;
$export = $_GET['export'] ?? null;

// Basic date validation
if ($start && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) $start = null;
if ($end && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) $end = null;

try {
  if ($type === 'purchases') {
  $query = "SELECT p.id, p.purchase_date AS date, s.name AS party, p.total_amount, p.paid_amount, (COALESCE(p.total_amount,0) - COALESCE(p.paid_amount,0)) AS balance, p.delivery_status
        FROM purchases p
              LEFT JOIN suppliers s ON p.supplier_id = s.id
              WHERE 1=1";
    $params = [];
    if ($start) { $query .= " AND DATE(p.purchase_date) >= :start"; $params[':start'] = $start; }
    if ($end) { $query .= " AND DATE(p.purchase_date) <= :end"; $params[':end'] = $end; }
    if ($supplier) { $query .= " AND p.supplier_id = :sup"; $params[':sup'] = $supplier; }
    $query .= " ORDER BY p.purchase_date DESC";

    $stmt = $DB_con->prepare($query);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // CSV export
    if ($export === 'csv') {
      header('Content-Type: text/csv; charset=utf-8');
      header('Content-Disposition: attachment; filename="purchase_report.csv"');
      $out = fopen('php://output', 'w');
      fputcsv($out, ['Purchase ID', 'Date', 'Supplier', 'Total Amount', 'Paid', 'Balance', 'Delivery Status']);
      foreach ($rows as $r) {
        fputcsv($out, [$r['id'], $r['date'], $r['party'] ?? '', $r['total_amount'], $r['paid_amount'], $r['balance'], $r['delivery_status']]);
      }
      fclose($out);
      exit;
    }

    // Totals
    $totalCount = count($rows);
    $totalAmount = 0.0;
    foreach ($rows as $r) { $totalAmount += (float) ($r['total_amount'] ?? 0); }

    // Build HTML table
    ob_start();
    ?>
    <div class="table-responsive">
      <table class="table table-striped table-bordered" id="spTable">
        <thead>
          <tr>
            <th>#</th>
            <th>Purchase ID</th>
            <th>Date</th>
            <th>Supplier</th>
            <th>Total Amount</th>
            <th>Paid</th>
            <th>Balance</th>
            <th>Delivery Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $i => $r): ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td>PUR-<?= htmlspecialchars($r['id']) ?></td>
              <td><?= htmlspecialchars($r['date']) ?></td>
              <td><?= htmlspecialchars($r['party'] ?? 'NA') ?></td>
              <td><?= number_format($r['total_amount'] ?: 0, 2) ?></td>
              <td><?= number_format($r['paid_amount'] ?: 0, 2) ?></td>
              <td><?= number_format($r['balance'] ?: 0, 2) ?></td>
              <td><?= htmlspecialchars($r['delivery_status'] ?? '') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="4">Total (<?= $totalCount ?> records)</th>
            <th><?= number_format($totalAmount, 2) ?></th>
            <th colspan="3"></th>
          </tr>
        </tfoot>
      </table>
    </div>
    <?php
    $html = ob_get_clean();
    echo json_encode(['html' => $html]);
    exit;

  } else {
    // sales
    $query = "SELECT s.id, s.sale_date AS date, COALESCE(c.name, s.customer_name) AS party, s.payment_method, s.grand_total, s.paid_amount,
              (COALESCE(s.grand_total,0) - COALESCE(s.paid_amount,0)) AS balance,
              CASE
                WHEN (COALESCE(s.grand_total,0) - COALESCE(s.paid_amount,0)) = 0 THEN 'Paid'
                WHEN COALESCE(s.paid_amount,0) = 0 THEN 'Unpaid'
                ELSE 'Partial'
              END AS status
              FROM sales s
              LEFT JOIN suppliers c ON s.customer_id = c.id
              WHERE 1=1";
    $params = [];
    if ($start) { $query .= " AND DATE(s.sale_date) >= :start"; $params[':start'] = $start; }
    if ($end) { $query .= " AND DATE(s.sale_date) <= :end"; $params[':end'] = $end; }
    $query .= " ORDER BY s.sale_date DESC";

    $stmt = $DB_con->prepare($query);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

      if ($export === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="sales_report.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Invoice', 'Date', 'Customer', 'Payment Method', 'Total Amount', 'Paid', 'Balance', 'Status']);
        foreach ($rows as $r) {
          fputcsv($out, [$r['id'], $r['date'], $r['party'] ?? '', $r['payment_method'] ?? '', $r['grand_total'], $r['paid_amount'], $r['balance'], $r['status']]);
        }
        fclose($out);
        exit;
      }

    $totalCount = count($rows);
    $totalAmount = 0.0;
    foreach ($rows as $r) { $totalAmount += (float) ($r['grand_total'] ?? 0); }

    ob_start();
    ?>
    <div class="table-responsive">
      <table class="table table-striped table-bordered" id="spTable">
        <thead>
          <tr>
            <th>#</th>
            <th>Invoice</th>
            <th>Date</th>
            <th>Customer</th>
            <th>Payment Method</th>
            <th>Total Amount</th>
            <th>Paid</th>
            <th>Balance</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $i => $r): ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td>INV-<?= htmlspecialchars($r['id']) ?></td>
              <td><?= htmlspecialchars($r['date']) ?></td>
              <td><?= htmlspecialchars($r['party'] ?? 'Walk-in') ?></td>
              <td><?= htmlspecialchars($r['payment_method'] ?? '') ?></td>
              <td><?= number_format($r['grand_total'] ?: 0, 2) ?></td>
              <td><?= number_format($r['paid_amount'] ?: 0, 2) ?></td>
              <td><?= number_format($r['balance'] ?: 0, 2) ?></td>
              <td><?= htmlspecialchars($r['status'] ?? '') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="5">Total (<?= $totalCount ?> records)</th>
            <th><?= number_format($totalAmount, 2) ?></th>
            <th colspan="3"></th>
          </tr>
        </tfoot>
      </table>
    </div>
    <?php
    $html = ob_get_clean();
    echo json_encode(['html' => $html]);
    exit;
  }

} catch (PDOException $e) {
  http_response_code(500);
  echo json_encode(['error' => $e->getMessage()]);
  exit;
}

?>
