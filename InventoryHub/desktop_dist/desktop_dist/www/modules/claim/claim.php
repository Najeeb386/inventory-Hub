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
    <title>Claims Management</title>
    <!-- General CSS Files -->
    <link rel="stylesheet" href="../../assets/css/app.min.css">
    <link rel="stylesheet" href="../../assets/bundles/datatables/datatables.min.css">
    <link rel="stylesheet" href="../../assets/bundles/datatables/DataTables-1.10.16/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/components.css">
    <link rel="stylesheet" href="/assets/css/custom.css">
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
                                        <h4>Claims List</h4>
                                        <button class="btn btn-primary" data-toggle="modal"
                                            data-target="#addClaimModal">Add New Claim</button>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-striped" id="table-1">
                                                <thead>
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Date</th>
                                                        <th>Customer Name</th>
                                                        <th>Brand</th>
                                                        <th>Invoice No</th>
                                                        <th>Code</th>
                                                        <th>Status</th>
                                                            <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    $stmt = $DB_con->prepare("SELECT * FROM claims ORDER BY id DESC");
                                                    $stmt->execute();
                                                    $claims = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                                    foreach ($claims as $row) {
                                                        echo "<tr>";
                                                        echo "<td>" . $row['id'] . "</td>";
                                                        echo "<td>" . $row['claim_date'] . "</td>";
                                                        echo "<td>" . htmlspecialchars($row['customer_name']) . "</td>";
                                                        echo "<td>" . htmlspecialchars($row['brand']) . "</td>";
                                                                                                                $inv = htmlspecialchars($row['invoice_no']);
                                                                                                                $code = htmlspecialchars($row['code'] ?? '');
                                                                                                                $status = strtolower(trim($row['status'] ?? 'claimed'));
                                                                                                                if ($status === 'received') {
                                                                                                                    $statusHtml = "<span class='badge badge-success'>Received</span>";
                                                                                                                } else {
                                                                                                                    $statusHtml = "<span class='badge badge-warning'>Claimed</span>";
                                                                                                                }
                                                                                                                echo "<td>" . $inv . "</td>";
                                                                                                                echo "<td>" . $code . "</td>";
                                                                                                                echo "<td>" . $statusHtml . "</td>";
                                                                                                                echo "<td>
                                                                                                                        <a href='edit_claim.php?id=" . $row['id'] . "' class='btn btn-sm btn-primary mr-1'>Edit</a>
                                                                                                                        <a href='print_claim_bill.php?id=" . $row['id'] . "' target='_blank' class='btn btn-info btn-sm'>Print</a>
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
            </div>

            <footer class="main-footer">
                <div class="footer-left">
                    <a href="#">Powered By : Inventory Hub </a>
                </div>
            </footer>
        </div>
    </div>

    <!-- Add Claim Modal -->
    <div class="modal fade" id="addClaimModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Claim</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="claimForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Customer Name (Applying Name)</label>
                                    <input type="text" class="form-control" name="customer_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Brand / Company</label>
                                    <input type="text" class="form-control" name="brand" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Claim Date</label>
                                    <input type="date" class="form-control" name="claim_date"
                                        value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Invoice Number (Optional)</label>
                                    <input type="text" class="form-control" name="invoice_no">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Code</label>
                                    <input type="text" class="form-control" name="code" required placeholder="Enter claim code">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Status</label>
                                    <select class="form-control" name="status" required>
                                        <option value="claimed">Claimed</option>
                                        <option value="received">Received</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <hr>
                        <h6>Products</h6>
                        <table class="table table-bordered" id="productTable">
                            <thead>
                                <tr>
                                    <th>Product Name</th>
                                    <th>Quantity</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="productTableBody">
                                <tr>
                                    <td><input type="text" class="form-control" name="products[0][name]" required
                                            placeholder="Product Name"></td>
                                    <td><input type="number" class="form-control" name="products[0][qty]" value="1"
                                            min="1" required></td>
                                    <td><button type="button" class="btn btn-danger btn-sm remove-row">X</button></td>
                                </tr>
                            </tbody>
                        </table>
                        <button type="button" class="btn btn-secondary btn-sm" id="addRow">+ Add Product</button>

                        <div class="mt-4 text-right">
                            <button type="submit" class="btn btn-primary">Save Claim</button>
                        </div>
                    </form>
                </div>
            </div>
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
            let rowCount = 1;

            $('#addRow').click(function () {
                let html = `<tr>
                    <td><input type="text" class="form-control" name="products[${rowCount}][name]" required placeholder="Product Name"></td>
                    <td><input type="number" class="form-control" name="products[${rowCount}][qty]" value="1" min="1" required></td>
                    <td><button type="button" class="btn btn-danger btn-sm remove-row">X</button></td>
                </tr>`;
                $('#productTableBody').append(html);
                rowCount++;
            });

            $(document).on('click', '.remove-row', function () {
                if ($('#productTableBody tr').length > 1) {
                    $(this).closest('tr').remove();
                } else {
                    alert("At least one product is required.");
                }
            });

            $('#claimForm').submit(function (e) {
                e.preventDefault();
                $.ajax({
                    url: 'claim_ajax.php',
                    type: 'POST',
                    data: $(this).serialize(),
                    dataType: 'json',
                    success: function (response) {
                        if (response.success) {
                            alert('Claim added successfully!');
                            window.location.reload();
                        } else {
                            alert('Error: ' + response.message);
                        }
                    },
                    error: function () {
                        alert('An error occurred.');
                    }
                });
            });
        });
    </script>
</body>

</html>