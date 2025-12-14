<?php
include("../../db/DB.php");
session_start();

if (!isset($_GET['id'])) {
    die("Invalid Purchase ID");
}

$purchase_id = $_GET['id'];

// Fetch Purchase Header
$stmt = $DB_con->prepare("SELECT * FROM scraped_purchases WHERE id = ?");
$stmt->execute([$purchase_id]);
$purchase = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$purchase) {
    die("Purchase not found");
}

// Fetch Purchase Items
$stmtItems = $DB_con->prepare("SELECT * FROM scraped_purchase_items WHERE purchase_id = ?");
$stmtItems->execute([$purchase_id]);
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
    <title><?= htmlspecialchars($business_name); ?> - Scrape Purchase Bill #<?php echo $purchase['id']; ?></title>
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
        <h3>Scrape Purchase Bill</h3>
    </div>

    <div class="info">
        <p><strong>Bill No:</strong> <?php echo $purchase['id']; ?></p>
        <p><strong>Date:</strong> <?php echo $purchase['purchase_date']; ?></p>
        <p><strong>Supplier/Customer:</strong> <?php echo htmlspecialchars($purchase['supplier_name']); ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Product Name</th>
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
                ?>
                <tr>
                    <td><?php echo $count++; ?></td>
                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                    <td><?php echo $item['weight']; ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td><?php echo number_format($item['price'], 2); ?></td>
                    <td><?php echo number_format($item['total'], 2); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="total">
        <h3>Grand Total: <?php echo number_format($purchase['total_amount'], 2); ?></h3>
    </div>

    <div class="no-print" style="text-align: center; margin-top: 30px;">
        <button onclick="window.print()" style="padding: 10px 20px; font-size: 16px;">Print Bill</button>
    </div>
</body>

</html>