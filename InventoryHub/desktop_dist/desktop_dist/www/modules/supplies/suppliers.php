<?php
include("../../db/DB.php");
session_start();

if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
  header("Location: ../../auth/login.php");
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">


<!-- index.html  21 Nov 2019 03:44:50 GMT -->

<head>
  <meta charset="UTF-8">
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" name="viewport">
  <title>Suppliers</title>
  <!-- General CSS Files -->
  <link rel="stylesheet" href="../../assets/css/app.min.css">
  <!-- Template CSS -->
  <link rel="stylesheet" href="../../assets/bundles/datatables/datatables.min.css">
  <link rel="stylesheet" href="../../assets/bundles/datatables/DataTables-1.10.16/css/dataTables.bootstrap4.min.css">

  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="../../assets/css/components.css">
  <!-- Custom style CSS -->
  <link rel="stylesheet" href="/assets/css/custom.css">
  <link rel='shortcut icon' type='image/x-icon' href='../../assets/img/favicon.ico' />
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
                    <h4>Available Accounts</h4>
                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#AddSupplierModal">
                      Create Account
                    </button>
                  </div>
                  <div class="card-body">
                    <div class="table-responsive">
                      <table class="table table-striped" id="table-1">
                        <thead class="thead-dark">
                          <tr>
                            <th>#</th>
                            <th>Account Name</th>
                            <th>Contact number</th>
                            <th>Email</th>
                            <th>Address</th>
                            <th>Account type</th>
                            <th>Status</th>
                            <th>Action</th>
                            <th>Ledgre</th>
                          </tr>
                        </thead>
                        <tbody>
                          <!-- Example row -->
                          <?php $auth->dispaly_supplier() ?>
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
        <!-- AddProductModal Modal -->
        <div class="modal fade" id="AddSupplierModal" tabindex="-1" role="dialog" aria-labelledby="AddSupplierModalLabel"
          aria-hidden="true">
          <div class="modal-dialog" role="document"> <!-- Medium modal -->
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title" id="AddSupplierModalLabel">Add Supplier</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span>&times;</span>
                </button>
              </div>

              <div class="modal-body">

                <form method="POST" id="supplierForm">
                  <div class="form-group">supplier.
                    <label>Supplier Name</label>
                    <input type="text" class="form-control" name="name" required>
                  </div>

                  <div class="form-group">
                    <label>Contact Number</label>
                    <input type="text" class="form-control" name="phone" required>
                  </div>

                  <div class="form-group">
                    <label>Email</label>
                    <input type="email" class="form-control" name="email">
                  </div>

                  <div class="form-group">
                    <label>Address</label>
                    <textarea class="form-control" name="address" rows="3"></textarea>
                  </div>
                  <div class="form-group">
                    <label>Account Type</label>
                    <select class="form-control" name="type">
                      <option value="Distributer" selected>Distributer</option>
                      <option value="Supplier">Supplier</option>
                      <option value="company">Company</option>
                      <option value="Customer">Customer</option>
                    </select>
                  </div>
                  <!-- Optional status (can also be handled via backend default) -->
                  <div class="form-group">
                    <label>Status</label>
                    <select class="form-control" name="status">
                      <option value="Active" selected>Active</option>
                      <option value="Inactive">Inactive</option>
                    </select>
                  </div>

                  <input name="Btnsubmit" value="Save" type="submit" class="btn btn-primary">
                </form>
                <?php
                if (isset($_POST["Btnsubmit"])) {
                  $name = $_POST["name"];
                  $phone = $_POST["phone"];
                  $email = $_POST["email"];
                  $status = $_POST["status"];
                  $address = $_POST["address"];
                  $type = $_POST['type'];
                  $auth->add_supplier($name, $phone, $email, $address, $type, $status);
                }
                ?>
              </div>
            </div>
          </div>
        </div>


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
          <a href="templateshub.net">Powered by : Inventory Hub</a></a>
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
<script>
  // Auto-fill the Edit Modal with row data
  document.querySelectorAll('.edit-btn').forEach(button => {
    button.addEventListener('click', () => {
      document.getElementById('edit_product_name').value = button.getAttribute('data-product_name');
      document.getElementById('edit_category').value = button.getAttribute('data-category');
      document.getElementById('edit_stock').value = button.getAttribute('data-stock');
      document.getElementById('edit_unit').value = button.getAttribute('data-unit');
      document.getElementById('edit_purchase_price').value = button.getAttribute('data-purchase_price');
      document.getElementById('edit_sell_price').value = button.getAttribute('data-sell_price');
      document.getElementById('edit_profit').value = button.getAttribute('data-profit');
      document.getElementById('edit_status').value = button.getAttribute('data-status');
      document.getElementById('edit_expiry_date').value = button.getAttribute('data-expiry_date');
      document.getElementById('edit_supplier').value = button.getAttribute('data-supplier');
    });
  });

  // Auto-calculate profit in Add Modal
  const purchase = document.querySelector('input[name="purchase_price"]');
  const sell = document.querySelector('input[name="sell_price"]');
  const profit = document.querySelector('input[name="profit"]');

  function updateProfit() {
    const p = parseFloat(purchase.value) || 0;
    const s = parseFloat(sell.value) || 0;
    profit.value = (s - p).toFixed(2);
  }

  purchase.addEventListener('input', updateProfit);
  sell.addEventListener('input', updateProfit);
</script>


<!-- index.html  21 Nov 2019 03:47:04 GMT -->

</html>