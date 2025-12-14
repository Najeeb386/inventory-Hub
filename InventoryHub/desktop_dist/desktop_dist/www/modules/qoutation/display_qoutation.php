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
  <title>Qoutation</title>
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
      <div class="navbar-bg"></div>
      <!-- nav bar -->
      <?php include("../../include/navbar.php") ?>
      <div class="main-sidebar sidebar-style-2">
        <aside id="sidebar-wrapper">
          <?php include("../../include/sidebar.php") ?>
        </aside>
      </div>
      <!-- Main Content -->
      <div class="main-content">
        <section class="section">
          <div class="section-body">
            <div class="row">
              <div class="col-12">
                <div class="card">
                  <div class="card-header d-flex justify-content-between align-items-center">
                    <h4>Quotations</h4>
                    <button onclick="window.location.assign('./qoutation.php')" type="button" class="btn btn-primary">
                      Make Quotation
                    </button>
                  </div>
                  <div class="card-body">
                    <div class="table-responsive">
                      <table class="table table-striped table-hover" id="tableExport">
                        <thead>
                          <tr>
                            <th>Quote No.</th>
                            <th>Customer</th>
                            <th>Phone</th>
                            <th>Date</th>
                            <th>Total Amount</th>
                            <th>Paid</th>
                            <th>Balance</th>
                            <th>Action</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php
                          try {
                            $stmt = $DB_con->prepare("SELECT q.*, s.name AS customer_name, s.contact_no AS customer_phone FROM quotations q LEFT JOIN suppliers s ON q.customer_id = s.id ORDER BY q.created_at DESC");
                            $stmt->execute();
                            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                              $qid = (int) $row['id'];
                              $cust = htmlspecialchars($row['customer_name'] ?? ($row['customer_name'] ?? 'Walk-in'));
                              $phone = htmlspecialchars($row['customer_phone'] ?? ($row['phone_no'] ?? ''));
                              $date = htmlspecialchars(date('d M Y', strtotime($row['created_at'] ?? $row['created_at'])));
                              $total = number_format((float) ($row['total_amount'] ?? $row['grand_total'] ?? 0), 2);
                              $paid = number_format((float) ($row['paid_amount'] ?? 0), 2);
                              $balance = number_format((float) ($row['balance'] ?? 0), 2);
                              echo "<tr>\n";
                              echo "<td>Q-{$qid}</td>\n";
                              echo "<td>{$cust}</td>\n";
                              echo "<td>{$phone}</td>\n";
                              echo "<td>{$date}</td>\n";
                              echo "<td>{$total}</td>\n";
                              echo "<td>{$paid}</td>\n";
                              echo "<td>{$balance}</td>\n";
                              echo "<td class='text-center'><a href='./quotation_print_format.php?id={$qid}' class='btn btn-info btn-sm' target='_blank'>Print</a></td>\n";
                              echo "</tr>\n";
                            }
                          } catch (PDOException $e) {
                            echo "<tr><td colspan='8'>No quotations found or table missing.</td></tr>";
                          }
                          ?>
                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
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