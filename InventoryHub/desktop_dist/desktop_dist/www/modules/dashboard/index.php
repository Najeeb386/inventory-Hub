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

          <!-- Top Stats Cards -->
          <div class="row">
            <?php $auth->count_sales_today(); ?>
            <?php $auth->count_monthly_sales(); ?>
            <?php $auth->getCurrentMonthRevenue(); ?>
            <?php $auth->product_count(); ?>
          </div>

          <div class="row">
            <div class="col-12">
              <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                  <h4>Low Stocks</h4>

                </div>
                <div class="card-body">
                  <div class="table-responsive">
                    <table class="table table-striped" id="table-1">
                      <thead class="thead-dark">
                        <tr>
                          <th>#</th>
                          <th>Product Name</th>
                          <th>Stock</th>
                          <th>Unit</th>
                          <th>Status</th>
                          <th>Expiry Date</th>
                          <th>Supplier ID</th>
                        </tr>
                      </thead>
                      <tbody>
                        <!-- Example row -->
                        <?php $auth->low_stock_display() ?>
                      </tbody>

                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
              <!-- Sales with Payment Due Dates -->
              <div class="row">
                <div class="col-12">
                  <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                      <h4>Sales - Payment Due Dates</h4>
                    </div>
                    <div class="card-body">
                      <?php
                        $from_date = $_GET['from_date'] ?? '';
                        $to_date = $_GET['to_date'] ?? '';
                      ?>
                      <form id="due-filter-form" method="get" class="form-inline mb-3">
                        <label class="mr-2">From:</label>
                        <input type="date" name="from_date" id="from_date" value="<?= htmlspecialchars($from_date) ?>" class="form-control mr-2" />
                        <label class="mr-2">To:</label>
                        <input type="date" name="to_date" id="to_date" value="<?= htmlspecialchars($to_date) ?>" class="form-control mr-2" />
                        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                        <a href="index.php" id="due-reset" class="btn btn-sm btn-secondary ml-2">Reset</a>
                      </form>
                      <div class="table-responsive">
                        <table class="table table-striped" id="due-sales-table">
                          <thead class="thead-dark">
                            <tr>
                              <th>#</th>
                              <th>Customer</th>
                              <th>Grand Total</th>
                              <th>Paid</th>
                              <th>Balance</th>
                              <th>Payment Due Date</th>
                              <th>Actions</th>
                            </tr>
                          </thead>
                          <tbody>
                                <?php $auth->display_sales_with_due_dates(10, $from_date ?: null, $to_date ?: null); ?>
                          </tbody>
                        </table>
                      </div>
                      <script>
                        (function(){
                          const form = document.getElementById('due-filter-form');
                          const tbody = document.querySelector('#due-sales-table tbody');
                          const reset = document.getElementById('due-reset');

                          form.addEventListener('submit', function (ev) {
                            ev.preventDefault();
                            const fd = new FormData(form);
                            const qs = new URLSearchParams(fd).toString();
                            fetch('due_sales_ajax.php?' + qs, { credentials: 'same-origin' })
                              .then(r => {
                                if (!r.ok) throw new Error('Network error');
                                return r.text();
                              })
                              .then(html => {
                                tbody.innerHTML = html;
                              })
                              .catch(err => {
                                console.error('Failed to load due-sales:', err);
                              });
                          });

                          // Reset link: clear fields and reload via AJAX
                          reset.addEventListener('click', function (ev) {
                            ev.preventDefault();
                            document.getElementById('from_date').value = '';
                            document.getElementById('to_date').value = '';
                            fetch('due_sales_ajax.php', { credentials: 'same-origin' })
                              .then(r => r.text())
                              .then(html => { tbody.innerHTML = html; })
                              .catch(err => console.error(err));
                          });
                        })();
                      </script>
                    </div>
                  </div>
                </div>
              </div>
          <div class="row">
            <div class="col-12 col-sm-12 col-md-6 col-lg-6">
              <div class="card">
                <div class="card-header">
                  <h4>Sales </h4>
                </div>
                <div class="card-body">
                  <div id="sales" class="chartsh"></div>
                </div>
              </div>
            </div>
            <script>
              fetch("get_monthly_sales_graph.php")
                .then(response => response.json())
                .then(data => {
                  const maxValue = Math.max(...data);
                  const yAxisMax = maxValue > 0 ? maxValue + 10 : 100; // Add 10% buffer or default to 100

                  var options = {
                    series: [{
                      name: 'Sales (%)',
                      data: data
                    }],
                    chart: {
                      height: 350,
                      type: 'bar'
                    },
                    plotOptions: {
                      bar: {
                        borderRadius: 10,
                        dataLabels: {
                          position: 'top', // top, center, bottom
                        },
                      }
                    },
                    dataLabels: {
                      enabled: true,
                      formatter: function (val) {
                        return val.toFixed(1) + "%";
                      },
                      offsetY: -20,
                      style: {
                        fontSize: '12px',
                        colors: ["#304758"]
                      }
                    },
                    xaxis: {
                      categories: ["Jan", "Feb", "Mar", "Apr", "May", "Jun",
                        "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"],
                      position: 'top',
                      axisBorder: { show: false },
                      axisTicks: { show: false },
                      crosshairs: {
                        fill: {
                          type: 'gradient',
                          gradient: {
                            colorFrom: '#D8E3F0',
                            colorTo: '#BED1E6',
                            stops: [0, 100],
                            opacityFrom: 0.4,
                            opacityTo: 0.5,
                          }
                        }
                      },
                      tooltip: {
                        enabled: true,
                        formatter: function (val, opts) {
                          return `${val}: ${opts.w.globals.series[0][opts.dataPointIndex].toFixed(1)}%`;
                        }
                      }
                    },
                    yaxis: {
                      max: yAxisMax, // this prevents bars from touching the top
                      show: false,
                      labels: {
                        show: false,
                        formatter: function (val) {
                          return val.toFixed(1) + "%";
                        }
                      },
                      axisBorder: { show: false },
                      axisTicks: { show: false }
                    },
                    title: {
                      text: 'Monthly Sales (%)',
                      floating: true,
                      offsetY: 330,
                      align: 'center',
                      style: {
                        color: '#444'
                      }
                    }
                  };

                  var chart = new ApexCharts(document.querySelector("#sales"), options);
                  chart.render();
                })
                .catch(error => console.error("Chart load failed:", error));
            </script>



            <div class="col-12 col-sm-12 col-md-6 col-lg-6">
              <div class="card">
                <div class="card-header">
                  <h4>Returns</h4>
                </div>
                <div class="card-body">
                  <div id="returns" class="chartsh"></div>
                </div>
              </div>
            </div>

            <script>
              fetch("get_monthly_returns_graph.php")
                .then(response => response.json())
                .then(data => {
                  const maxValue = Math.max(...data);
                  const yAxisMax = maxValue >= 100 ? 110 : Math.ceil(maxValue + 10); // Add buffer above 100%

                  var options = {
                    series: [{
                      name: 'Returns (%)',
                      data: data
                    }],
                    chart: {
                      height: 350,
                      type: 'bar'
                    },
                    plotOptions: {
                      bar: {
                        borderRadius: 6,
                        columnWidth: '50%',
                        dataLabels: {
                          position: 'top'
                        }
                      }
                    },
                    dataLabels: {
                      enabled: true,
                      formatter: function (val) {
                        return val.toFixed(1) + "%";
                      },
                      offsetY: -18,
                      style: {
                        fontSize: '12px',
                        colors: ["#000"]
                      }
                    },
                    xaxis: {
                      categories: ["Jan", "Feb", "Mar", "Apr", "May", "Jun",
                        "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"],
                      position: 'bottom',
                      axisBorder: { show: false },
                      axisTicks: { show: false },
                      tooltip: {
                        enabled: true,
                        formatter: function (val, opts) {
                          return `${val}: ${opts.w.globals.series[0][opts.dataPointIndex].toFixed(1)}%`;
                        }
                      }
                    },
                    yaxis: {
                      max: yAxisMax,
                      show: false
                    },
                    grid: {
                      yaxis: { lines: { show: false } },
                      xaxis: { lines: { show: false } }
                    },
                    title: {
                      text: 'Monthly Returns (%)',
                      floating: false,
                      align: 'center',
                      position: 'bottom',
                      style: {
                        color: '#333',
                        fontSize: '16px',
                        fontWeight: 'bold'
                      }
                    }
                  };

                  var chart = new ApexCharts(document.querySelector("#returns"), options);
                  chart.render();
                })
                .catch(error => console.error("Chart load failed:", error));
            </script>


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