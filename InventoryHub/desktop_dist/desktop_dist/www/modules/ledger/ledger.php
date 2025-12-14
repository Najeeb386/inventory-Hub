<?php
require_once "../../db/db.php";
session_start();

if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

// --- filters ---
$account_id = $_GET['account_id'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date   = $_GET['end_date'] ?? '';
$transaction_type = $_GET['transaction_type'] ?? '';
$related_id = $_GET['related_id'] ?? '';

// fetch all suppliers for dropdown
$stmt = $DB_con->prepare("SELECT id, name FROM suppliers ORDER BY name ASC");
$stmt->execute();
$suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// fetch ledger entries
$ledger_entries = $auth->get_general_ledger($account_id, $start_date, $end_date, $transaction_type, $related_id);

// calculate running balance + totals
$running_balance = 0;
$total_debit = 0;
$total_credit = 0;

foreach ($ledger_entries as &$entry) {
    $running_balance += ($entry['debit'] - $entry['credit']);
    $entry['running_balance'] = $running_balance;

    $total_debit += $entry['debit'];
    $total_credit += $entry['credit'];
}
unset($entry);

$final_balance = $running_balance;
?>
<!DOCTYPE html>
<html>
<head>
  <title>General Ledger</title>
  <!-- <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"> -->

 <link rel="stylesheet" href="../../assets/css/app.min.css">
 <link rel="stylesheet" href="../../assets/bundles/bootstrap-social/bootstrap-social.css">
 <!-- Template CSS -->
 <link rel="stylesheet" href="/assets/css/style.css">
 <link rel="stylesheet" href="/assets/css/components.css">
 <!-- Custom style CSS -->
 <link rel="stylesheet" href="/assets/css/custom.css">


</head>
<body class="container-fluid mt-4">

  <style>
    @media print { .no-print { display: none !important; } }
  </style>
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3>General Ledger</h3>
    <div>
      <a href="#" class="btn btn-secondary btn-sm no-print" onclick="history.back(); return false;">← Back</a>
      <button class="btn btn-primary btn-sm no-print" style="margin-left:8px;" onclick="window.print();">Print</button>
    </div>
  </div>

  <!-- Filters -->
  <form method="GET" class="row g-3 mb-4 p-3 border rounded bg-light shadow-sm">

    <div class="col-md-3">
      <label class="form-label">Account (Supplier)</label>
      <select name="account_id" class="form-control">
        <option value="">All</option>
        <?php foreach ($suppliers as $sup): ?>
          <option value="<?= $sup['id'] ?>" <?= $account_id==$sup['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($sup['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-md-2">
      <label class="form-label">Start Date</label>
      <input type="date" name="start_date" class="form-control" value="<?= $start_date ?>">
    </div>

    <div class="col-md-2">
      <label class="form-label">End Date</label>
      <input type="date" name="end_date" class="form-control" value="<?= $end_date ?>">
    </div>

    <div class="col-md-2">
      <label class="form-label">Transaction Type</label>
      <select name="transaction_type" class="form-control">
        <option value="">All</option>
        <option value="purchase" <?= $transaction_type=="purchase" ? "selected" : "" ?>>Purchase</option>
        <option value="payment" <?= $transaction_type=="payment" ? "selected" : "" ?>>Payment</option>
        <option value="adjustment" <?= $transaction_type=="adjustment" ? "selected" : "" ?>>Adjustment</option>
      </select>
    </div>

    <div class="col-md-3">
      <label class="form-label">Related ID</label>
      <input type="text" name="related_id" class="form-control" placeholder="e.g. Purchase ID" value="<?= htmlspecialchars($related_id) ?>">
    </div>

    <div class="col-md-12 d-flex mt-2 justify-content-end">
      <button type="submit" class="btn btn-primary px-4">Filter</button>
    </div>
  </form>

  <!-- Ledger Table -->
  <div class="table-responsive shadow-sm">
    <table class="table table-bordered table-striped align-middle">
      <thead class="table-dark">
        <tr>
          <th>Date</th>
          <th>Account (Supplier)</th>
          <th>Description</th>
          <th>Transaction</th>
          <th class="text-success">Total amount</th>
          <th class="text-danger">Paid amount</th>
          <th>Remaining Balance</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($ledger_entries): ?>
          <?php foreach ($ledger_entries as $entry): ?>
            <tr>
              <td><?= htmlspecialchars($entry['created_at']) ?></td>
              <td><?= htmlspecialchars($entry['supplier_name'] ?? 'N/A') ?></td>
              <td><?= htmlspecialchars($entry['description']) ?></td>
              <td><span class="badge bg-info text-dark"><?= ucfirst($entry['transaction_type']) ?></span></td>
              <td class="text-success fw-bold"><?= number_format($entry['debit'],2) ?></td>
              <td class="text-danger fw-bold"><?= number_format($entry['credit'],2) ?></td>
              <td class="fw-bold"><?= number_format($entry['running_balance'],2) ?></td>
              <td>
                <span class="badge <?= $entry['running_balance']== 0 ? "bg-success" : "bg-warning" ?>">
                  <?php if($entry['running_balance']==0 ){echo "Closed";} else{ echo "Active";} ?>
                </span>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="8" class="text-center text-muted">No ledger entries found.</td>
          </tr>
        <?php endif; ?>
      </tbody>
      <?php if ($ledger_entries): ?>
      <tfoot class="table-light fw-bold">
        <tr>
          <td colspan="4" class="text-end">Totals:</td>
          <td class="text-success"><?= number_format($total_debit,2) ?></td>
          <td class="text-danger"><?= number_format($total_credit,2) ?></td>
          <td><?= number_format($final_balance,2) ?></td>
          <td></td>
        </tr>
      </tfoot>
      <?php endif; ?>
    </table>
  </div>

</body>
</html>

<!-- General JS Scripts -->
  <script src="../../assets/js/app.min.js"></script>
  <!-- JS Libraies -->
  <script src="../../assets/bundles/jquery-pwstrength/jquery.pwstrength.min.js"></script>
  <script src="../../assets/bundles/jquery-selectric/jquery.selectric.min.js"></script>
  <script src="assets/bundles/apexcharts/apexcharts.min.js"></script>
  <!-- Page Specific JS File -->
  <script src="../../assets/js/page/auth-register.js"></script>
  <script src="assets/js/page/index.js"></script>
  <!-- Template JS File -->
  <script src="../../assets/js/scripts.js"></script>
   <!-- Custom JS File -->
  <script src="../../assets/js/custom.js"></script>

