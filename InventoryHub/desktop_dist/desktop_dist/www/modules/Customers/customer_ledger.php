<?php
require_once "../../db/db.php";
session_start();

if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

if (!isset($_GET['id'])) {
    die("Customer ID not provided.");
}
$customer_id = $_GET['id'];

// get customer
$stmt = $DB_con->prepare("SELECT id, name, type FROM suppliers WHERE id = :id AND type = 'Customer'");
$stmt->execute([":id" => $customer_id]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    die("Customer not found.");
}

// filters
$start_date = $_GET['start_date'] ?? null;
$end_date   = $_GET['end_date'] ?? null;
$transaction_type = $_GET['transaction_type'] ?? '';
$related_id = $_GET['related_id'] ?? '';

// fetch ledger
$ledger_entries = $auth->get_customer_ledger($customer_id, $start_date, $end_date, $transaction_type, $related_id);

// calculate balance + totals
$running_balance = 0;
$total_debit = 0;
$total_credit = 0;

foreach ($ledger_entries as &$entry) {
  $running_balance += ($entry['debit'] - $entry['credit']);
  $entry['running_balance'] = $running_balance;

  $total_debit += $entry['debit'];
  $total_credit += $entry['credit'];
}
unset($entry); // Prevent reference bug in later foreach
$remaining_balance = $total_debit - $total_credit;
?>
<!DOCTYPE html>
<html>
<head>
  <title>Customer Ledger - <?= htmlspecialchars($customer['name']) ?></title>
  <!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"> -->
  
 <link rel="stylesheet" href="../../assets/css/app.min.css">
 <link rel="stylesheet" href="../../assets/bundles/bootstrap-social/bootstrap-social.css">
 <!-- Template CSS -->
 <link rel="stylesheet" href="../../assets/css/style.css">
 <link rel="stylesheet" href="../../assets/css/components.css">
 <!-- Custom style CSS -->
 <link rel="stylesheet" href="/assets/css/custom.css">


  <style>
    body {
      background: #f7f9fc;
    }
    .page-header {
      background: linear-gradient(90deg, #007bff, #00c6ff);
      color: white;
      padding: 20px;
      border-radius: 8px;
      margin-bottom: 25px;
      box-shadow: 0 4px 6px rgba(0,0,0,.1);
    }
    .card {
      border-radius: 12px;
      box-shadow: 0 4px 8px rgba(0,0,0,.05);
    }
    .table th {
      background: #343a40 !important;
      color: white;
    }
    .table td {
      vertical-align: middle;
    }
    .badge {
      font-size: 0.85rem;
      padding: 0.5em 0.7em;
    }
    tfoot td {
      font-weight: bold;
      background: #f1f3f5;
    }
    @media print { .no-print { display: none !important; } }
  </style>
</head>
<body class="container-fluid p-4">

  <!-- Header -->
  <div class="page-header d-flex justify-content-between align-items-center">
    <h2 class="mb-0">Customer Ledger: <?= htmlspecialchars($customer['name']) ?></h2>
    <a href="customer.php" class="btn btn-light btn-sm shadow-sm">← Back</a>
  </div>

  <!-- Filter Card -->
  <div class="card mb-4">
    <div class="card-header bg-primary text-white">🔍 Filter Transactions</div>
    <div class="card-body">
      <form method="GET" class="row g-3">
        <input type="hidden" name="id" value="<?= $customer_id ?>">

        <div class="col-md-3">
          <label class="form-label">Start Date</label>
          <input type="date" name="start_date" class="form-control" value="<?= $start_date ?>">
        </div>

        <div class="col-md-3">
          <label class="form-label">End Date</label>
          <input type="date" name="end_date" class="form-control" value="<?= $end_date ?>">
        </div>

        <div class="col-md-3">
          <label class="form-label">Transaction Type</label>
          <select name="transaction_type" class="form-control">
            <option value="">All</option>
            <option value="sale" <?= $transaction_type=="sale"?"selected":"" ?>>Sale</option>
            <option value="payment" <?= $transaction_type=="payment"?"selected":"" ?>>Payment</option>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label">Related ID</label>
          <input type="text" name="related_id" class="form-control" value="<?= $related_id ?>">
        </div>

        <div class="col-12 text-end">
          <button type="submit" class="btn btn-primary px-4 mt-2">Apply Filter</button>
           <button type="button" class="btn btn-success no-print mt-2" style="margin-left:8px;" onclick="window.print();">Print</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Ledger Table -->
  <div class="card">
    <div class="card-header bg-dark text-white">📑 Ledger Entries</div>
    <div class="card-body table-responsive">
      <table class="table table-bordered table-hover">
        <thead>
          <tr>
            <th>Date</th>
            <th>Description</th>
            <th>Transaction</th>
            <th class="text-success">Total Amount</th>
            <th class="text-danger">Paid Amount</th>
            <th>Running Balance</th>
            <th>Status</th>
            <th>Details</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($ledger_entries): ?>
            <?php foreach ($ledger_entries as $entry): ?>
              <tr>
                <td><?= htmlspecialchars($entry['created_at']) ?></td>
                <td><?= htmlspecialchars($entry['description']) ?></td>
                <td><span class="badge bg-info text-dark"><?= ucfirst($entry['transaction_type']) ?></span></td>
                <td class="text-success fw-bold"><?= number_format($entry['debit'],2) ?></td>
                <td class="text-danger fw-bold"><?= number_format($entry['credit'],2) ?></td>
                <td class="fw-bold"><?= number_format($entry['running_balance'],2) ?></td>
                <td>
                  <span class="badge <?= $entry['status']=="active" ? "bg-success" : "bg-danger" ?>">
                    <?= ucfirst($entry['status']) ?>
                  </span>
                </td>
                <td>
                    <a href="../sale/sale_print_format.php?id=<?php echo $entry['related_id'] ?>" class="btn btn-primary btn-sm">Details</a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="8" class="text-center text-muted">No ledger entries found.</td></tr>
          <?php endif; ?>
        </tbody>
        <?php if ($ledger_entries): ?>
        <tfoot>
          <tr>
            <td colspan="3" class="text-end">Totals:</td>
            <td class="text-success fw-bold"><?= number_format($total_debit,2) ?></td>
            <td class="text-danger fw-bold"><?= number_format($total_credit,2) ?></td>
            <td class="fw-bold"><?= number_format($remaining_balance,2) ?></td>
            <td colspan="2"></td>
          </tr>
        </tfoot>
        <?php endif; ?>
      </table>
    </div>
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