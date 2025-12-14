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
    <title>Scrape Purchases</title>
    <!-- General CSS Files -->
    <link rel="stylesheet" href="../../assets/css/app.min.css">
    <link rel="stylesheet" href="../../assets/bundles/datatables/datatables.min.css">
    <link rel="stylesheet" href="../../assets/bundles/datatables/DataTables-1.10.16/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/components.css">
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

            <!-- Main Content -->
            <div class="main-content">
                <section class="section">
                    <div class="section-body">
                        <div class="row">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h4>Scrape Purchases History</h4>
                                        <div>
                                            <a href="scrape.php" class="btn btn-secondary mr-2">Back to Inventory</a>
                                            <button type="button" class="btn btn-primary" data-toggle="modal"
                                                data-target="#PurchaseScrapeModal">
                                                New Purchase
                                            </button>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-striped table-hover" id="tableExport">
                                                <thead class="thead-dark">
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Supplier / Customer</th>
                                                        <th>Date</th>
                                                        <th>Total Amount</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    $stmt = $DB_con->prepare("SELECT * FROM scraped_purchases ORDER BY id DESC");
                                                    $stmt->execute();
                                                    $purchases = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                                    foreach ($purchases as $row) {
                                                        echo "<tr>";
                                                        echo "<td>" . $row['id'] . "</td>";
                                                        echo "<td>" . htmlspecialchars($row['supplier_name']) . "</td>";
                                                        echo "<td>" . $row['purchase_date'] . "</td>";
                                                        echo "<td>" . number_format($row['total_amount'], 2) . "</td>";
                                                        echo "<td>
                                                                <a href='print_scrape_bill.php?id=" . $row['id'] . "' target='_blank' class='btn btn-sm btn-info'>Print Bill</a>
                                                              </td>";
                                                        echo "</tr>";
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

                <!-- Purchase Scrape Modal -->
                <div class="modal fade" id="PurchaseScrapeModal" tabindex="-1" role="dialog" aria-hidden="true">
                    <div class="modal-dialog modal-xl" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">New Scrape Purchase</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <form id="purchaseScrapeForm">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Supplier Name / Customer Name</label>
                                                <input type="text" class="form-control" name="supplier_name" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Date</label>
                                                <input type="date" class="form-control" name="purchase_date"
                                                    value="<?php echo date('Y-m-d'); ?>" required>
                                            </div>
                                        </div>
                                    </div>

                                    <table class="table table-bordered" id="scrapeItemsTable">
                                        <thead>
                                            <tr>
                                                <th>Product Name</th>
                                                <th>Brand</th>
                                                <th>Weight (kg)</th>
                                                <th>Quantity</th>
                                                <th>Price</th>
                                                <th>Total</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><input type="text" class="form-control" name="product_name[]"
                                                        required></td>
                                                <td><input type="text" class="form-control" name="brand[]"></td>
                                                <td><input type="number" step="0.01" class="form-control weight-input"
                                                        name="weight[]" value="0"></td>
                                                <td><input type="number" class="form-control qty-input"
                                                        name="quantity[]" value="1" required></td>
                                                <td><input type="number" step="0.01" class="form-control price-input"
                                                        name="price[]" required></td>
                                                <td><input type="text" class="form-control total-input" readonly></td>
                                                <td><button type="button" class="btn btn-danger remove-row">X</button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    <button type="button" class="btn btn-success btn-sm" id="addRowBtn">+ Add
                                        Item</button>

                                    <div class="row mt-4">
                                        <div class="col-md-8"></div>
                                        <div class="col-md-4">
                                            <h4>Grand Total: <span id="grandTotal">0.00</span></h4>
                                        </div>
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary"
                                            data-dismiss="modal">Close</button>
                                        <button type="submit" class="btn btn-primary">Save & Print Bill</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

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
        $(document).ready(function () {
            // Add Row
            $('#addRowBtn').click(function () {
                var row = `<tr>
                    <td><input type="text" class="form-control" name="product_name[]" required></td>
                    <td><input type="text" class="form-control" name="brand[]"></td>
                    <td><input type="number" step="0.01" class="form-control weight-input" name="weight[]" value="0"></td>
                    <td><input type="number" class="form-control qty-input" name="quantity[]" value="1" required></td>
                    <td><input type="number" step="0.01" class="form-control price-input" name="price[]" required></td>
                    <td><input type="text" class="form-control total-input" readonly></td>
                    <td><button type="button" class="btn btn-danger remove-row">X</button></td>
                </tr>`;
                $('#scrapeItemsTable tbody').append(row);
            });

            // Remove Row
            $(document).on('click', '.remove-row', function () {
                $(this).closest('tr').remove();
                calculateTotal();
            });

            // Calculate Totals
            $(document).on('input', '.qty-input, .price-input', function () {
                var row = $(this).closest('tr');
                var qty = parseFloat(row.find('.qty-input').val()) || 0;
                var price = parseFloat(row.find('.price-input').val()) || 0;
                var total = qty * price;
                row.find('.total-input').val(total.toFixed(2));
                calculateTotal();
            });

            function calculateTotal() {
                var grandTotal = 0;
                $('.total-input').each(function () {
                    grandTotal += parseFloat($(this).val()) || 0;
                });
                $('#grandTotal').text(grandTotal.toFixed(2));
            }

            // Submit Form
            $('#purchaseScrapeForm').submit(function (e) {
                e.preventDefault();
                var formData = new FormData(this);

                $.ajax({
                    url: 'scrape_ajax.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (response) {
                        if (response.success) {
                            alert(response.message);
                            $('#PurchaseScrapeModal').modal('hide');

                            // Open Print Window
                            var printUrl = 'print_scrape_bill.php?id=' + response.purchase_id;
                            window.open(printUrl, '_blank');

                            setTimeout(function () {
                                location.reload();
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
        });
    </script>
</body>

</html>