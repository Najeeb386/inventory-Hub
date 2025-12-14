<?php
session_start();
require_once "../../db/DB.php";

// AJAX: fetch_balance
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['fetch_balance'])) {
  header('Content-Type: application/json; charset=utf-8');
  if (ob_get_length()) ob_clean();
  $cid = (int) ($_GET['customer_id'] ?? 0);
  if ($cid > 0) {
    $bal = $auth->get_customer_balance($cid);
    echo json_encode(['balance' => $bal, 'formatted' => number_format($bal, 2, '.', '')]);
  } else {
    echo json_encode(['balance' => 0.0, 'formatted' => '0.00']);
  }
  exit;
}

// AJAX: customer_info
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['customer_info'])) {
  header('Content-Type: application/json; charset=utf-8');
  if (ob_get_length()) ob_clean();
  $cid = (int) ($_GET['customer_id'] ?? 0);
  if ($cid > 0) {
    $info = $auth->get_customer_info($cid);
    if ($info) echo json_encode($info); else echo json_encode(['id' => 0, 'name' => '', 'contact_no' => '']);
  } else {
    echo json_encode(['id' => 0, 'name' => 'Walk-in', 'contact_no' => '']);
  }
  exit;
}

// Form Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['Btnsave'])) {
  $customer_id = (int) ($_POST['customer_id'] ?? 0);
  $data = [
    'customer_id' => $customer_id,
    'customer_name' => $_POST['customer_name'] ?? '',
    'phone' => $_POST['phone'] ?? '',
    'payment_method' => $_POST['payment_method'] ?? 'Quotation',
    'discount' => floatval($_POST['discount'] ?? 0),
    'paid_amount' => floatval($_POST['paid_amount'] ?? 0),
    'products' => $_POST['products'] ?? []
  ];
  $result = $auth->add_quotation($data);
  if ($result === true) {
    exit; // redirection handled inside add_quotation
  } else {
    $msg = is_array($result) ? ($result['message'] ?? 'Unknown error') : 'Error saving quotation';
    echo "<script>alert('" . addslashes($msg) . "');</script>";
  }
}

$auth->Check_vl();
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Make New Quotation</title>
  <link rel="stylesheet" href="../../assets/css/app.min.css">
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="../../assets/bundles/datatables/datatables.min.css">
  <link rel="stylesheet" href="../../assets/bundles/datatables/DataTables-1.10.16/css/dataTables.bootstrap4.min.css">
  <script src="../../assets/js/jquery-3.6.0.min.js"></script>
  <link rel="stylesheet" href="../../assets/bundles/select2/dist/css/select2.min.css" />
  <link rel="stylesheet" href="../../assets/css/components.css">
  <style>
    /* Keep styles identical to sales entry for consistent layout */
  </style>
</head>

