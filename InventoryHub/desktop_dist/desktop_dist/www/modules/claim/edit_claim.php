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

<head>
  <meta charset="UTF-8">
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" name="viewport">
  <title>Dashboard - Admin</title>
  <!-- General CSS Files -->
  <link rel="stylesheet" href="../../assets/css/app.min.css">
  <!-- Template CSS -->
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="../../assets/css/components.css">
  <!-- Custom style CSS -->
  <link rel="stylesheet" href="/assets/css/custom.css">
</head>

<body>
  <div class="loader"></div>
  <div id="app">
    <div class="main-wrapper main-wrapper-1">
     
      <?php
            // Edit claim page
            $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
            if ($id <= 0) {
              echo "<div class='alert alert-danger'>Invalid claim id.</div>";
            } else {
              try {
                $stmt = $DB_con->prepare("SELECT * FROM claims WHERE id = ? LIMIT 1");
                $stmt->execute([$id]);
                $claim = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$claim) {
                  echo "<div class='alert alert-danger'>Claim not found.</div>";
                } else {
                  // fetch items
                  $stmtItems = $DB_con->prepare("SELECT * FROM claim_items WHERE claim_id = ? ORDER BY id ASC");
                  $stmtItems->execute([$id]);
                  $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
                  ?>

                  <div class="section-body">
                    <h3 class="mb-4">Edit Claim #<?php echo $claim['id']; ?></h3>

                    <div class="card">
                      <div class="card-body">
                        <form id="editClaimForm">
                          <input type="hidden" name="id" value="<?php echo $claim['id']; ?>">

                          <div class="form-row">
                            <div class="form-group col-md-4">
                              <label>Customer Name</label>
                              <input type="text" class="form-control" name="customer_name" required value="<?php echo htmlspecialchars($claim['customer_name']); ?>">
                            </div>
                            <div class="form-group col-md-4">
                              <label>Brand / Company</label>
                              <input type="text" class="form-control" name="brand" required value="<?php echo htmlspecialchars($claim['brand']); ?>">
                            </div>
                            <div class="form-group col-md-4">
                              <label>Claim Date</label>
                              <input type="date" class="form-control" name="claim_date" required value="<?php echo htmlspecialchars($claim['claim_date']); ?>">
                            </div>
                          </div>

                          <div class="form-row">
                            <div class="form-group col-md-4">
                              <label>Invoice Number (Optional)</label>
                              <input type="text" class="form-control" name="invoice_no" value="<?php echo htmlspecialchars($claim['invoice_no']); ?>">
                            </div>
                            <div class="form-group col-md-4">
                              <label>Code</label>
                              <input type="text" class="form-control" name="code" required value="<?php echo htmlspecialchars($claim['code'] ?? ''); ?>">
                            </div>
                            <div class="form-group col-md-4">
                              <label>Status</label>
                              <select class="form-control" name="status" required>
                                <option value="claimed" <?php echo (($claim['status'] ?? '') === 'claimed') ? 'selected' : ''; ?>>Claimed</option>
                                <option value="received" <?php echo (($claim['status'] ?? '') === 'received') ? 'selected' : ''; ?>>Received</option>
                              </select>
                            </div>
                          </div>

                          <hr>
                          <h6>Products</h6>
                          <div class="table-responsive">
                            <table class="table table-bordered" id="productTable">
                              <thead>
                                <tr>
                                  <th style="width:65%">Product Name</th>
                                  <th style="width:20%">Quantity</th>
                                  <th style="width:15%">Action</th>
                                </tr>
                              </thead>
                              <tbody id="productTableBody">
                                <?php
                                if (!empty($items)) {
                                  $idx = 0;
                                  foreach ($items as $it) {
                                    ?>
                                    <tr>
                                      <td><input type="text" class="form-control" name="products[<?php echo $idx; ?>][name]" required value="<?php echo htmlspecialchars($it['product_name']); ?>"></td>
                                      <td><input type="number" class="form-control" name="products[<?php echo $idx; ?>][qty]" value="<?php echo intval($it['quantity']); ?>" min="1" required></td>
                                      <td class="text-center align-middle"><button type="button" class="btn btn-danger btn-sm remove-row">X</button></td>
                                    </tr>
                                    <?php
                                    $idx++;
                                  }
                                } else {
                                  ?>
                                  <tr>
                                    <td><input type="text" class="form-control" name="products[0][name]" required placeholder="Product Name"></td>
                                    <td><input type="number" class="form-control" name="products[0][qty]" value="1" min="1" required></td>
                                    <td class="text-center align-middle"><button type="button" class="btn btn-danger btn-sm remove-row">X</button></td>
                                  </tr>
                                  <?php
                                }
                                ?>
                              </tbody>
                            </table>
                          </div>
                          <button type="button" class="btn btn-secondary btn-sm" id="addRow">+ Add Product</button>

                          <div class="mt-4 text-right">
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                            <a href="claim.php" class="btn btn-light">Back</a>
                          </div>
                        </form>
                      </div>
                    </div>

                  </div>

                  <script>
                    (function () {
                      let rowCount = <?php echo isset($idx) ? $idx : 1; ?>;
                      document.getElementById('addRow').addEventListener('click', function () {
                        const tbody = document.getElementById('productTableBody');
                        const tr = document.createElement('tr');
                        tr.innerHTML = `<td><input type="text" class="form-control" name="products[${rowCount}][name]" required placeholder="Product Name"></td>
                          <td><input type="number" class="form-control" name="products[${rowCount}][qty]" value="1" min="1" required></td>
                          <td><button type="button" class="btn btn-danger btn-sm remove-row">X</button></td>`;
                        tbody.appendChild(tr);
                        rowCount++;
                      });

                      document.addEventListener('click', function (e) {
                        if (e.target && e.target.classList.contains('remove-row')) {
                          const tbody = document.getElementById('productTableBody');
                          if (tbody.querySelectorAll('tr').length > 1) {
                            e.target.closest('tr').remove();
                          } else {
                            alert('At least one product is required.');
                          }
                        }
                      });

                      document.getElementById('editClaimForm').addEventListener('submit', function (e) {
                        e.preventDefault();
                        const form = this;
                        const data = new FormData(form);
                        fetch('claim_update_ajax.php', {
                          method: 'POST',
                          credentials: 'same-origin',
                          body: data
                        }).then(r => r.json()).then(resp => {
                          if (resp.success) {
                            alert('Claim updated successfully');
                            window.location.href = 'claim.php';
                          } else {
                            alert('Error: ' + (resp.message || 'Unknown'));
                          }
                        }).catch(err => {
                          alert('Request failed');
                        });
                      });
                    })();
                  </script>

                  <?php
                }
              } catch (Exception $e) {
                echo "<div class='alert alert-danger'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
              }
            }
            ?>
            
        </section>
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
          <a href="#">Powered By : Inventory Hub </a></a>
        </div>
        <div class="footer-right">
          <a href="">For Contact : +92327-2352752</a>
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