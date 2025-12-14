<?php
include("../../db/DB.php");
session_start();

if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
  header("Location: ../../auth/login.php");
  exit;
}
$auth->Check_vl();
// AJAX: fetch expenses table data
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['fetch_expenses'])) {
  header('Content-Type: application/json; charset=utf-8');
  $preset = $_GET['preset'] ?? '';
  $start = $_GET['start_date'] ?? null;
  $end = $_GET['end_date'] ?? null;

  // derive dates for presets
  if ($preset === 'today') { $start = $end = date('Y-m-d'); }
  if ($preset === 'this_month') { $start = date('Y-m-01'); $end = date('Y-m-t'); }
  if ($preset === 'this_year') { $start = date('Y-01-01'); $end = date('Y-12-31'); }
  if ($preset === 'this_week') { $d = new DateTime(); $d->modify('monday this week'); $start = $d->format('Y-m-d'); $d->modify('sunday this week'); $end = $d->format('Y-m-d'); }

  // Prefer existing admin/staff tables for username lookup; some installs don't have a `users` table.
  $query = "SELECT e.id, e.expense_date AS date, e.amount, e.purpose, e.payee, e.category, e.details,
            COALESCE(a.username, s.username, '') AS created_by
            FROM expenses e
            LEFT JOIN admin a ON e.created_by = a.id
            LEFT JOIN staff s ON e.created_by = s.id
            WHERE 1=1";
  $params = [];
  if ($start) { $query .= " AND DATE(e.expense_date) >= :start"; $params[':start'] = $start; }
  if ($end) { $query .= " AND DATE(e.expense_date) <= :end"; $params[':end'] = $end; }
  $query .= " ORDER BY e.expense_date DESC";

  try {
    $stmt = $DB_con->prepare($query);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['data' => $rows]);
  } catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
  }
  exit;
}

