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
  <title>Reports</title>
  <!-- General CSS Files -->
  <link rel="stylesheet" href="../../assets/css/app.min.css">
  <!-- Template CSS -->
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="../../assets/css/components.css">
  <!-- Custom style CSS -->
  <link rel="stylesheet" href="/assets/css/custom.css">
  <link rel='shortcut icon' type='image/x-icon' href='../../assets/img/favicon.ico' />
  <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
  <style>
    /* Small, focused styling improvements for Reports filter + cards */
    .pl-filter-card {
      border-radius: 12px;
      box-shadow: 0 6px 18px rgba(20,20,50,0.06);
      padding: 14px;
      margin-bottom: 18px;
    }
    #plFilterForm .form-control {
      min-width: 160px;
      margin-right: 8px;
    }
    @media (max-width: 767px) {
      #plFilterForm .form-control { min-width: 120px; margin-bottom:8px; }
    }
    /* Make P&L cards visually consistent */
    #plCardsRow .card { border-radius: 12px; box-shadow: 0 10px 24px rgba(30,30,60,0.06); }
    #plCardsRow .card .card-content h2 { font-weight: 700; }
    #plCardsRow .card .card-content small { display:block; margin-bottom:6px; }
    /* Align banner images */
    #plCardsRow .banner-img img { max-height:70px; }
  </style>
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
        

          <!-- P&L Filter Form -->
           <h3>Profit & Loss Summary</h3>
          <div class="card mt-3">
            <div class="card-body">
              <form id="plFilterForm" method="GET" class="form-inline">
                <label class="mr-2">Range:</label>
                <select id="rangeType" name="range" class="form-control mr-2">
                  <option value="this_day">Today</option>
                  <option value="this_week">This Week</option>
                  <option value="this_month">This Month</option>
                  <option value="this_year">This Year</option>
                  <option value="custom">Custom</option>
                </select>

                <label class="mr-2">Start</label>
                <input type="date" id="start_date" name="start_date" class="form-control mr-2">

                <label class="mr-2">End</label>
                <input type="date" id="end_date" name="end_date" class="form-control mr-2">

                <button type="submit" class="btn btn-primary">Apply</button>
              </form>
            </div>
          </div>

          <div class="row mt-3" id="plCardsRow">
          <?php
          // Determine start/end dates from GET (basic validation) for initial load
          $start_date = null;
          $end_date = null;
          if (!empty($_GET['start_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['start_date'])) {
            $start_date = $_GET['start_date'];
          }
          if (!empty($_GET['end_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['end_date'])) {
            $end_date = $_GET['end_date'];
          }

          // Render initial P&L (will be replaced by AJAX on filter submit)
          $auth->profit_and_loss_summary($start_date, $end_date);
          ?>
          </div>
       
         <h3>Products Reports</h3>
          <div class="row ">
            
            <?php $auth->product_count() ?>
            <?php $auth->product_count_Stocked() ?>
           <?php $auth->product_count_damaged() ?>
          </div>
          <h3>Sales Reports</h3>
         
          <div class="row">
          <?php
          $auth->count_sales_today();
          ?>
          <?php 
          $auth->count_monthly_sales(); 
          $auth->getCurrentMonthRevenue();
          ?>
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
          <a href="templateshub.net">Inventory Hub</a></a>
        </div>
        <div class="footer-right">
          <p>For Contact : 03272352752</p>
        </div>
      </footer>
    </div>
  </div>
  <!-- General JS Scripts -->
  <script src="../../assets/js/app.min.js"></script>

 
  <script src="../../../assets/bundles/apexcharts/apexcharts.min.js"></script>
 
  <script src="../../assets/js/page/index.js"></script>
  <script>
    // Auto-fill date inputs for quick presets
    (function () {
      function formatDate(d) {
        const mm = String(d.getMonth() + 1).padStart(2, '0');
        const dd = String(d.getDate()).padStart(2, '0');
        return d.getFullYear() + '-' + mm + '-' + dd;
      }

      const rangeSelect = document.getElementById('rangeType');
      const startInput = document.getElementById('start_date');
      const endInput = document.getElementById('end_date');

      function applyRange(type) {
        const today = new Date();
        let start = null;
        let end = null;
        if (type === 'this_day') {
          start = new Date(today);
          end = new Date(today);
        } else if (type === 'this_week') {
          // ISO week: Monday -> Sunday
          const day = today.getDay(); // 0 Sun .. 6 Sat
          const diffToMonday = ((day + 6) % 7); // 0 -> Monday offset
          start = new Date(today);
          start.setDate(today.getDate() - diffToMonday);
          end = new Date(start);
          end.setDate(start.getDate() + 6);
        } else if (type === 'this_month') {
          start = new Date(today.getFullYear(), today.getMonth(), 1);
          end = new Date(today.getFullYear(), today.getMonth() + 1, 0);
        } else if (type === 'this_year') {
          start = new Date(today.getFullYear(), 0, 1);
          end = new Date(today.getFullYear(), 11, 31);
        }

        if (start && end) {
          startInput.value = formatDate(start);
          endInput.value = formatDate(end);
        }
      }

      if (rangeSelect && startInput && endInput) {
        // If page loaded with GET values, preserve them
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('start_date')) startInput.value = urlParams.get('start_date');
        if (urlParams.has('end_date')) endInput.value = urlParams.get('end_date');

        rangeSelect.addEventListener('change', function (e) {
          if (e.target.value === 'custom') {
            // leave custom - don't overwrite
            return;
          }
          applyRange(e.target.value);
        });

        // Set default preset to this_month on initial load only if no explicit dates
        if (!startInput.value && !endInput.value) {
          rangeSelect.value = 'this_month';
          applyRange('this_month');
        }
      }

      // Intercept the filter form and load P&L via AJAX
      document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('plFilterForm');
        if (!form) return;
        form.addEventListener('submit', function (e) {
          e.preventDefault();
          const start = document.getElementById('start_date').value;
          const end = document.getElementById('end_date').value;
          const params = new URLSearchParams();
          if (start) params.set('start_date', start);
          if (end) params.set('end_date', end);

          const target = document.getElementById('plCardsRow');
          if (target) {
            // show loading placeholder
            target.innerHTML = '<div class="col-12"><div class="card"><div class="card-body">Loading...</div></div></div>';
          }

          fetch('./pl_ajax.php?' + params.toString(), { credentials: 'same-origin' })
            .then(response => {
              if (!response.ok) throw new Error('Network response was not ok');
              return response.text();
            })
            .then(html => {
              if (target) target.innerHTML = html;
            })
            .catch(err => {
              if (target) target.innerHTML = '<div class="col-12"><div class="alert alert-danger">Error loading report: ' + (err.message || '') + '</div></div>';
            });
        });
      });
    })();
  </script>
  <!-- Template JS File -->
  <script src="../../assets/js/scripts.js"></script>
  <!-- Custom JS File -->
  <script src="../../assets/js/custom.js"></script>
</body>


<!-- index.html  21 Nov 2019 03:47:04 GMT -->
</html>