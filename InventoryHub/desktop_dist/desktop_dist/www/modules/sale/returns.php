<?php
include("../../db/DB.php");
session_start();

if (
  (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') &&
  (!isset($_SESSION['Semail']) || $_SESSION['Srole'] != 'Cashier')
) {
  header("Location: ../../auth/login.php");
  exit;
}
?>

<?php
// Simple AJAX endpoint: ?action=fetch_sold&inv=...&pid=...
if (isset($_GET['action']) && $_GET['action'] === 'fetch_sold') {
  header('Content-Type: application/json');
  $inv = isset($_GET['inv']) ? (int) $_GET['inv'] : 0;
  $pid = isset($_GET['pid']) ? (int) $_GET['pid'] : 0;
  if ($inv <= 0 || $pid <= 0) {
    echo json_encode(['ok' => false, 'message' => 'Invalid parameters']);
    exit;
  }
  // Query sale_items for sold qty and price
  $stmt = $DB_con->prepare('SELECT quantity, price FROM sale_items WHERE sale_id = :sid AND product_id = :pid LIMIT 1');
  $stmt->execute([':sid' => $inv, ':pid' => $pid]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$row) {
    echo json_encode(['ok' => false, 'message' => 'Not found']);
  } else {
    echo json_encode(['ok' => true, 'quantity' => (int) $row['quantity'], 'price' => (float) $row['price']]);
  }
  exit;
}

?>

<!DOCTYPE html>
<html lang="en">


<!-- index.html  21 Nov 2019 03:44:50 GMT -->

<head>
  <meta charset="UTF-8">
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" name="viewport">
  <title>returns</title>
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
                    <h4>Available Returns</h4>
                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#AddPurchaseModal">
                      Apply Return
                    </button>
                  </div>
                  <div class="card-body">
                    <div class="table-responsive">
                      <table class="table table-striped" id="table-1">
                        <thead class="thead-dark">
                          <tr>
                            <th>#</th>
                            <th>INV No</th>
                            <th>Product Id</th>

                            <th>price</th>
                            <th>Quantity</th>
                            <th>Total Amount</th>
                            <th>Reason</th>
                            <th>Return Date</th>
                          </tr>
                        </thead>
                        <tbody>
                          <!-- Add dynamic rows here using PHP or JS -->
                          <?php $auth->display_returns() ?>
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

        <!-- New Purchase Modal -->
        <div class="modal fade" id="AddPurchaseModal" tabindex="-1" role="dialog" aria-labelledby="AddPurchaseModalLabel"
          aria-hidden="true">
          <div class="modal-dialog modal-xl" role="document"> <!-- XL for wider product table -->
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title">New Purchase</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span>&times;</span>
                </button>
              </div>

              <form id="" method="POST">
                <div class="modal-body">

                  <!-- Supplier & Date -->
                  <div class="form-row">
                    <div class="form-group col-md-6">
                      <label>Invoice Number</label>
                      <input type="number" placeholder="Enter Invoice Number Without INV-" name="INV_id"
                        class="form-control" required>
                    </div>
                    <div class="form-group col-md-6">
                      <label>Product Id</label>
                      <input type="number" placeholder="Enter Product Id Without P-" name="Product_id" class="form-control"
                        required>
                    </div>
                  </div>
                  <div class="form-row">
                    <div class="form-group col-md-6">
                      <label>Price</label>
                      <input type="number" name="price" class="form-control" required id="ppp">
                    </div>
                    <div class="form-group col-md-6">
                      <label>Quantity</label>
                      <input type="number" name="quantity" class="form-control" required id="quantity">
                    </div>
                  </div>
                  <div class="form-row">


                    <div class="form-group col-md-6">
                      <label>Total Amount</label>
                      <input type="number" name="total_amount" class="form-control" required id="total" readonly>
                    </div>
                    <div class="form-group col-md-6">
                      <label>Reason of Return</label>
                      <select class="form-control" name="Reason" required>
                        <option value="COM">Change of Mind</option>
                        <option value="DP">Defected Peice</option>
                      </select>
                    </div>
                  </div>
                  <!-- Payment & Delivery -->




                </div>
                <div class="modal-footer">
                  <input type="submit" value="Submit" name="BtnSubmit" class="btn btn-primary">
                  <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                </div>
              </form>
              <?php
              if (isset($_POST["BtnSubmit"])) {
                // Debugging line:
                echo "<script>console.log('Form submitted');</script>";

                $inv_id = $_POST["INV_id"];
                $product_id = $_POST["Product_id"];
                $quantity = $_POST["quantity"];
                $price = $_POST["price"];
                $total_amount = $_POST["total_amount"];
                $reason = $_POST["Reason"];
                $success = $auth->add_return($inv_id, $product_id, $price, $quantity, $total_amount, $reason);
                if ($success) {
                  // Redirect to the updated invoice so user can view/print it
                  echo "<script>window.location.href = './sale_print_format.php?id={$inv_id}';</script>";
                } else {
                  echo "<script>alert('Failed to apply return. Check server logs.');</script>";
                }
              }

              ?>

              <script>
                const qtyInput = document.getElementById('quantity');
                const pppInput = document.getElementById('ppp');
                const totalInput = document.getElementById('total');

                function calculateTotal() {
                  const qty = parseFloat(qtyInput.value) || 0;
                  const ppp = parseFloat(pppInput.value) || 0;
                  const total = qty * ppp;
                  totalInput.value = total.toFixed(2); // 2 decimal places
                }

                qtyInput.addEventListener('input', calculateTotal);
                pppInput.addEventListener('input', calculateTotal);
              </script>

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
          <a href="templateshub.net">Powered By :Inventory Hub</a></a>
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