// AJAX: add expense (called via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_expense') {
  header('Content-Type: application/json; charset=utf-8');
  $amount = floatval($_POST['amount'] ?? 0);
  $purpose = trim($_POST['purpose'] ?? '');
  $details = trim($_POST['details'] ?? '');
  $payee = trim($_POST['payee'] ?? '');
  $category = trim($_POST['category'] ?? '');
  $date = $_POST['date'] ?? date('Y-m-d');
  $created_by = $_SESSION['user_id'] ?? null;

  if ($amount <= 0 || $purpose === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Amount and purpose are required']);
    exit;
  }

  try {
    $stmt = $DB_con->prepare("INSERT INTO expenses (expense_date, amount, purpose, payee, category, details, created_by, created_at) VALUES (:d, :amt, :pur, :payee, :category, :det, :cb, NOW())");
    $stmt->execute([':d' => $date, ':amt' => $amount, ':pur' => $purpose, ':payee' => $payee, ':category' => $category, ':det' => $details, ':cb' => $created_by]);
    echo json_encode(['success' => true, 'id' => $DB_con->lastInsertId()]);
  } catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
  }
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" name="viewport">
  <title>Expenses - Admin</title>
  <!-- General CSS Files -->
  <link rel="stylesheet" href="../../assets/css/app.min.css">
  <!-- Template CSS -->
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="../../assets/css/components.css">
  <!-- Custom style CSS -->
  <link rel="stylesheet" href="/assets/css/custom.css">
  <style>
    /* Constrain modal body height so modal is scrollable inside viewport */
    .modal-body { max-height: 70vh; overflow-y: auto; }
    /* Print rules: show heading/filters, hide DataTables controls and action buttons */
    .print-only { display: none; }
    @media print {
      .print-only { display: block; }
      .dataTables_filter, .dataTables_length, .dt-buttons, .dataTables_info, .dataTables_paginate, .no-print { display: none !important; }
      .table { width: 100%; }
    }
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
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h4>Expenses</h4>
              <div>
                <button class="btn btn-primary" id="btnAddExpense">Add Expense</button>
                <button class="btn btn-outline-secondary" id="btnPrint">Print</button>
              </div>
            </div>
            <div class="card-body">
              <div id="printHeader" class="print-only" style="margin-bottom:12px;">
                <h2 style="margin:0;">Expenses</h2>
              </div>
              <form id="filterForm" class="form-inline mb-3">
                <label class="mr-2">Duration</label>
                <select id="preset" class="form-control mr-2">
                  <option value="this_day">Today</option>
                  <option value="this_week">This Week</option>
                  <option value="this_month" selected>This Month</option>
                  <option value="this_year">This Year</option>
                  <option value="custom">Custom</option>
                </select>
                <input type="date" id="start_date" class="form-control mr-2" />
                <input type="date" id="end_date" class="form-control mr-2" />
                <button type="button" id="applyFilter" class="btn btn-primary">Apply</button>
              </form>

              <div id="expensesArea">
                <div class="table-responsive">
                  <table class="table table-striped table-bordered" id="expensesTable">
                    <thead>
                      <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Purpose</th>
                        <th>Payee</th>
                        <th>Category</th>
                        <th>Details</th>
                        <th class="text-right">Amount</th>
                        <th>Created By</th>
                      </tr>
                    </thead>
                    <tbody></tbody>
                    <tfoot>
                      <tr>
                        <th colspan="4">Total</th>
                        <th class="text-right" id="expensesTotal">0.00</th>
                        <th></th>
                      </tr>
                    </tfoot>
                  </table>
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
    <style>
      /* Ensure modal body doesn't overflow viewport and has its own scroll */
      .modal.fade .modal-dialog.modal-md .modal-body { max-height: 70vh; overflow-y: auto; }
      /* Increase specificity in case app CSS overrides Bootstrap defaults */
      body .modal.fade .modal-dialog.modal-md .modal-content { box-shadow: 0 2px 10px rgba(0,0,0,0.2); }
    </style>

    <!-- Add Expense Modal (moved to document end to avoid layout issues) -->
    <div class="modal fade" id="modalAddExpense" tabindex="-1" role="dialog" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-md" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Add Expense</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <div class="modal-body">
            <form id="formAddExpense">
              <div class="form-group">
                <label>Amount</label>
                <input type="number" step="0.01" name="amount" class="form-control" required />
              </div>
              <div class="form-group">
                <label>Purpose</label>
                <input type="text" name="purpose" class="form-control" required />
              </div>
              <div class="form-group">
                <label>Details</label>
                <textarea name="details" class="form-control" rows="3"></textarea>
              </div>
              <div class="form-group">
                <label>Payee / Employee Name (optional)</label>
                <input type="text" name="payee" class="form-control" placeholder="e.g., John Doe" />
              </div>
              <div class="form-group">
                <label>Category</label>
                <select name="category" class="form-control">
                  <option value="General">General</option>
                  <option value="Salary">Salary</option>
                  <option value="Other">Other</option>
                </select>
              </div>
              <div class="form-group">
                <label>Date</label>
                <input type="date" name="date" class="form-control" value="<?php echo date('Y-m-d'); ?>" />
              </div>
            </form>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            <button type="button" id="saveExpense" class="btn btn-primary">Save Expense</button>
          </div>
        </div>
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
  <script>
    (function(){
      // Utility: get current preset dates
      function setPresetDates(preset){
        const start = document.getElementById('start_date');
        const end = document.getElementById('end_date');
        const today = new Date();
        function fmt(d){ return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0'); }
        if (preset==='this_day'){ start.value = end.value = fmt(today); }
        else if (preset==='this_week'){ const day = today.getDay(); const diff = (day+6)%7; const s = new Date(today); s.setDate(today.getDate()-diff); const e = new Date(s); e.setDate(s.getDate()+6); start.value=fmt(s); end.value=fmt(e); }
        else if (preset==='this_month'){ const s = new Date(today.getFullYear(), today.getMonth(),1); const e = new Date(today.getFullYear(), today.getMonth()+1,0); start.value=fmt(s); end.value=fmt(e); }
        else if (preset==='this_year'){ start.value = today.getFullYear()+'-01-01'; end.value = today.getFullYear()+'-12-31'; }
      }

      let expensesTable = null;
      function initTable(){
        if ($.fn.DataTable) {
          expensesTable = $('#expensesTable').DataTable({
            ajax: {
              url: window.location.pathname + '?fetch_expenses=1',
              data: function(d){
                const preset = document.getElementById('preset').value;
                const start = document.getElementById('start_date').value;
                const end = document.getElementById('end_date').value;
                return { preset: preset, start_date: start, end_date: end };
              },
              dataSrc: 'data'
            },
            columns: [
              { data: null, render: function(data,type,row,meta){ return meta.row+1; } },
              { data: 'date' },
              { data: 'purpose' },
              { data: 'payee' },
              { data: 'category' },
              { data: 'details' },
              { data: 'amount', render: $.fn.dataTable.render.number(',', '.', 2, '') , className: 'text-right' },
              { data: 'created_by' }
            ],
            paging: true,
            searching: true,
            ordering: true,
            drawCallback: function(){ updateTotal(); }
          });
        }
      }

      function reloadTable(){ if (expensesTable) expensesTable.ajax.reload(); }

      function updateTotal(){
        let total = 0;
        if (expensesTable){
          const data = expensesTable.rows({search:'applied'}).data();
          for (let i=0;i<data.length;i++){ total += parseFloat(data[i].amount||0); }
        }
        document.getElementById('expensesTotal').textContent = total.toFixed(2);
      }

      document.addEventListener('DOMContentLoaded', function(){
        // set default preset dates
        setPresetDates('this_month');
        document.getElementById('preset').addEventListener('change', function(){
          const v = this.value;
          if (v==='custom'){ document.getElementById('start_date').value=''; document.getElementById('end_date').value=''; }
          else setPresetDates(v);
        });

        document.getElementById('applyFilter').addEventListener('click', function(){ reloadTable(); });

        document.getElementById('btnAddExpense').addEventListener('click', function(){ $('#modalAddExpense').modal('show'); });

        document.getElementById('saveExpense').addEventListener('click', function(){
          const form = document.getElementById('formAddExpense');
          const fd = new FormData(form);
          fd.append('action','add_expense');
          fetch(window.location.pathname, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(r=>r.json())
            .then(resp=>{
              if (resp && resp.success){ $('#modalAddExpense').modal('hide'); reloadTable(); alert('Expense saved'); }
              else { alert('Error: '+(resp.error||'Unknown')); }
            }).catch(err=>{ alert('Request failed'); console.error(err); });
        });

        document.getElementById('btnPrint').addEventListener('click', function(){
          const area = document.getElementById('expensesArea');
          if (!area) return;
          // Build a small, printable header including current filters
          const presetEl = document.getElementById('preset');
          const presetText = presetEl ? presetEl.options[presetEl.selectedIndex].text : '';
          const start = document.getElementById('start_date') ? document.getElementById('start_date').value : '';
          const end = document.getElementById('end_date') ? document.getElementById('end_date').value : '';
          const headingHtml = '<h2 style="margin:0 0 8px 0;">Expenses</h2>';
          const filtersHtml = '<div style="margin-bottom:10px; font-size:14px;">'
            + '<strong>Duration:</strong> ' + presetText
            + (start || end ? (' &nbsp; <strong>From:</strong> ' + (start||'') + ' &nbsp; <strong>To:</strong> ' + (end||'')) : '')
            + '</div>';

          const content = '<div>' + headingHtml + filtersHtml + area.innerHTML + '</div>';
          const css = ['../../assets/css/app.min.css','../../assets/css/style.css','../../assets/css/components.css'];
          // Inline print CSS to ensure controls/buttons hidden in the print window
          const inlinePrintCss = '<style>@media print { .dataTables_filter, .dataTables_length, .dt-buttons, .dataTables_info, .dataTables_paginate, .no-print, .btn { display: none !important; } .table { width:100%; } }</style>';

          const w = window.open('','_blank');
          w.document.open();
          w.document.write('<html><head>');
          css.forEach(h=>w.document.write('<link rel="stylesheet" href="'+h+'">'));
          w.document.write(inlinePrintCss);
          w.document.write('</head><body>');
          w.document.write(content);
          w.document.write('</body></html>');
          w.document.close();
          setTimeout(()=>{ w.focus(); w.print(); },500);
        });

        initTable();
      });
    })();
  </script>
</body>


<!-- index.html  21 Nov 2019 03:47:04 GMT -->

</html>