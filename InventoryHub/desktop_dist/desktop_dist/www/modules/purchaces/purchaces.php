<?php
include("../../db/DB.php");
session_start();

if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
  header("Location: ../../auth/login.php");
  exit;
}

$auth->Check_vl();
?>
<!DOCTYPE html>
<html lang="en">


<!-- index.html  21 Nov 2019 03:44:50 GMT -->

<head>
  <meta charset="UTF-8">
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" name="viewport">
  <title>Purchaces </title>
  <!-- General CSS Files -->
  <link rel="stylesheet" href="../../assets/css/app.min.css">
  <!-- Template CSS -->

  <link rel="stylesheet" href="../../assets/bundles/datatables/datatables.min.css">
  <link rel="stylesheet" href="../../assets/bundles/datatables/DataTables-1.10.16/css/dataTables.bootstrap4.min.css">
  <link rel="stylesheet" href="../../assets/bundles/datatables/datatables.min.css">
  <link rel="stylesheet" href="../../assets/bundles/datatables/DataTables-1.10.16/css/dataTables.bootstrap4.min.css">

  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="../../assets/css/components.css">
  <!-- Custom style CSS -->
  <link rel="stylesheet" href="/assets/css/custom.css">
  <link rel='shortcut icon' type='image/x-icon' href='../../assets/img/favicon.ico' />
  <style>
    /* Ensure remove button is visible and accessible in the product row */
    .remove-row {
      display: inline-flex !important;
      width: 34px !important;
      height: 34px !important;
      padding: 0 !important;
      align-items: center !important;
      justify-content: center !important;
      font-size: 18px !important;
      line-height: 1 !important;
      border-radius: 4px !important;
      z-index: 5 !important;
    }
    .product-row { position: relative; }
  </style>
</head>

