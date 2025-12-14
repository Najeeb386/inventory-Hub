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
    <title>Scrape Sales</title>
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
                                        <h4>Scrape Sales History</h4>
                                        <div>
                                            <a href="scrape.php" class="btn btn-secondary mr-2">Back to Inventory</a>
                                            <a href="sale_scrape_entry.php" class="btn btn-primary">New Sale</a>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-striped table-hover" id="tableExport">
                                                <thead class="thead-dark">
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Customer Name</th>
                                                        <th>Date</th>
                                                        <th>Total Amount</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    $stmt = $DB_con->prepare("SELECT * FROM scraped_sales ORDER BY id DESC");
                                                    $stmt->execute();
                                                    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                                    foreach ($sales as $row) {
                                                        echo "<tr>";
                                                        echo "<td>" . $row['id'] . "</td>";
                                                        echo "<td>" . htmlspecialchars($row['customer_name']) . "</td>";
                                                        echo "<td>" . $row['sale_date'] . "</td>";
                                                        echo "<td>" . number_format($row['total_amount'], 2) . "</td>";
                                                        echo "<td>
                                                                <a href='print_scrape_sale_bill.php?id=" . $row['id'] . "' target='_blank' class='btn btn-sm btn-info'>Print Bill</a>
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

    <!-- General JS Scripts -->
    <script src="../../assets/js/app.min.js"></script>
    <script src="../../assets/bundles/datatables/datatables.min.js"></script>
    <script src="../../assets/bundles/datatables/DataTables-1.10.16/js/dataTables.bootstrap4.min.js"></script>
    <script src="../../assets/js/page/datatables.js"></script>
    <script src="../../assets/js/scripts.js"></script>
    <script src="../../assets/js/custom.js"></script>
</body>

</html>