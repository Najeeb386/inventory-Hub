<?php
include("../../db/DB.php");
include("../../db/business_helper.php");
session_start();

if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

$id = $_GET['id'];
$business = get_business_info($DB_con);

// Fetch Claim
$stmt = $DB_con->prepare("SELECT * FROM claims WHERE id = :id");
$stmt->bindParam(':id', $id);
$stmt->execute();
$claim = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$claim) {
    die("Claim not found.");
}

// Fetch Items
$stmtItems = $DB_con->prepare("SELECT * FROM claim_items WHERE claim_id = :id");
$stmtItems->bindParam(':id', $id);
$stmtItems->execute();
$items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Claim Invoice #<?php echo $claim['id']; ?></title>
    <style>
        @page {
            size: A5 portrait;
            margin: 10mm;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #000;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }

        .header img {
            max-width: 100px;
            margin-bottom: 10px;
        }

        .header h2 {
            margin: 0;
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .header p {
            margin: 2px 0;
            font-size: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 4px;
            text-align: center;
        }

        th {
            background: #f2f2f2;
        }

        .info-table {
            width: 100%;
            border: none;
            margin-bottom: 10px;
        }

        .info-table td {
            border: none;
            text-align: left;
            padding: 2px;
        }

        .footer {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
            font-size: 12px;
        }
    </style>
</head>

<body onload="window.print()">

    <div class="header">
        <?php if ($business['logo']): ?>
            <img src="../../assets/img/<?php echo htmlspecialchars($business['logo']); ?>" alt="Logo">
        <?php endif; ?>
        <h2><?php echo htmlspecialchars($business['business_name']); ?></h2>
        <p>CLAIM RECEIPT</p>
    </div>

    <table class="info-table">
        <tr>
            <td><strong>Claim ID:</strong> <?php echo $claim['id']; ?></td>
            <td style="text-align: right;"><strong>Date:</strong>
                <?php echo date('d-m-Y', strtotime($claim['claim_date'])); ?></td>
        </tr>
        <tr>
            <td><strong>Customer:</strong> <?php echo htmlspecialchars($claim['customer_name']); ?></td>
            <td style="text-align: right;"><strong>Brand:</strong> <?php echo htmlspecialchars($claim['brand']); ?></td>
        </tr>
        <?php if ($claim['invoice_no']): ?>
            <tr>
                <td colspan="2"><strong>Invoice No:</strong> <?php echo htmlspecialchars($claim['invoice_no']); ?></td>
            </tr>
        <?php endif; ?>
    </table>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Product Name</th>
                <th>Quantity</th>
            </tr>
        </thead>
        <tbody>
            <?php $i = 1;
            foreach ($items as $item): ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="footer">
        <div>Signature: ________________</div>
        <div>Date: ________________</div>
    </div>

</body>

</html>