<body>
  <div class="loader"></div>
  <div id="app">
    <div class="main-wrapper main-wrapper-1">
      <div class="navbar-bg"></div>
      <?php include("../../include/navbar.php") ?>
      <div class="main-sidebar sidebar-style-2">
        <aside id="sidebar-wrapper">
          <?php include("../../include/sidebar.php") ?>
        </aside>
      </div>
      <div class="main-content">
        <section class="section">
          <div class="section-body">

            <div class="row">
              <div class="col-12">
                <div class="card">
                  <div class="card-header d-flex justify-content-between align-items-center">
                      <h4 class="mb-0">Available Purchases</h4>
                      <div>
                        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addPurchaseModal">
                          + Add Purchase
                        </button>
                        <a href="return_purchase.php" class="btn btn-warning ml-2" title="Manage Purchase Returns">
                          Return Purchase
                        </a>
                      </div>
                  </div>

                  <div class="card-body">
                    <div class="table-responsive">
                      <table class="table table-striped table-hover" id="tableExport" style="width:100%;">
                        <thead class="thead-dark">
                          <tr>
                            <th>#</th>
                            <th>Supplier Name</th>
                            <th>Supplier ID</th>
                            <th>Purchase Date</th>
                            <th>Total Amount</th>
                            <th>Amount Paid</th>
                            <th>Balance</th>
                            <th>Delivery Status</th>
                            <th>Payment Status </th>
                            <th>Delivery Date</th>
                            <th>Created At</th>
                            <th>Action</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php $auth->display_purchases(); ?>

                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>
        <!-- Modal with form -->

        <!-- New Purchase Modal --><!-- Add Purchase Modal -->
        <!-- Add Purchase Modal -->
        <!-- Add Purchase Modal (UPDATED) -->
        <div class="modal fade" id="addPurchaseModal" tabindex="-1" role="dialog"
          aria-labelledby="addPurchaseModalLabel" aria-hidden="true">
          <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
              <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="addPurchaseModalLabel">Add New Purchase</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
                </button>
              </div>

              <?php $suppliers = $auth->fetch_supplier_id_name(); ?>
              <form method="POST" action="">
                <div class="modal-body">

                  <!-- Supplier & Date -->
                  <div class="form-row">
                    <div class="form-group col-md-6">
                      <label>Supplier</label>
                      <select class="form-control" name="supplier" id="supplier" required>
                        <option value="" disabled selected>Select Supplier</option>
                        <?php foreach ($suppliers as $supplier): ?>
                          <option value="<?php echo htmlspecialchars($supplier['id']); ?>"
                            data-type="<?php echo htmlspecialchars($supplier['type']); ?>">
                            <?php echo htmlspecialchars($supplier['id'] . ' - ' . $supplier['name'] . '-' . $supplier['type']); ?>
                          </option>
                        <?php endforeach; ?>
                      </select>

                      <input type="hidden" name="supplier_type" id="supplier_type">

                      <script>
                        document.getElementById('supplier').addEventListener('change', function () {
                          let type = this.options[this.selectedIndex].getAttribute('data-type');
                          document.getElementById('supplier_type').value = type;
                        });
                      </script>

                    </div>
                    <div class="form-group col-md-6">
                      <label>Purchase Date</label>
                      <input type="date" name="purchase_date" class="form-control" required>
                    </div>
                  </div>

                  <!-- Products Section -->
                  <div id="productContainer">
                    <!-- row template -->
                    <div class="form-row product-row">
                      <div class="form-group col-md-1">
                        <label>Product ID</label>
                        <input type="text" name="product_id[0]" class="form-control product-id" placeholder="optional">
                      </div>
                      <div class="form-group col-md-3">
                        <label>Product Name</label>
                        <input type="text" name="product_name[0]" class="form-control product-name" required>
                      </div>
                      <div class="form-group col-md-2">
                        <label>Brand</label>
                        <input type="text" name="brand[0]" class="form-control brand">
                      </div>
                      <div class="form-group col-md-1">
                        <label>Qty</label>
                        <input type="number" name="quantity[0]" class="form-control quantity" required min="0">
                      </div>
                      <div class="form-group col-md-2">
                        <label>Price</label>
                        <input type="number" name="ppp[0]" class="form-control ppp" required step="0.01" min="0">
                      </div>
                      <div class="form-group col-md-2">
                        <label>Total</label>
                        <input type="number" class="form-control line-total" readonly>
                      </div>
                      <div class="form-group col-md-1 d-flex align-items-end">
                        <button type="button" class="btn btn-sm btn-danger remove-row" title="Remove Product">&times;</button>
                      </div>
                      <div hidden class="form-group col-md-2">
                        <label>Selling Price</label>
                        <input type="number" name="selling_price[0]" class="form-control selling-price" step="0.01"
                          min="0">
                      </div>
                    </div>
                  </div>

                  <button type="button" class="btn btn-sm btn-primary mb-3" onclick="addProductRow()">+ Add
                    More</button>

                  <!-- Overall Total -->
                  <div class="form-row">
                    <div class="form-group col-md-6">
                      <label>Grand Total</label>
                      <input type="number" name="grand_total" class="form-control" id="grandTotal" readonly>
                    </div>
                  </div>

                  <!-- Payment -->
                  <div class="form-row">
                    <div class="form-group col-md-4">
                      <label>Paid Amount</label>
                      <input type="number" name="paid_amount" class="form-control" value="0" step="0.01" min="0">
                    </div>
                    <div class="form-group col-md-4">
                      <label>Payment Method</label>
                      <select class="form-control" name="payment_method">
                        <option value="Cash">Cash</option>
                        <option value="Bank">Bank</option>
                        <option value="Easypaisa">Easypaisa</option>
                        <option value="jazzcash">JazzCash</option>
                      </select>
                    </div>
                  </div>

                  <!-- Delivery -->
                  <div class="form-row">
                    <div class="form-group col-md-6">
                      <label>Delivery Status</label>
                      <select class="form-control" name="delivery_status" id="deliveryStatus" required
                        onchange="toggleDeliveryDate()">
                        <option value="Pending">Pending</option>
                        <option value="Received">Received</option>
                      </select>
                    </div>
                    <div class="form-group col-md-6" id="deliveryDateContainer" style="display: none;">
                      <label>Delivery Date</label>
                      <input type="date" name="delivery_date" class="form-control">
                    </div>
                  </div>

                </div>

                <div class="modal-footer">
                  <button type="submit" name="BtnSubmit" class="btn btn-success">Save Purchase</button>
                  <button type="button" class="btn btn-danger" data-dismiss="modal">Cancel</button>
                </div>
              </form>

              <?php
              if (isset($_POST["BtnSubmit"])) {
                $supplier_id = $_POST["supplier"];
                $supplier_type = $_POST["supplier_type"];  // 👈 new
                $purchase_date = $_POST["purchase_date"];
                $product_ids = $_POST["product_id"] ?? [];
                $product_names = $_POST["product_name"] ?? [];
                $brands = $_POST["brand"] ?? [];
                $quantities = $_POST["quantity"] ?? [];
                $unit_prices = $_POST["ppp"] ?? [];
                $paid_amount = $_POST["paid_amount"] ?? 0;
                $payment_method = $_POST["payment_method"] ?? 'Cash';
                $delivery_status = $_POST["delivery_status"] ?? 'Pending';
                $delivery_date = ($delivery_status === "Received" && !empty($_POST["delivery_date"]))
                  ? $_POST["delivery_date"] : null;
                $selling_prices = $_POST["selling_price"] ?? [];

                $auth->add_purchase(
                  $supplier_id,
                  $supplier_type,
                  $purchase_date,
                  $product_ids,
                  $product_names,
                  $brands,
                  $quantities,
                  $unit_prices,
                  $paid_amount,
                  $payment_method,
                  $delivery_status,
                  $delivery_date,
                  $selling_prices
                );
                // Show debug info in UI for troubleshooting
                echo '<script>alert("DEBUG: delivery_status=' . $delivery_status . '\nPOST=' . json_encode($_POST) . '");</script>';
                if (isset($_SESSION['last_sql_error'])) {
                  echo '<script>alert("SQL ERROR: ' . $_SESSION['last_sql_error'] . '");</script>';
                  unset($_SESSION['last_sql_error']);
                }
              }
              ?>
            </div>
          </div>
        </div>

        <script>

          function toggleDeliveryDate() {
            const status = document.getElementById('deliveryStatus').value;
            const dateField = document.getElementById('deliveryDateContainer');
            if (status === 'Received') {
              dateField.style.display = 'block';
              dateField.querySelector('input').setAttribute('required', 'required');
            } else {
              dateField.style.display = 'none';
              dateField.querySelector('input').removeAttribute('required');
            }
          }

          function addProductRow() {
            const container = document.getElementById('productContainer');
            const index = container.querySelectorAll('.product-row').length;
            const template = document.querySelector('.product-row');
            const newRow = template.cloneNode(true);

            // Reset values
            newRow.querySelectorAll('input').forEach(input => input.value = '');

            // Update names
            newRow.querySelector('.product-id').name = 'product_id[' + index + ']';
            newRow.querySelector('.product-name').name = 'product_name[' + index + ']';
            newRow.querySelector('.brand').name = 'brand[' + index + ']';
            newRow.querySelector('.quantity').name = 'quantity[' + index + ']';
            newRow.querySelector('.ppp').name = 'ppp[' + index + ']';
            newRow.querySelector('.selling-price').name = 'selling_price[' + index + ']';

            container.appendChild(newRow);
            bindEvents(newRow);
            calculateTotals();
          }

          function calculateTotals() {
            let grandTotal = 0;
            document.querySelectorAll('.product-row').forEach(row => {
              const qty = parseFloat(row.querySelector('.quantity').value) || 0;
              const price = parseFloat(row.querySelector('.ppp').value) || 0;
              const lineTotal = qty * price;
              row.querySelector('.line-total').value = lineTotal.toFixed(2);
              grandTotal += lineTotal;
            });
            document.getElementById('grandTotal').value = grandTotal.toFixed(2);
          }

          function bindEvents(row) {
            row.querySelector('.quantity').addEventListener('input', calculateTotals);
            row.querySelector('.ppp').addEventListener('input', calculateTotals);
            const removeBtn = row.querySelector('.remove-row');
            if (removeBtn) {
              removeBtn.addEventListener('click', function () {
                // remove this product row
                row.parentNode.removeChild(row);
                reindexRows();
                calculateTotals();
                updateRemoveButtonsState();
              });
            }
          }

          document.querySelectorAll('.product-row').forEach(bindEvents);
          updateRemoveButtonsState();
          console.log('Purchase modal init rows=', document.querySelectorAll('.product-row').length);

          // When the modal opens, ensure button visibility and reindexing is correct
          try {
            $('#addPurchaseModal').on('shown.bs.modal', function () {
              reindexRows();
              document.querySelectorAll('.product-row').forEach(bindEvents);
              updateRemoveButtonsState();
              calculateTotals();
              console.log('addPurchaseModal shown - rows=', document.querySelectorAll('.product-row').length);
            });
          } catch (e) {
            // If jQuery/Bootstrap modal events aren't available, silently continue
            console.log('Modal event binding failed:', e);
          }

          function reindexRows() {
            const rows = document.querySelectorAll('.product-row');
            rows.forEach((row, index) => {
              const pid = row.querySelector('.product-id'); if (pid) pid.name = 'product_id[' + index + ']';
              const pname = row.querySelector('.product-name'); if (pname) pname.name = 'product_name[' + index + ']';
              const brand = row.querySelector('.brand'); if (brand) brand.name = 'brand[' + index + ']';
              const qty = row.querySelector('.quantity'); if (qty) qty.name = 'quantity[' + index + ']';
              const ppp = row.querySelector('.ppp'); if (ppp) ppp.name = 'ppp[' + index + ']';
              const sp = row.querySelector('.selling-price'); if (sp) sp.name = 'selling_price[' + index + ']';
            });
          }

          function updateRemoveButtonsState() {
            const rows = document.querySelectorAll('.product-row');
            const removeButtons = document.querySelectorAll('.remove-row');
            removeButtons.forEach(btn => btn.style.display = 'inline-block');
            if (rows.length === 1) {
              // hide the remove button when only one row remains
              const btn = document.querySelector('.remove-row');
              if (btn) btn.style.display = 'none';
            }
          }
        </script>



        <div class="settingSidebar">
          <a href="javascript:void(0)" class="settingPanelToggle"> <i class="fa fa-spin fa-cog"></i>
          </a>
          <div class="settingSidebar-body ps-container ps-theme-default">
            <div class=" fade show active">
              <div class="setting-panel-header">Setting Panel
              </div>
              <div class="p-15 border-bottom">
                <h6 class="font-medium m-b-10">Select Layout</h6>
                <div class="selectgroup layout-color w-50">
                  <label class="selectgroup-item">
                    <input type="radio" name="value" value="1" class="selectgroup-input-radio select-layout" checked>
                    <span class="selectgroup-button">Light</span>
                  </label>
                  <label class="selectgroup-item">
                    <input type="radio" name="value" value="2" class="selectgroup-input-radio select-layout">
                    <span class="selectgroup-button">Dark</span>
                  </label>
                </div>
              </div>
              <div class="p-15 border-bottom">
                <h6 class="font-medium m-b-10">Sidebar Color</h6>
                <div class="selectgroup selectgroup-pills sidebar-color">
                  <label class="selectgroup-item">
                    <input type="radio" name="icon-input" value="1" class="selectgroup-input select-sidebar">
                    <span class="selectgroup-button selectgroup-button-icon" data-toggle="tooltip"
                      data-original-title="Light Sidebar"><i class="fas fa-sun"></i></span>
                  </label>
                  <label class="selectgroup-item">
                    <input type="radio" name="icon-input" value="2" class="selectgroup-input select-sidebar" checked>
                    <span class="selectgroup-button selectgroup-button-icon" data-toggle="tooltip"
                      data-original-title="Dark Sidebar"><i class="fas fa-moon"></i></span>
                  </label>
                </div>
              </div>
              <div class="p-15 border-bottom">
                <h6 class="font-medium m-b-10">Color Theme</h6>
                <div class="theme-setting-options">
                  <ul class="choose-theme list-unstyled mb-0">
                    <li title="white" class="active">
                      <div class="white"></div>
                    </li>
                    <li title="cyan">
                      <div class="cyan"></div>
                    </li>
                    <li title="black">
                      <div class="black"></div>
                    </li>
                    <li title="purple">
                      <div class="purple"></div>
                    </li>
                    <li title="orange">
                      <div class="orange"></div>
                    </li>
                    <li title="green">
                      <div class="green"></div>
                    </li>
                    <li title="red">
                      <div class="red"></div>
                    </li>
                  </ul>
                </div>
              </div>
              <div class="p-15 border-bottom">
                <div class="theme-setting-options">
                  <label class="m-b-0">
                    <input type="checkbox" name="custom-switch-checkbox" class="custom-switch-input"
                      id="mini_sidebar_setting">
                    <span class="custom-switch-indicator"></span>
                    <span class="control-label p-l-10">Mini Sidebar</span>
                  </label>
                </div>
              </div>
              <div class="p-15 border-bottom">
                <div class="theme-setting-options">
                  <label class="m-b-0">
                    <input type="checkbox" name="custom-switch-checkbox" class="custom-switch-input"
                      id="sticky_header_setting">
                    <span class="custom-switch-indicator"></span>
                    <span class="control-label p-l-10">Sticky Header</span>
                  </label>
                </div>
              </div>
              <div class="mt-4 mb-4 p-3 align-center rt-sidebar-last-ele">
                <a href="#" class="btn btn-icon icon-left btn-primary btn-restore-theme">
                  <i class="fas fa-undo"></i> Restore Default
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
      <footer class="main-footer">
        <div class="footer-left">
          <a href="templateshub.net">Inventory Hub</a></a>
        </div>
        <div class="footer-right">
        </div>
      </footer>
    </div>
  </div>
  <!-- General JS Scripts -->
  <script src="../../assets/js/app.min.js"></script>
  <!-- JS Libraies -->
  <script src="../../assets/bundles/apexcharts/apexcharts.min.js"></script>
  <!-- Page Specific JS File -->
  <script src="../../assets/js/page/index.js"></script>
  <script src="../../assets/bundles/datatables/datatables.min.js"></script>
  <script src="../../assets/bundles/datatables/DataTables-1.10.16/js/dataTables.bootstrap4.min.js"></script>
  <script src="../../assets/bundles/datatables/export-tables/dataTables.buttons.min.js"></script>
  <script src="../../assets/bundles/datatables/export-tables/buttons.flash.min.js"></script>
  <script src="../../assets/bundles/datatables/export-tables/jszip.min.js"></script>
  <script src="../../assets/bundles/datatables/export-tables/pdfmake.min.js"></script>
  <script src="../../assets/bundles/datatables/export-tables/vfs_fonts.js"></script>
  <script src="../../assets/bundles/datatables/export-tables/buttons.print.min.js"></script>
  <script src="../../assets/js/page/datatables.js"></script>
  <!-- Template JS File -->
  <script src="../../assets/js/scripts.js"></script>
  <!-- Custom JS File -->
  <script src="../../assets/js/custom.js"></script>
</body>


<!-- index.html  21 Nov 2019 03:47:04 GMT -->

</html>