<?php
session_start();
require_once "../../db/DB.php";

// AJAX: fetch_balance
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['fetch_balance'])) {
  header('Content-Type: application/json; charset=utf-8');
  if (ob_get_length())
    ob_clean();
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
  if (ob_get_length())
    ob_clean();
  $cid = (int) ($_GET['customer_id'] ?? 0);
  if ($cid > 0) {
    $info = $auth->get_customer_info($cid);
    if ($info)
      echo json_encode($info);
    else
      echo json_encode(['id' => 0, 'name' => '', 'contact_no' => '']);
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
    'payment_method' => $_POST['payment_method'] ?? 'Cash',
    'discount' => floatval($_POST['discount'] ?? 0),
    'paid_amount' => floatval($_POST['paid_amount'] ?? 0),
    'products' => $_POST['products'] ?? [],
    'scrape_enabled' => isset($_POST['scrape_enabled']) ? 1 : 0,
    'scrape_items' => $_POST['scrape_items'] ?? [],
    // include payment_due_date from the form so backend can persist it
    'payment_due_date' => trim($_POST['payment_due_date'] ?? '')
  ];
  $result = $auth->add_sale($data);
  if ($result === true) {
    // Redirect is handled by auth->add_sale echoing a script
    exit;
  } else {
    $msg = is_array($result) ? ($result['message'] ?? 'Unknown error') : 'Error saving sale';
    echo "<script>alert('" . addslashes($msg) . "');</script>";
  }
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Make New Sale</title>
  <link rel="stylesheet" href="../../assets/css/app.min.css">
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="../../assets/bundles/datatables/datatables.min.css">
  <link rel="stylesheet" href="../../assets/bundles/datatables/DataTables-1.10.16/css/dataTables.bootstrap4.min.css">
  <script src="../../assets/js/jquery-3.6.0.min.js"></script>
  <link rel="stylesheet" href="../../assets/bundles/select2/dist/css/select2.min.css" />
  <link rel="stylesheet" href="../../assets/css/components.css">
  <style>
    .summary-box {
      padding: 12px;
      border: 1px solid #e6e9ef;
      background: #f8f9fb;
      border-radius: 6px;
      margin-bottom: 16px;
    }

    .summary-box label {
      font-weight: 600;
      margin-top: 6px;
      display: block;
    }

    .table receipt-table td,
    .table receipt-table th {
      vertical-align: middle;
    }

    .no-print {
      display: inline-block;
    }

    @media print {
      .no-print {
        display: none !important
      }
    }

    .text-right {
      text-align: right;
    }

    .text-center {
      text-align: center;
    }
  </style>
</head>

<body>
  <div class="app">
    <div class="main-wrapper main-wrapper-1">
      <section class="section">
        <div class="section-body">
          <div class="row">
            <!-- Left: sale form -->
            <div class="col-md-7">
              <div class="card">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                  <h4>Sale Entry</h4>
                  <a href="../sale/sales.php" class="btn btn-light btn-sm">← Back</a>
                </div>
                <div class="card-body">
                  <form method="POST" id="saleForm">
                    <div class="mb-2">
                      <label>Payment Method</label>
                      <select name="payment_method" id="payment_method" class="form-control" required>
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

                        <div id="dueDateWrapper" style="margin-top:10px; display:none;">
                          <label>Payment Due Date</label>
                          <input type="date" name="payment_due_date" id="payment_due_date" class="form-control" />
                        </div>
                        <label style="margin-top:10px;">Discount</label>
                        <input type="number" name="discount" id="discount" class="form-control" value="0" min="0"
                          step="0.01" />

                        <label style="margin-top:10px;">Grand Total (subtotal - discount)</label>
                        <input type="text" name="grand_total" id="grandTotal" class="form-control" readonly
                          value="0.00" />

                        <div style="margin-top:10px;">
                          <label><input type="checkbox"  id="scrape_enable" name="scrape_enabled"> Enable Scrape Adjustment</label>
                        </div>

                        <div id="scrapeArea" style="display:none; margin-top:10px;">
                          <label>Scrape Items</label>
                          <div class="table-responsive">
                            <table class="table table-sm" id="scrapeTable">
                              <thead>
                                <tr>
                                  <th>Product Name</th>
                                  <th>Brand</th>
                                  <th style="width:80px">Qty</th>
                                  <th style="width:80px">Weight</th>
                                  <th style="width:100px">Price</th>
                                  <th style="width:120px">Total</th>
                                  <th class="no-print">Action</th>
                                </tr>
                              </thead>
                              <tbody id="scrapeTableBody"></tbody>
                            </table>
                          </div>
                          <div style="display:flex; gap:8px; align-items:center;">
                            <button type="button" class="btn btn-sm btn-outline-primary" id="addScrapeItemBtn">Add Scrape Item</button>
                            <div style="margin-left:auto; text-align:right;">
                              <label style="margin:0; font-weight:600">Scrape Grand Total</label>
                              <input type="text" id="scrapeGrandTotal" name="scrape_grand_total" class="form-control" readonly value="0.00">
                            </div>
                          </div>
                        </div>

                        <label style="margin-top:10px;">Total Due (prev + current - paid)</label>
                        <input type="text" id="totalDue" class="form-control" readonly value="0.00" />
                      </div>

                      <div class="mt-2">
                        <button type="submit" name="Btnsave" class="btn btn-primary">Save</button>
                      </div>
                    </div>
                  </form>
                </div>
              </div>
            </div>

            <!-- Right: product list -->
            <div class="col-md-5">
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

      // Ensure product table uses DataTables so the search/filter box appears
      if ($.fn.DataTable) {
        try {
          // destroy if already initialized to avoid double-init warnings
          if ($.fn.dataTable.isDataTable('#table-1')) {
            $('#table-1').DataTable().destroy();
          }
        } catch (e) { /* ignore */ }
        $('#table-1').DataTable({
          dom: 'lfrtip',
          paging: true,
          searching: true,
          ordering: true,
          autoWidth: false
        });
      } else {
        console.error('DataTables library is not loaded.');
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
    <div style="margin-top:6px;">
      <label style="font-size:12px; margin-bottom:4px; display:block;">Code Numbers</label>
      <div id="codes-container-${rowId}" style="margin-bottom:6px;"></div>
      <div>
        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addCodeInput(${rowId})">Add Code</button>
      </div>
    </div>
  </td>
  <td class="text-right"><input type="number" name="products[${rowId}][price]" id="price-${rowId}" class="form-control" value="${price}" ></td>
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
        alert(`Quantity cannot exceed stock (${stock})`);
        qty = stock;
        qtyInput.value = qty;
      }
      if (qty < 1) {
        qty = 1;
        qtyInput.value = 1;
      }

      // Ensure number of manually-entered code inputs does not exceed the quantity
      const codesContainer = document.getElementById(`codes-container-${rowId}`);
      if (codesContainer) {
        const codeInputs = codesContainer.querySelectorAll('input.code-input');
        if (codeInputs.length > qty) {
          alert(`Number of code entries (${codeInputs.length}) exceeds quantity (${qty}). Extra codes will be removed.`);
          for (let i = codeInputs.length - 1; i >= qty; i--) {
            const row = codeInputs[i].closest('.code-row');
            if (row) row.remove();
          }
        }
      }

      const total = qty * price;
      totalInput.value = total.toFixed(2);
      calcTotal();
    }

    function addCodeInput(rowId, value = '') {
      const container = document.getElementById(`codes-container-${rowId}`);
      if (!container) return;
      const div = document.createElement('div');
      div.className = 'code-row';
      div.style.display = 'flex';
      div.style.gap = '6px';
      div.style.marginBottom = '6px';

      const input = document.createElement('input');
      input.type = 'text';
      input.name = `products[${rowId}][codes][]`;
      input.className = 'form-control code-input';
      input.style.flex = '1';
      input.placeholder = 'Enter code number';
      input.value = value || '';

      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'btn btn-sm btn-outline-danger';
      btn.textContent = 'Remove';
      btn.onclick = function () { div.remove(); calcTotal(); };

      div.appendChild(input);
      div.appendChild(btn);
      container.appendChild(div);
    }

    var scrapeCount = 0;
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

      // Subtract scrape grand total if enabled
      const scrapeEnabled = document.getElementById('scrape_enable') && document.getElementById('scrape_enable').checked;
      const scrapeGrand = parseFloat(document.getElementById('scrapeGrandTotal') ? document.getElementById('scrapeGrandTotal').value : 0) || 0;
      if (scrapeEnabled && scrapeGrand > 0) {
        grandTotal = Math.max(0, grandTotal - scrapeGrand);
      }

      document.getElementById('grandTotal').value = grandTotal.toFixed(2);

      const prevBal = parseFloat(document.getElementById('previous_balance_raw').value) || 0;
      const paid = parseFloat(document.getElementById('paid_amount').value) || 0;

      const totalDue = prevBal + grandTotal - paid;
      document.getElementById('totalDue').value = totalDue.toFixed(2);
      // Show/hide payment due date when there is an outstanding balance for a registered customer
      try {
        const dueWrapper = document.getElementById('dueDateWrapper');
        const custId = parseInt(document.getElementById('customer_id').value || 0, 10);
          if (dueWrapper) {
            if (totalDue > 0) {
            dueWrapper.style.display = 'block';
            document.getElementById('payment_due_date').required = true;
          } else {
            dueWrapper.style.display = 'none';
            const pd = document.getElementById('payment_due_date');
            if (pd) {
              pd.required = false;
              pd.value = '';
            }
          }
        }
      } catch (e) { console.error(e); }
    }

    function addScrapeRow() {
      const rowId = scrapeCount++;
      const tbody = document.getElementById('scrapeTableBody');
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td><input type="text" name="scrape_items[${rowId}][product_name]" class="form-control" required></td>
        <td><input type="text" name="scrape_items[${rowId}][brand]" class="form-control"></td>
        <td><input type="number" name="scrape_items[${rowId}][quantity]" class="form-control" value="1" min="1" onchange="updateScrapeRow(${rowId})" id="scrape_qty-${rowId}"></td>
        <td><input type="number" name="scrape_items[${rowId}][weight]" class="form-control" value="0" step="0.01" onchange="updateScrapeRow(${rowId})" id="scrape_wt-${rowId}"></td>
        <td><input type="number" name="scrape_items[${rowId}][price]" class="form-control" value="0.00" step="0.01" onchange="updateScrapeRow(${rowId})" id="scrape_price-${rowId}"></td>
        <td><input type="text" name="scrape_items[${rowId}][total]" class="form-control" readonly id="scrape_total-${rowId}"></td>
        <td class="no-print"><button type="button" class="btn btn-sm btn-danger" onclick="removeScrapeRow(this)">Delete</button></td>
      `;
      tbody.appendChild(tr);
      updateScrapeRow(rowId);
    }

    function removeScrapeRow(btn) {
      const row = btn.closest('tr');
      if (row) row.remove();
      updateScrapeTotal();
      calcTotal();
    }

    function updateScrapeRow(rowId) {
      const qty = parseFloat(document.getElementById(`scrape_qty-${rowId}`).value) || 0;
      const wt = parseFloat(document.getElementById(`scrape_wt-${rowId}`).value) || 0;
      const price = parseFloat(document.getElementById(`scrape_price-${rowId}`).value) || 0;
      const total = Math.max(0, qty * price);
      const totalInput = document.getElementById(`scrape_total-${rowId}`);
      if (totalInput) totalInput.value = total.toFixed(2);
      updateScrapeTotal();
      calcTotal();
    }

    function updateScrapeTotal() {
      let g = 0;
      const rows = document.querySelectorAll('#scrapeTableBody tr');
      rows.forEach(row => {
        const totalInput = row.querySelector('input[id^="scrape_total-"]');
        if (totalInput) g += parseFloat(totalInput.value) || 0;
      });
      const el = document.getElementById('scrapeGrandTotal');
      if (el) el.value = g.toFixed(2);
    }

    document.addEventListener('DOMContentLoaded', function () {
      const chk = document.getElementById('scrape_enable');
      const area = document.getElementById('scrapeArea');
      const addBtn = document.getElementById('addScrapeItemBtn');
      if (chk && area) {
        chk.addEventListener('change', function () {
          area.style.display = chk.checked ? 'block' : 'none';
          calcTotal();
        });
      }
      if (addBtn) addBtn.addEventListener('click', addScrapeRow);
    });
  </script>
</body>

</html>