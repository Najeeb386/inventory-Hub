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
    <title>Make New Scrape Sale</title>
    <!-- General CSS Files -->
    <link rel="stylesheet" href="../../assets/css/app.min.css">
    <link rel="stylesheet" href="../../assets/bundles/datatables/datatables.min.css">
    <link rel="stylesheet" href="../../assets/bundles/datatables/DataTables-1.10.16/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/components.css">
    <link rel="stylesheet" href="../../assets/bundles/select2/dist/css/select2.min.css" />
    <link rel="stylesheet" href="/assets/css/custom.css">
    <link rel='shortcut icon' type='image/x-icon' href='../../assets/img/favicon.ico' />
    <style>
        .summary-box {
            padding: 12px;
            border: 1px solid #e6e9ef;
            background: #f8f9fb;
            border-radius: 6px;
            margin-bottom: 16px;
        }

        .summary-box label {
            font-weight: 600;
            margin-top: 6px;
            display: block;
        }

        .table receipt-table td,
        .table receipt-table th {
            vertical-align: middle;
        }

        .no-print {
            display: inline-block;
        }
    </style>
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

            <!-- Main Content -->
            <div class="main-content">
                <section class="section">
                    <div class="section-body">
                        <div class="row">
                            <!-- Left: Sale Form -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div
                                        class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                                        <h4>Scrape Sale Entry</h4>
                                        <a href="sale_scrape.php" class="btn btn-light btn-sm">← Back</a>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST" id="saleForm">
                                            <div class="mb-2">
                                                <label>Customer Name</label>
                                                <input type="text" name="customer_name" id="customer_name"
                                                    class="form-control" required placeholder="Enter customer name">
                                            </div>

                                            <div class="mb-2">
                                                <label>Date</label>
                                                <input type="date" name="sale_date" class="form-control"
                                                    value="<?php echo date('Y-m-d'); ?>" required>
                                            </div>

                                            <div class="table-responsive">
                                                <table class="table receipt-table" id="productTable">
                                                    <thead>
                                                        <tr>
                                                            <th>Product</th>
                                                            <th>Brand</th>
                                                            <th style="width:100px">Price</th>
                                                            <th style="width:80px">Qty</th>
                                                            <th style="width:100px">Weight</th>
                                                            <th style="width:120px">Total</th>
                                                            <th class="no-print">Action</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="productTableBody"></tbody>
                                                </table>
                                            </div>

                                            <div class="card-footer text-end no-print">
                                                <div class="summary-box">
                                                    <label>Sub Total</label>
                                                    <input type="text" id="subTotal" class="form-control" readonly
                                                        value="0.00" />

                                                    <label>Discount</label>
                                                    <input type="number" name="discount" id="discount"
                                                        class="form-control" value="0" step="0.01"
                                                        oninput="calcTotal()" />

                                                    <label style="margin-top:10px;">Grand Total</label>
                                                    <input type="text" name="grand_total" id="grandTotal"
                                                        class="form-control" readonly value="0.00" />
                                                </div>

                                                <div class="mt-2">
                                                    <button type="submit"
                                                        class="btn btn-success btn-lg btn-block">Complete Sale</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Right: Available Inventory -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h4>Available Scrape Inventory</h4>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-striped" id="table-1">
                                                <thead>
                                                    <tr>
                                                        <th class="text-center">#</th>
                                                        <th>Name</th>
                                                        <th>Brand</th>
                                                        <th>Stock</th>
                                                        <th>Weight</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    $stmt = $DB_con->prepare("SELECT * FROM scraped_products WHERE stock > 0 ORDER BY name ASC");
                                                    $stmt->execute();
                                                    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                                    foreach ($products as $p) {
                                                        $pJson = htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8');
                                                        echo "<tr>";
                                                        echo "<td>{$p['id']}</td>";
                                                        echo "<td>{$p['name']}</td>";
                                                        echo "<td>{$p['brand']}</td>";
                                                        echo "<td>{$p['stock']}</td>";
                                                        echo "<td>{$p['weight']}</td>";
                                                        echo "<td><button class='btn btn-primary btn-sm' onclick='addProductRowFromButton($pJson)'>Add</button></td>";
                                                        echo "</tr>";
                                                    }
                                                    ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div> <!-- row -->
                    </div>
                </section>
            </div>

            <footer class="main-footer">
                <div class="footer-left">
                    <a href="#">Powered By : Inventory Hub </a>
                </div>
            </footer>
        </div>
    </div>

    <!-- General JS Scripts -->
    <script src="../../assets/js/app.min.js"></script>
    <script src="../../assets/bundles/datatables/datatables.min.js"></script>
    <script src="../../assets/bundles/datatables/DataTables-1.10.16/js/dataTables.bootstrap4.min.js"></script>
    <script src="../../assets/js/page/datatables.js"></script>
    <script src="../../assets/js/scripts.js"></script>
    <script src="../../assets/js/custom.js"></script>

    <script>
        var productCount = 0;

        function addProductRowFromButton(product) {
            const rowId = productCount++;
            const tbody = document.getElementById('productTableBody');
            const tr = document.createElement('tr');
            const pid = parseInt(product.id || 0, 10);
            const pname = (product.name || '');
            const brand = (product.brand || '');
            const stock = parseInt(product.stock || 0, 10);

            // Calculate unit weight and use cost_price
            const totalWeight = parseFloat(product.weight || 0);
            const unitWeight = stock > 0 ? (totalWeight / stock) : 0;
            const price = parseFloat(product.cost_price || 0);

            tr.innerHTML = `
  <td>
    <input type="hidden" name="products[${rowId}][id]" value="${pid}">
    <input type="hidden" name="products[${rowId}][product_name]" value="${pname}">
    <input type="text" class="form-control" value="${pname}" readonly style="width: 100px;">
  </td>
  <td>
    <input type="hidden" name="products[${rowId}][brand]" value="${brand}">
    <input type="text" class="form-control" value="${brand}" readonly style="width: 80px;">
  </td>
  <td><input type="number" name="products[${rowId}][price]" id="price-${rowId}" class="form-control" value="${price}" oninput="updateTotal(${rowId})" required style="width: 80px;"></td>
  <td>
    <input type="number" name="products[${rowId}][quantity]" id="qty-${rowId}" class="form-control" value="1" min="1" max="${stock}" data-stock="${stock}" oninput="updateTotal(${rowId})" required style="width: 70px;">
    <small class="text-muted">Max: ${stock}</small>
  </td>
  <td><input type="number" name="products[${rowId}][weight]" id="weight-${rowId}" class="form-control" value="${unitWeight.toFixed(2)}" step="0.01" oninput="updateTotal(${rowId})" style="width: 80px;"></td>
  <td><input type="text" id="total-${rowId}" class="form-control" readonly style="width: 100px;"></td>
  <td class="text-center no-print"><button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)">X</button></td>
  `;
            tbody.appendChild(tr);
            updateTotal(rowId);
        }

        function removeRow(btn) {
            const tr = btn.closest('tr');
            if (tr) { tr.remove(); calcTotal(); }
        }

        function updateTotal(rowId) {
            const priceEl = document.getElementById('price-' + rowId);
            const qtyEl = document.getElementById('qty-' + rowId);
            const weightEl = document.getElementById('weight-' + rowId);
            const totalEl = document.getElementById('total-' + rowId);

            if (!priceEl || !qtyEl || !totalEl) return;

            const price = parseFloat(priceEl.value || 0);
            let qty = parseFloat(qtyEl.value || 0);
            const weight = parseFloat(weightEl.value || 0);
            const maxStock = parseInt(qtyEl.getAttribute('data-stock') || 0, 10);

            if (qty > maxStock) {
                alert('Quantity exceeds available stock!');
                qty = maxStock;
                qtyEl.value = maxStock;
            }

            const tot = (price * qty);
            totalEl.value = tot.toFixed(2);
            calcTotal();
        }

        function calcTotal() {
            let subtotal = 0;
            document.querySelectorAll("[id^='total-']").forEach(el => { subtotal += parseFloat(el.value) || 0; });

            if (document.getElementById('subTotal')) {
                document.getElementById('subTotal').value = subtotal.toFixed(2);
            }

            const discount = parseFloat(document.getElementById('discount').value || 0);
            const grandTotal = subtotal - discount;
            $('#grandTotal').val(grandTotal.toFixed(2));
        }

        // Submit Form
        $('#saleForm').submit(function (e) {
            e.preventDefault();
            var formData = new FormData(this);

            $.ajax({
                url: 'sale_scrape_ajax.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function (response) {
                    if (response.success) {
                        alert(response.message);

                        // Open Print Window
                        var printUrl = 'print_scrape_sale_bill.php?id=' + response.sale_id;
                        window.open(printUrl, '_blank');

                        setTimeout(function () {
                            window.location.href = 'sale_scrape.php';
                        }, 1000);
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function () {
                    alert('An error occurred while processing the request.');
                }
            });
        });
    </script>
</body>

</html>