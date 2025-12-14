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
  <title>Return Purchase</title>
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
                    <h4>Purchase Returns</h4>
                    <button onclick="window.location.assign('./purchaces.php')" type="button" class="btn btn-primary">
                      Back to Purchases
                    </button>
                  </div>
                  <div class="card-body">
                    <form id="filterForm" class="mb-3">
                      <div class="row g-2">
                        <div class="col-md-3">
                          <label>Supplier</label>
                          <select id="supplierFilter" class="form-control">
                            <option value="">All Suppliers</option>
                            <?php
                            // include common variants of distributor spelling; use LOWER() to be resilient
                            $stmtS = $DB_con->query("SELECT id, name FROM suppliers WHERE LOWER(type) IN ('supplier','Distributer','distributer','company') AND status='Active' ORDER BY name ASC");
                            while ($s = $stmtS->fetch(PDO::FETCH_ASSOC)) {
                              echo "<option value='" . (int)$s['id'] . "'>" . htmlspecialchars($s['name']) . "</option>";
                            }
                            ?>
                          </select>
                        </div>
                        <div class="col-md-2">
                          <label>Purchase ID</label>
                          <input id="purchaseIdFilter" class="form-control" placeholder="Enter ID">
                        </div>
                        <div class="col-md-2">
                          <label>Start Date</label>
                          <input id="startDate" type="date" class="form-control">
                        </div>
                        <div class="col-md-2">
                          <label>End Date</label>
                          <input id="endDate" type="date" class="form-control">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                          <button id="applyFilters" type="button" class="btn btn-primary me-2">Apply</button>
                          <button id="resetFilters" type="button" class="btn btn-light">Reset</button>
                        </div>
                      </div>
                    </form>

                    <div id="purchasesContainer">Loading purchases...</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- Return Modal -->
        <div class="modal fade" id="returnModal" tabindex="-1" role="dialog" aria-hidden="true">
          <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title">Return Items for Purchase <span id="modalPurchaseId"></span></h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">&times;</button>
              </div>
              <div class="modal-body" id="returnModalBody">
                Loading...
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
  <script>
    // Fetch purchases via AJAX and render
    async function loadPurchases() {
      const supplier = document.getElementById('supplierFilter').value;
      const pid = document.getElementById('purchaseIdFilter').value.trim();
      const start = document.getElementById('startDate').value;
      const end = document.getElementById('endDate').value;
      const qs = new URLSearchParams();
      if (supplier) qs.set('supplier_id', supplier);
      if (pid) qs.set('purchase_id', pid);
      if (start) qs.set('start_date', start);
      if (end) qs.set('end_date', end);
      const res = await fetch('return_purchase_ajax.php?' + qs.toString(), { credentials: 'same-origin' });
      if (!res.ok) {
        const txt = await res.text().catch(() => 'Request failed');
        document.getElementById('purchasesContainer').innerText = 'Error: ' + txt;
        return;
      }
      const data = await res.json();
      if (data.error) {
        document.getElementById('purchasesContainer').innerText = 'Error: ' + data.error;
        return;
      }
      document.getElementById('purchasesContainer').innerHTML = data.html;
      if (window.jQuery && window.jQuery.fn.dataTable) {
        try { $('#purchasesTable').DataTable(); } catch(e) {}
      }
      // attach return buttons
      document.querySelectorAll('.btn-return').forEach(btn => {
        btn.addEventListener('click', async function () {
          const purchaseId = this.getAttribute('data-pid');
          document.getElementById('modalPurchaseId').innerText = 'PUR-' + purchaseId;
          const modalBody = document.getElementById('returnModalBody');
          modalBody.innerHTML = 'Loading...';
          const resp = await fetch('get_purchase_items.php?purchase_id=' + encodeURIComponent(purchaseId), { credentials: 'same-origin' });
          if (!resp.ok) { const t = await resp.text().catch(()=> 'Request failed'); modalBody.innerText = 'Error: ' + t; }
          const json = await resp.json();
          if (json.error) { modalBody.innerText = 'Error: ' + json.error; }
          else {
            modalBody.innerHTML = json.html;
            // attach submit handler (replace any previous handler)
            const submitBtn = document.getElementById('submitReturn');
            if (submitBtn) {
              submitBtn.onclick = async function () {
                try {
                  const form = document.getElementById('returnForm');
                  if (!form) { alert('Form not found'); return; }
                  submitBtn.disabled = true;
                  const formData = new FormData(form);
                  const resp = await fetch('perform_purchase_return.php', { method: 'POST', credentials: 'same-origin', body: formData });
                  const txt = await resp.text();
                  let json;
                  try {
                    json = JSON.parse(txt);
                  } catch (e) {
                    // show raw response for debugging
                    alert('Server response was not JSON:\n' + txt);
                    submitBtn.disabled = false;
                    return;
                  }
                  if (json.error) { alert('Error: ' + json.error); }
                  else {
                    alert(json.message || 'Return processed');
                    if (json.purchase_id) {
                      window.open('return_slip.php?purchase_id=' + encodeURIComponent(json.purchase_id), '_blank');
                    }
                    $('#returnModal').modal('hide');
                    loadPurchases();
                  }
                } catch (ex) {
                  alert('Request failed: ' + ex.message);
                } finally {
                  submitBtn.disabled = false;
                }
              };
            }
          }
          $('#returnModal').modal('show');
        });
      });
    }

    document.getElementById('applyFilters').addEventListener('click', function () { loadPurchases(); });
    document.getElementById('resetFilters').addEventListener('click', function () {
      document.getElementById('supplierFilter').value = '';
      document.getElementById('purchaseIdFilter').value = '';
      document.getElementById('startDate').value = '';
      document.getElementById('endDate').value = '';
      loadPurchases();
    });
    // initial load
    loadPurchases();
  </script>
</body>


<!-- index.html  21 Nov 2019 03:47:04 GMT -->

</html>