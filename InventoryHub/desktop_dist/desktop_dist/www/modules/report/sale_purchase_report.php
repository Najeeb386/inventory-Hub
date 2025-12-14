<?php
include("../../db/DB.php");
session_start();

if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
  header("Location: ../../auth/login.php");
  exit;
}
// Get business settings so we can show the dynamic business name in printouts
$settings = $auth->get_business_settings();
$business_name = isset($settings['business_name']) ? $settings['business_name'] : '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" name="viewport">
  <title>Sale Purchase Report</title>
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
          <div class="card">
            <div class="card-body">
              <form id="spFilterForm" class="form-inline">
                <div class="form-group mr-3">
                  <label class="mr-2">Type</label>
                  <select id="report_type" name="type" class="form-control">
                    <option value="sales">Sales</option>
                    <option value="purchases">Purchases</option>
                  </select>
                </div>

                <div class="form-group mr-3">
                  <label class="mr-2">Duration</label>
                  <select id="duration" class="form-control">
                    <option value="this_day">Today</option>
                    <option value="this_week">This Week</option>
                    <option value="this_month" selected>This Month</option>
                    <option value="this_year">This Year</option>
                    <option value="custom">Custom</option>
                  </select>
                </div>

                <div class="form-group mr-3">
                  <label class="mr-2">Start</label>
                  <input type="date" id="sp_start" class="form-control">
                </div>

                <div class="form-group mr-3">
                  <label class="mr-2">End</label>
                  <input type="date" id="sp_end" class="form-control">
                </div>

                <div class="form-group mr-3" id="supplierWrapper" style="display:none;">
                  <label class="mr-2">Supplier</label>
                  <select id="supplier_id" class="form-control">
                    <option value="">All Suppliers</option>
                    <?php
                    // populate suppliers
                    try {
                      $stmt = $DB_con->prepare("SELECT id, name FROM suppliers WHERE status='Active' AND type IN ('supplier','company','distributer') ORDER BY name ASC");
                      $stmt->execute();
                      while ($s = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        echo '<option value="' . htmlspecialchars($s['id']) . '">' . htmlspecialchars($s['name']) . '</option>';
                      }
                    } catch (Exception $e) {}
                    ?>
                  </select>
                </div>
                <button type="submit" class="btn btn-primary mt-2">Apply</button>
                <button type="button" id="exportCsv" class="mt-2 btn btn-outline-secondary ml-2">Export CSV</button>
                <button type="button" id="printReport" class="mt-2 btn btn-outline-secondary ml-2">Print</button>
              </form>
            </div>
          </div>

          <div class="card mt-3">
            <div class="card-body">
              <div id="spReportArea">
                <!-- Table and totals will be injected here by AJAX -->
                <div class="text-center text-muted">Use the filters above and click Apply to load the report.</div>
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
  <script>
    // server-provided business name (dynamic)
    var businessNameServer = <?php echo json_encode($business_name); ?>;
    // Helper: set date inputs for presets
    function setRangeDates(type, startEl, endEl) {
      const today = new Date();
      function fmt(d){ return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0'); }
      let start=null,end=null;
      if (type==='this_day'){ start = new Date(today); end = new Date(today); }
      else if (type==='this_week'){ const day = today.getDay(); const diff = (day+6)%7; start=new Date(today); start.setDate(today.getDate()-diff); end=new Date(start); end.setDate(start.getDate()+6); }
      else if (type==='this_month'){ start=new Date(today.getFullYear(), today.getMonth(),1); end=new Date(today.getFullYear(), today.getMonth()+1,0); }
      else if (type==='this_year'){ start=new Date(today.getFullYear(),0,1); end=new Date(today.getFullYear(),11,31); }
      if (start&&end){ startEl.value=fmt(start); endEl.value=fmt(end); }
    }

    document.addEventListener('DOMContentLoaded', function(){
      const form = document.getElementById('spFilterForm');
      const duration = document.getElementById('duration');
      const startEl = document.getElementById('sp_start');
      const endEl = document.getElementById('sp_end');
      const typeEl = document.getElementById('report_type');
      const supplierWrapper = document.getElementById('supplierWrapper');

      // default preset
      setRangeDates(duration.value, startEl, endEl);

      duration.addEventListener('change', function(){ if (duration.value==='custom'){ startEl.value=''; endEl.value=''; } else setRangeDates(duration.value, startEl, endEl); });

      typeEl.addEventListener('change', function(){ if (typeEl.value==='purchases'){ supplierWrapper.style.display='inline-block'; } else supplierWrapper.style.display='none'; });

      // submit via AJAX
      form.addEventListener('submit', function(e){
        e.preventDefault();
        loadReport();
      });

      function loadReport(){
        const params = new URLSearchParams();
        params.set('type', typeEl.value);
        if (startEl.value) params.set('start_date', startEl.value);
        if (endEl.value) params.set('end_date', endEl.value);
        const sup = document.getElementById('supplier_id');
        if (sup && sup.value) params.set('supplier_id', sup.value);

        const area = document.getElementById('spReportArea');
        area.innerHTML = '<div class="text-center py-4">Loading report...</div>';

        fetch('report_data_ajax.php?' + params.toString(), { credentials: 'same-origin' })
          .then(r => r.json())
          .then(data => {
            if (data.error){ area.innerHTML = '<div class="alert alert-danger">'+data.error+'</div>'; return; }
            area.innerHTML = data.html || '<div class="alert alert-warning">No data</div>';
            // init DataTable for convenience
            const table = document.getElementById('spTable');
            if (table && window.jQuery && $.fn.DataTable) { $(table).DataTable({ destroy: true, paging: true, searching: true, ordering: true }); }
          }).catch(err => { area.innerHTML = '<div class="alert alert-danger">Error loading report</div>'; console.error(err); });
      }

      // Export CSV
      document.getElementById('exportCsv').addEventListener('click', function(){
        const params = new URLSearchParams(); params.set('type', typeEl.value); if (startEl.value) params.set('start_date', startEl.value); if (endEl.value) params.set('end_date', endEl.value); const sup = document.getElementById('supplier_id'); if (sup && sup.value) params.set('supplier_id', sup.value);
        window.open('report_data_ajax.php?export=csv&'+params.toString(),'_blank');
      });

      // Print only the report table — produce a clean print view without buttons
      document.getElementById('printReport').addEventListener('click', function(){
        const area = document.getElementById('spReportArea');
        if (!area || area.innerHTML.trim() === '' || area.querySelectorAll('table').length === 0) {
          alert('No report available to print. Please apply filters to load the report first.');
          return;
        }

        // Determine a business name to show at the top of the printout.
        // Prefer server-side dynamic business name if available, otherwise try DOM fallbacks
        let businessName = '';
        if (typeof businessNameServer !== 'undefined' && businessNameServer) {
          businessName = businessNameServer;
        } else {
          const footerBrand = document.querySelector('.footer-left a');
          const navBrand = document.querySelector('.navbar-brand');
          if (navBrand && navBrand.textContent.trim()) businessName = navBrand.textContent.trim();
          else if (footerBrand && footerBrand.textContent.trim()) businessName = footerBrand.textContent.replace(/^Powered By\s*:\s*/i, '').trim();
          else businessName = document.title || 'Business Report';
        }

        // Clone the report HTML and remove interactive controls inside it
        const clone = area.cloneNode(true);
        // Remove any buttons/controls inside cloned area
        clone.querySelectorAll('button, .btn, .dataTables_length, .dataTables_filter, .dt-buttons, .export-buttons').forEach(el => el.remove());

        const content = clone.innerHTML;
        const cssLinks = [
          '../../assets/css/app.min.css',
          '../../assets/css/style.css',
          '../../assets/css/components.css'
        ];

        const newWin = window.open('', '_blank');
        newWin.document.open();
        newWin.document.write('<!doctype html><html><head><title>Print Report</title>');
        cssLinks.forEach(function(href){ newWin.document.write('<link rel="stylesheet" href="'+href+'">'); });
        // print-specific CSS: hide any leftover buttons and make table print-friendly
        newWin.document.write('<style>\n'
          + 'body{padding:20px;font-family: Arial, Helvetica, sans-serif;color:#000;}\n'
          + '.print-business-name{text-align:center;margin-bottom:12px;}\n'
          + '.print-business-name h1{margin:0;font-size:20px;}\n'
          + 'button,.btn,.dataTables_length,.dataTables_filter,.dt-buttons, .export-buttons{display:none !important;}\n'
          + 'table{width:100%;border-collapse:collapse} table th, table td{border:1px solid #ccc;padding:6px;color:#000} \n'
          + '@media print{ body{padding:0;} .no-print{display:none !important;} }\n'
        +'</style>');

        newWin.document.write('</head><body>');
        // Business name heading
        newWin.document.write('<div class="print-business-name">');
        newWin.document.write('<h1>' + escapeHtml(businessName) + '</h1>');
        newWin.document.write('</div>');
        // Insert the report content
        newWin.document.write(content);
        newWin.document.write('</body></html>');
        newWin.document.close();
        newWin.focus();
        // Give the browser a moment to render then open print dialog
        setTimeout(function(){ newWin.print(); /* optional: newWin.close(); */ }, 500);
      });

      // Simple HTML escape for business name
      function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
      }

      // initial load
      loadReport();
    });
  </script>
  <!-- Template JS File -->
  <script src="../../assets/js/scripts.js"></script>
  <!-- Custom JS File -->
  <script src="../../assets/js/custom.js"></script>
</body>


<!-- index.html  21 Nov 2019 03:47:04 GMT -->

</html>