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
    <title>Scrape Inventory</title>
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
                            <?php
                            // 1. Total Worth of Scrape (Stock * Cost Price)
                            // Actually, weight is total weight. Is cost_price per unit or per kg?
                            // Usually cost_price is per unit if stock is units. 
                            // Let's assume cost_price is per unit for now as per previous context.
                            $stmt = $DB_con->prepare("SELECT SUM(stock * cost_price) as total_worth, SUM(weight) as total_weight FROM scraped_products");
                            $stmt->execute();
                            $stockStats = $stmt->fetch(PDO::FETCH_ASSOC);
                            $totalWorth = $stockStats['total_worth'] ?? 0;
                            $totalWeight = $stockStats['total_weight'] ?? 0;

                            // 2. Total Purchase This Month (amount + weight)
                            // Determine which weight column exists in scraped_purchases (try total_weight, then weight)
                            $dbName = $DB_con->query("SELECT DATABASE()")->fetchColumn();
                            $weightCol = null;
                            $colStmt = $DB_con->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = :db AND TABLE_NAME = 'scraped_purchases' AND COLUMN_NAME IN ('total_weight','weight') LIMIT 1");
                            $colStmt->execute([':db' => $dbName]);
                            $colFound = $colStmt->fetch(PDO::FETCH_ASSOC);
                            if ($colFound && !empty($colFound['COLUMN_NAME'])) {
                                $weightCol = $colFound['COLUMN_NAME'];
                            }

                            if ($weightCol) {
                                $sql = "SELECT SUM(total_amount) as total_purchase, SUM(COALESCE(" . $weightCol . ",0)) as total_purchase_weight FROM scraped_purchases WHERE MONTH(purchase_date) = MONTH(CURRENT_DATE()) AND YEAR(purchase_date) = YEAR(CURRENT_DATE())";
                            } else {
                                $sql = "SELECT SUM(total_amount) as total_purchase, 0 as total_purchase_weight FROM scraped_purchases WHERE MONTH(purchase_date) = MONTH(CURRENT_DATE()) AND YEAR(purchase_date) = YEAR(CURRENT_DATE())";
                            }
                            $stmt = $DB_con->prepare($sql);
                            $stmt->execute();
                            $purchaseStats = $stmt->fetch(PDO::FETCH_ASSOC);
                            $totalPurchaseMonth = $purchaseStats['total_purchase'] ?? 0;
                            $totalPurchaseMonthWeight = $purchaseStats['total_purchase_weight'] ?? 0;

                            // If items table stores weights (more reliable), sum from scraped_purchase_items
                            try {
                                $stmtItems = $DB_con->prepare("SELECT SUM(COALESCE(weight,0) * COALESCE(quantity,1)) as item_purchase_weight FROM scraped_purchase_items pi JOIN scraped_purchases p ON pi.purchase_id = p.id WHERE MONTH(p.purchase_date) = MONTH(CURRENT_DATE()) AND YEAR(p.purchase_date) = YEAR(CURRENT_DATE())");
                                $stmtItems->execute();
                                $itemsRow = $stmtItems->fetch(PDO::FETCH_ASSOC);
                                if ($itemsRow && $itemsRow['item_purchase_weight'] !== null) {
                                    $totalPurchaseMonthWeight = $itemsRow['item_purchase_weight'];
                                }
                            } catch (Exception $e) {
                                // ignore if table doesn't exist
                            }

                            // 3. Total Sale This Month (amount + weight)
                            $weightColSale = null;
                            $colStmt = $DB_con->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = :db AND TABLE_NAME = 'scraped_sales' AND COLUMN_NAME IN ('total_weight','weight') LIMIT 1");
                            $colStmt->execute([':db' => $dbName]);
                            $colFound = $colStmt->fetch(PDO::FETCH_ASSOC);
                            if ($colFound && !empty($colFound['COLUMN_NAME'])) {
                                $weightColSale = $colFound['COLUMN_NAME'];
                            }

                            if ($weightColSale) {
                                $sql = "SELECT SUM(total_amount) as total_sale, SUM(COALESCE(" . $weightColSale . ",0)) as total_sale_weight FROM scraped_sales WHERE MONTH(sale_date) = MONTH(CURRENT_DATE()) AND YEAR(sale_date) = YEAR(CURRENT_DATE())";
                            } else {
                                $sql = "SELECT SUM(total_amount) as total_sale, 0 as total_sale_weight FROM scraped_sales WHERE MONTH(sale_date) = MONTH(CURRENT_DATE()) AND YEAR(sale_date) = YEAR(CURRENT_DATE())";
                            }
                            $stmt = $DB_con->prepare($sql);
                            $stmt->execute();
                            $saleStats = $stmt->fetch(PDO::FETCH_ASSOC);
                            $totalSaleMonth = $saleStats['total_sale'] ?? 0;
                            $totalSaleMonthWeight = $saleStats['total_sale_weight'] ?? 0;

                            // Sum sale weights from items table if present
                            try {
                                $stmtItems = $DB_con->prepare("SELECT SUM(COALESCE(weight,0) * COALESCE(quantity,1)) as item_sale_weight FROM scraped_sale_items si JOIN scraped_sales s ON si.sale_id = s.id WHERE MONTH(s.sale_date) = MONTH(CURRENT_DATE()) AND YEAR(s.sale_date) = YEAR(CURRENT_DATE())");
                                $stmtItems->execute();
                                $itemsRow = $stmtItems->fetch(PDO::FETCH_ASSOC);
                                if ($itemsRow && $itemsRow['item_sale_weight'] !== null) {
                                    $totalSaleMonthWeight = $itemsRow['item_sale_weight'];
                                }
                            } catch (Exception $e) {
                                // ignore if table doesn't exist
                            }
                            ?>

                            <!-- Total Worth -->
                            <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-xs-12">
                                <div class="card">
                                    <div class="card-statistic-4">
                                        <div class="align-items-center justify-content-between">
                                            <div class="row">
                                                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pr-0 pt-3">
                                                    <div class="card-content">
                                                        <h5 class="font-15">Total Scrape Worth</h5>
                                                        <h2 class="mb-3 font-18">
                                                            <?php echo number_format($totalWorth, 2); ?>
                                                        </h2>
                                                    </div>
                                                </div>
                                                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pl-0">
                                                    
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Total Weight -->
                            <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-xs-12">
                                <div class="card">
                                    <div class="card-statistic-4">
                                        <div class="align-items-center justify-content-between">
                                            <div class="row">
                                                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pr-0 pt-3">
                                                    <div class="card-content">
                                                        <h5 class="font-15">Total Scrape Weight</h5>
                                                        <h2 class="mb-3 font-18">
                                                            <?php echo number_format($totalWeight, 2); ?> kg
                                                        </h2>
                                                    </div>
                                                </div>
                                                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pl-0">
                                                    
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Purchase This Month -->
                            <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-xs-12">
                                <div class="card">
                                    <div class="card-statistic-4">
                                        <div class="align-items-center justify-content-between">
                                            <div class="row">
                                                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pr-0 pt-3">
                                                    <div class="card-content">
                                                        <h5 class="font-15">Purchase (This Month)</h5>
                                                        <h2 class="mb-3 font-18">
                                                            <?php echo number_format($totalPurchaseMonth, 2); ?>
                                                            <br>
                                                            <small><?php echo number_format($totalPurchaseMonthWeight ?? 0, 2); ?> kg</small>
                                                        </h2>
                                                    </div>
                                                </div>
                                                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pl-0">
                                                   
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Sale This Month -->
                            <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-xs-12">
                                <div class="card">
                                    <div class="card-statistic-4">
                                        <div class="align-items-center justify-content-between">
                                            <div class="row">
                                                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pr-0 pt-3">
                                                    <div class="card-content">
                                                        <h5 class="font-15">Sale (This Month)</h5>
                                                        <h2 class="mb-3 font-18">
                                                            <?php echo number_format($totalSaleMonth, 2); ?>
                                                            <br>
                                                            <small><?php echo number_format($totalSaleMonthWeight ?? 0, 2); ?> kg</small>
                                                        </h2>
                                                    </div>
                                                </div>
                                                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pl-0">
                                                   
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                        <div class="row">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h4>Scrape Inventory (Stock)</h4>
                                        <div>
                                            <a href="purchase_scrape.php" class="btn btn-primary mr-2">Go to Scrape
                                                Purchases</a>
                                            <a href="sale_scrape.php" class="btn btn-success">Go to Scrape Sales</a>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-striped table-hover" id="tableExport">
                                                <thead class="thead-dark">
                                                    <tr>
                                                        <th>#</th>
                                                        <th>Product Name</th>
                                                        <th>Brand</th>
                                                        <th>Total Weight</th>
                                                        <th>Total Stock</th>
                                                        <th>Avg Cost Price</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    $stmt = $DB_con->prepare("SELECT * FROM scraped_products ORDER BY id DESC");
                                                    $stmt->execute();
                                                    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                                    foreach ($products as $row) {
                                                        echo "<tr>";
                                                        echo "<td>" . $row['id'] . "</td>";
                                                        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                                                        echo "<td>" . htmlspecialchars($row['brand']) . "</td>";
                                                        echo "<td>" . $row['weight'] . "</td>";
                                                        echo "<td>" . $row['stock'] . "</td>";
                                                        echo "<td>" . $row['cost_price'] . "</td>";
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