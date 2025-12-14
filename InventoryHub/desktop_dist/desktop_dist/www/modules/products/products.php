<?php
include("../../db/DB.php");
session_start();

if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
  header("Location: ../../auth/login.php");
  exit;
}

$auth->Check_vl();

// Handle product addition AJAX request
if (isset($_POST["Btnsubbmit"])) {
  // Ensure we have an output buffer so we can clean any accidental output
  if (function_exists('ob_get_level') && ob_get_level() == 0) {
    ob_start();
  } else {
    // clean current buffer if exists
    if (function_exists('ob_clean'))
      ob_clean();
  }

  $productname = trim($_POST["product_name"] ?? '');
  $category = trim($_POST["category"] ?? '');
  $brand = trim($_POST['brand'] ?? '');
  $stock = (int) ($_POST["stock"] ?? 0);
  $unit = trim($_POST["unit"] ?? '');
  $status = trim($_POST["status"] ?? 'Active');
  $purchaseprice = (float) ($_POST["purchase_price"] ?? 0);
  $sellprice = (float) ($_POST["sell_price"] ?? 0);
  $profit = (float) ($_POST["profit"] ?? 0);
  $expirydate = !empty($_POST["expiry_date"]) ? trim($_POST["expiry_date"]) : null;
  $warrenty = trim($_POST["warrenty"] ?? '');
  $supplier = trim($_POST["supplier"] ?? '');

  // Log the received data
  error_log("Product Form Data: " . json_encode([
    'productname' => $productname,
    'category' => $category,
    'brand' => $brand,
    'stock' => $stock,
    'unit' => $unit,
    'status' => $status,
    'purchaseprice' => $purchaseprice,
    'sellprice' => $sellprice,
    'profit' => $profit,
    'expirydate' => $expirydate,
    'warrenty' => $warrenty,
    'supplier' => $supplier
  ]));

  // Validate required fields
  $errors = [];
  if (empty($productname))
    $errors[] = 'Product name is required';
  if (empty($category))
    $errors[] = 'Category is required';
  if (empty($unit))
    $errors[] = 'Unit is required';
  if (empty($status))
    $errors[] = 'Status is required';
  if ($purchaseprice <= 0)
    $errors[] = 'Purchase price must be greater than 0';
  if ($sellprice <= 0)
    $errors[] = 'Sell price must be greater than 0';
  if (empty($supplier))
    $errors[] = 'Supplier is required';

  if (!empty($errors)) {
    header('Content-Type: application/json');
    echo json_encode(array('success' => false, 'message' => implode(', ', $errors)));
    error_log("Validation errors: " . implode(', ', $errors));
    exit;
  }

  $result = $auth->add_product($productname, $category, $brand, $stock, $unit, $status, $purchaseprice, $sellprice, $profit, $expirydate, $supplier, $warrenty);

  // Log the result
  error_log("Add Product Result: " . json_encode($result));

  // Clear any buffered output and return JSON response for AJAX
  if (function_exists('ob_get_level') && ob_get_level() > 0)
    ob_clean();
  header('Content-Type: application/json');
  echo json_encode($result);
  if (function_exists('ob_get_level') && ob_get_level() > 0)
    ob_end_flush();
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">


<!-- index.html  21 Nov 2019 03:44:50 GMT -->

<head>
  <meta charset="UTF-8">
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" name="viewport">
  <title>Product</title>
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
      <!-- nav bar -->
      <?php include("../../include/navbar.php") ?>

      <!-- Sidebar -->
      <div class="main-sidebar sidebar-style-2">
        <aside id="sidebar-wrapper">
          <?php include("../../include/sidebar.php") ?>
        </aside>
      </div>

      <!-- Main Content -->
      <div class="main-content">
        <section class="section">
          <div class="section-body">
            <div class="card">
              <div class="card-header d-flex justify-content-between align-items-center">
                <h4>Available Products</h4>
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#AddProductModal">
                  Add New Product
                </button>
              </div>
              <div class="card-body">
                <div class="table-responsive">
                  <div id="productTable">
                    <table class="table table-striped table-hover" id="tableExport">
                      <thead class="thead-dark">
                        <tr>
                          <th>#</th>
                          <th>Product Name</th>
                          <th>Brand</th>
                          <th>Category</th>
                          <th>Stock</th>
                          <th>Unit</th>
                          <th>Purchase Price</th>
                          <th>Sell Price</th>
                          <th>Profit</th>
                          <th>Warranty</th>
                          <th>Status</th>
                          <th>Expiry Date</th>
                          <th>Supplier ID</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody id="productData">
                        <?php
                        if (!isset($_GET['ajax'])) {
                          $auth->display_products('full');
                        }
                        ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>
      </div>

      <!-- Modal with form -->
      <!-- AddProductModal Modal -->
      <div class="modal fade" id="AddProductModal" tabindex="-1" role="dialog" aria-labelledby="editFormModal"
        aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document"> <!-- Large modal -->
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">Edit Product</h5>
              <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
              <?php $suppliers = $auth->fetch_supplier_id_name();
              $categorys = $auth->fetch_category_names();
              ?>
              <form id="addProductForm" action="" method="POST">
                <div class="form-row">
                  <div class="form-group col-md-6">
                    <label>Product Name</label>
                    <input type="text" class="form-control" name="product_name" id="product_name" required>
                  </div>
                  <div class="form-group col-md-6">
                    <label>Category</label>
                    <select class="form-control" name="category" id="category" required>
                      <option value="" disabled selected>Select Category</option>
                      <?php foreach ($categorys as $category): ?>
                        <option value="<?php echo $category['name'] ?>"><?php echo $category['name']; ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-md-6 form-group">
                    <label for="">Brand</label>
                    <input type="text" name="brand" id="brand" class="form-control">
                  </div>
                </div>

                <div class="form-row">
                  <div class="form-group col-md-4">
                    <label>Stock</label>
                    <input type="number" class="form-control" name="stock" id="stock" required>
                  </div>
                  <div class="form-group col-md-4">
                    <label>Unit</label>
                    <input type="text" class="form-control" name="unit" id="unit" required>
                  </div>
                  <div class="form-group col-md-4">
                    <label>Status</label>
                    <select class="form-control" name="status" id="status" required>
                      <option value="Active">Active</option>
                      <option value="Inactive">Inactive</option>
                    </select>
                  </div>
                </div>

                <div class="form-row">
                  <div class="form-group col-md-6">
                    <label>Purchase Price</label>
                    <input type="number" step="0.01" class="form-control" name="purchase_price" id="purchase_price"
                      required>
                  </div>
                  <div class="form-group col-md-6">
                    <label>Sell Price</label>
                    <input type="number" step="0.01" class="form-control" name="sell_price" id="sell_price" required>
                  </div>
                </div>

                <div class="form-row">
                  <div class="form-group col-md-6">
                    <label>Profit</label>
                    <input type="number" step="0.01" class="form-control" name="profit" id="profit" readonly>
                  </div>
                  <div class="form-group col-md-6">
                    <label>Expiry Date</label>
                    <input type="date" class="form-control" name="expiry_date" id="expiry_date">
                  </div>
                </div>
                <div class="row">
                  <div class="form-group col-md-6">
                    <label>Warrenty</label>
                    <textarea class="form-control" placeholder="Add Warenty if Applicable" name="warrenty" id="warrenty"
                      rows="" cols=""></textarea>
                  </div>
                </div>
                <div class="form-group">
                  <label>Supplier</label>
                  <select class="form-control" name="supplier" id="supplier" required>
                    <option value="" disabled selected>Select Supplier</option>
                    <?php foreach ($suppliers as $supplier): ?>
                      <option value="<?php echo $supplier['id']; ?>">
                        <?php echo $supplier['id']; ?>-<?php echo $supplier['name']; ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>



                <input type="submit" class="btn btn-primary mt-3" value="Add Product" name="Btnsubbmit">
              </form>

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

  // AJAX form submission for adding products
  document.getElementById('addProductForm').addEventListener('submit', function (e) {
    e.preventDefault();

    const formData = new FormData(this);
    formData.append('Btnsubbmit', '1');

    console.log('Form submitted with data:');
    for (let [key, value] of formData.entries()) {
      console.log(`${key}: ${value}`);
    }

    fetch('products.php', {
      method: 'POST',
      credentials: 'same-origin',
      body: formData
    })
      .then(response => {
        console.log('Response status:', response.status);
        return response.json();
      })
      .then(data => {
        console.log('Response data:', data);
        console.log('Response JSON string:', JSON.stringify(data));
        if (data.success) {
          alert(data.message);

          // Reset the form
          document.getElementById('addProductForm').reset();

          // Close the modal
          $('#AddProductModal').modal('hide');

          // Refresh the products table after a short delay
          setTimeout(() => {
            location.reload();
          }, 500);
        } else {
          console.error('Error returned from server:', data);
          alert('Error: ' + (data.message || JSON.stringify(data)));
        }
      })
      .catch(error => {
        console.error('Fetch error:', error);
        alert('Error adding product. Check console for details.');
      });
  });
</script>



<!-- index.html  21 Nov 2019 03:47:04 GMT -->

</html>