<body>
  <div class="app">
    <div class="main-wrapper main-wrapper-1">
      <section class="section">
        <div class="section-body">
          <div class="row">
            <!-- Left: quotation form -->
            <div class="col-md-6">
              <div class="card">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                  <h4>Quotation Entry</h4>
                  <a href="" onclick="history.back()" class="btn btn-light btn-sm">← Back</a>
                </div>
                <div class="card-body">
                  <form method="POST" id="quoteForm">
                    <div class="mb-2">
                      <label>Payment Method</label>
                      <select name="payment_method" id="payment_method" class="form-control" required>
                        <option value="Quotation">Quotation</option>
                        <option value="Cash">Cash</option>
                        <option value="Card">Card</option>
                        <option value="Easypaisa">Easypaisa</option>
                        <option value="JazzCash">JazzCash</option>
                      </select>
                    </div>

                    <div class="mb-3">
                      <label>Select Customer</label>
                      <select name="customer_id" id="customer_id" class="form-control js-customer-select">
                        <option value="0">Walk-in</option>
                        <?php
                        $stmtCust = $DB_con->query("SELECT id, name, contact_no FROM suppliers WHERE type='Customer' AND status='Active' ORDER BY name ASC");
                        while ($c = $stmtCust->fetch(PDO::FETCH_ASSOC)) {
                          $label = htmlspecialchars($c['name']) . " (" . htmlspecialchars($c['contact_no']) . ")";
                          echo "<option value='{$c['id']}'>{$label}</option>";
                        }
                        ?>
                      </select>
                    </div>

                    <div class="mb-2" id="walkinFields" style="display:none;">
                      <label>Customer Name (Walk-in)</label>
                      <input type="text" name="customer_name" id="customer_name" class="form-control"
                        placeholder="Enter customer name for walk-in">
                      <label style="margin-top:8px">Contact No (Walk-in)</label>
                      <input type="text" name="phone" id="customer_phone" class="form-control"
                        placeholder="Enter contact number (optional)">
                    </div>

                    <div class="table-responsive">
                      <table class="table receipt-table" id="productTable">
                        <thead>
                          <tr>
                            <th>Product</th>
                            <th>Brand</th>
                            <th style="width:120px">Price</th>
                            <th style="width:90px">Qty</th>
                            <th style="width:140px">Total</th>
                            <th class="no-print">Action</th>
                          </tr>
                        </thead>
                        <tbody id="productTableBody"></tbody>
                      </table>
                    </div>

                    <div class="card-footer text-end no-print">
                      <div class="summary-box">
                        <label>Previous Balance</label>
                        <input type="hidden" id="previous_balance_raw" name="previous_balance_raw" value="0" />
                        <input type="text" id="previous_balance" class="form-control" readonly value="" />

                        <div id="paidWrapper" style="margin-top:10px;">
                          <label>Paid Amount (now)</label>
                          <input type="number" placeholder="dont fill when walk-in" name="paid_amount" id="paid_amount"
                            class="form-control" value="" min="0" step="0.01" />
                        </div>

                        <label style="margin-top:10px;">Discount</label>
                        <input type="number" name="discount" id="discount" class="form-control" value="0" min="0"
                          step="0.01" />

                        <label style="margin-top:10px;">Grand Total (subtotal - discount)</label>
                        <input type="text" name="grand_total" id="grandTotal" class="form-control" readonly
                          value="0.00" />

                        <label style="margin-top:10px;">Total Due (prev + current - paid)</label>
                        <input type="text" id="totalDue" class="form-control" readonly value="0.00" />
                      </div>

                      <div class="mt-2">
                        <button type="submit" name="Btnsave" class="btn btn-primary">Save Quotation</button>
                      </div>
                    </div>
                  </form>
                </div>
              </div>
            </div>

            <!-- Right: product list -->
            <div class="col-md-6">
              <div class="card">
                <div class="card-header">
                  <h4>Products</h4>
                </div>
                <div class="card-body">
                  <div class="table-responsive">
                    <table class="table table-striped" id="table-1">
                      <thead>
                        <tr>
                          <th class="text-center">#</th>
                          <th>Name</th>
                          <th>Brand</th>
                          <th>Stock</th>
                          <th class="text-right">Price</th>
                          <th class="text-center">Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php $auth->fetch_product_for_sales(); ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>

          </div> <!-- row -->
        </div>
      </section>
    </div>
  </div>

  <!-- JS libs -->
  <script src="../../assets/bundles/datatables/datatables.min.js"></script>
  <script src="../../assets/bundles/datatables/DataTables-1.10.16/js/dataTables.bootstrap4.min.js"></script>
  <script src="../../assets/bundles/datatables/export-tables/dataTables.buttons.min.js"></script>
  <script src="../../assets/bundles/select2/dist/js/select2.full.min.js"></script>

  <script>
    $(function () {
      if ($.fn.select2) {
        $('.js-customer-select').select2({ width: '100%' });
      } else {
        console.error('Select2 failed to load.');
      }

      function onCustomerChange() {
        const cid = parseInt($('#customer_id').val() || 0, 10);
        if (cid === 0) {
          $('#previous_balance_raw').val(0);
          $('#previous_balance').val('0.00');
          $('#paidWrapper').hide();
          const g = parseFloat($('#grandTotal').val() || 0);
          $('#paid_amount').val(g.toFixed(2));
          calcTotal();
          $('#walkinFields').show();
          $('#customer_name').attr('required', true);
          $('#customer_phone').attr('required', false);
        } else {
          $('#paidWrapper').show();
          $('#walkinFields').hide();
          $('#customer_name').attr('required', false);
          $('#customer_phone').attr('required', false);
          $.get(window.location.href, { fetch_balance: 1, customer_id: cid }, function (resp) {
            if (resp && typeof resp.balance !== 'undefined') {
              $('#previous_balance_raw').val(parseFloat(resp.balance));
              $('#previous_balance').val(resp.formatted);
            } else {
              $('#previous_balance_raw').val(0);
              $('#previous_balance').val('0.00');
            }
            calcTotal();
          }, 'json');
          $.get(window.location.href, { customer_info: 1, customer_id: cid }, function (info) {
            $('#customer_name').val(info.name);
            $('#customer_phone').val(info.contact_no);
          }, 'json');
        }
      }

      $('#customer_id').on('change', onCustomerChange);

      $('#discount').on('input change', function () {
        calcTotal();
      });
      $('#paid_amount').on('input change', function () {
        calcTotal();
      });
      onCustomerChange();
    });

    var productCount = 0;
    function addProductRowFromButton(product) {
      const rowId = productCount++;
      const tbody = document.getElementById('productTableBody');
      const tr = document.createElement('tr');
      const pid = parseInt(product.id || 0, 10);
      const pname = (product.name || '').replace(/"/g, '&quot;');
      const brand = (product.brand || '').replace(/"/g, '&quot;');
      const price = Number(product.sell_price || 0).toFixed(2);
      const stock = parseInt(product.stock || 0, 10);

      tr.innerHTML = `
  <td>
    <input type="hidden" name="products[${rowId}][id]" value="${pid}">
    <input type="hidden" name="products[${rowId}][product_name]" value="${pname}">
    <input type="text" class="form-control" value="${pname}" readonly>
  </td>
  <td>
    <input type="hidden" name="products[${rowId}][brand]" value="${brand}">
    <input type="text" class="form-control" value="${brand}" readonly>
  </td>
  <td class="text-right"><input type="number" name="products[${rowId}][price]" id="price-${rowId}" class="form-control" value="${price}" readonly></td>
  <td>
    <input type="number" name="products[${rowId}][quantity]" id="qty-${rowId}" class="form-control" value="1" min="1" max="${stock}" data-stock="${stock}" onchange="updateTotal(${rowId})" required>
    <small class="text-muted">Stock: ${stock}</small>
  </td>
  <td class="text-right"><input type="text" id="total-${rowId}" class="form-control" readonly></td>
  <td class="text-center no-print"><button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)">Delete</button></td>
  `;
      tbody.appendChild(tr);
      updateTotal(rowId);
    }

    function removeRow(btn) {
      const row = btn.closest('tr');
      row.remove();
      calcTotal();
    }

    function updateTotal(rowId) {
      const qtyInput = document.getElementById(`qty-${rowId}`);
      const priceInput = document.getElementById(`price-${rowId}`);
      const totalInput = document.getElementById(`total-${rowId}`);

      let qty = parseFloat(qtyInput.value) || 0;
      let price = parseFloat(priceInput.value) || 0;
      const stock = parseFloat(qtyInput.getAttribute('data-stock')) || 0;

      if (qty > stock) {
        alert(`Quantity cannot exceed stock (${stock}`);
        qty = stock;
        qtyInput.value = qty;
      }
      if (qty < 1) {
        qty = 1;
        qtyInput.value = 1;
      }

      const total = qty * price;
      totalInput.value = total.toFixed(2);
      calcTotal();
    }

    function calcTotal() {
      let subtotal = 0;
      const rows = document.querySelectorAll('#productTableBody tr');
      rows.forEach(row => {
        const totalInput = row.querySelector('input[id^="total-"]');
        if (totalInput) {
          subtotal += parseFloat(totalInput.value) || 0;
        }
      });

      const discount = parseFloat(document.getElementById('discount').value) || 0;
      let grandTotal = subtotal - discount;
      if (grandTotal < 0) grandTotal = 0;

      document.getElementById('grandTotal').value = grandTotal.toFixed(2);

      const prevBal = parseFloat(document.getElementById('previous_balance_raw').value) || 0;
      const paid = parseFloat(document.getElementById('paid_amount').value) || 0;

      const totalDue = prevBal + grandTotal - paid;
      document.getElementById('totalDue').value = totalDue.toFixed(2);
    }
  </script>
</body>

</html>
