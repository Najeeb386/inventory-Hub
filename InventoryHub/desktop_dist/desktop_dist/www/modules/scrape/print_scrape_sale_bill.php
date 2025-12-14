<?php
include("../../db/DB.php");
session_start();

if (!isset($_GET['id'])) {
    die("Invalid Sale ID");
}

$sale_id = $_GET['id'];

// Fetch Sale Header
$stmt = $DB_con->prepare("SELECT * FROM scraped_sales WHERE id = ?");
$stmt->execute([$sale_id]);
$sale = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sale) {
    die("Sale not found");
}

// Fetch Sale Items
$stmtItems = $DB_con->prepare("SELECT * FROM scraped_sale_items WHERE sale_id = ?");
$stmtItems->execute([$sale_id]);
$items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

// Fetch Business Settings
$settings = $auth->get_business_settings();
$business_name = $settings['business_name'];
$logo = $settings['logo'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($business_name); ?> - Scrape Sale Bill #<?php echo $sale['id']; ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
        }

        .header img {
            max-width: 100px;
            margin-bottom: 10px;
        }

        .header h2 {
            margin: 0;
            text-transform: uppercase;
        }

        .info {
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #f2f2f2;
        }

        .total {
            text-align: right;
            font-weight: bold;
            margin-top: 20px;
        }

        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body>
    <div class="header">
        <?php if (!empty($logo)): ?>
            <img src="../../assets/img/<?= htmlspecialchars($logo) ?>" alt="Logo">
        <?php endif; ?>
        <h2><?= htmlspecialchars($business_name) ?></h2>
        <p>Scrape Sale Bill #<?php echo $sale['id']; ?></p>
    </div>

    <div class="info">
        <p><strong>Customer Name:</strong> <?php echo htmlspecialchars($sale['customer_name']); ?></p>
        <p><strong>Date:</strong> <?php echo htmlspecialchars($sale['sale_date']); ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Product Name</th>
                <th>Brand</th>
                <th>Weight (kg)</th>
                <th>Quantity</th>
                <th>Price</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $count = 1;
            foreach ($items as $item):
                // Try to fetch brand from scraped_products
                $stmtBrand = $DB_con->prepare("SELECT brand FROM scraped_products WHERE name = ? LIMIT 1");
                $stmtBrand->execute([$item['product_name']]);
                $brandRow = $stmtBrand->fetch(PDO::FETCH_ASSOC);
                $brand = $brandRow ? $brandRow['brand'] : '-';
                ?>
                <tr>
                    <td><?php echo $count++; ?></td>
                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                    <td><?php echo htmlspecialchars($brand); ?></td>
                    <td><?php echo $item['weight']; ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td><?php echo number_format($item['price'], 2); ?></td>
                    <td><?php echo number_format($item['total'], 2); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="total">
        <p>Sub Total: <?php echo number_format($sale['total_amount'] + ($sale['discount'] ?? 0), 2); ?></p>
        <p>Discount: <?php echo number_format($sale['discount'] ?? 0, 2); ?></p>
        <h3>Grand Total: <?php echo number_format($sale['total_amount'], 2); ?></h3>
    </div>

    <div class="no-print" style="text-align: center; margin-top: 30px;">
        <button onclick="window.print()" style="padding: 10px 20px; font-size: 16px;">Print Bill</button>
    </div>
</body>

</html>