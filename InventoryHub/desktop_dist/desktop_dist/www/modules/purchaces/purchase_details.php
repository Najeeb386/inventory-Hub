<?php
 include("../../db/DB.php");
session_start();

if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}
// Validate ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  die("<div class='alert alert-danger'>Invalid Purchase ID.</div>");
}
$purchase_id = intval($_GET['id']);

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Purchase Details - PUR-<?= $purchase_id ?></title>
  <link rel='shortcut icon' type='image/x-icon' href='../../assets/img/favicon.ico' />

<style>
/* ===================== UPDATED PRINT SIZE + FONTS ====================== */

/* Full A5 page but slightly wider for bigger content */
@page { size: A5 portrait; margin: 0; }

html, body {
    width: 170mm;
    height: 220mm;
    margin: 0;
    padding: 0;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 13px;
}

body.print-area { color: #111; -webkit-print-color-adjust: exact; }

/* Hide buttons when printing */
@media print{
    .hide_print{ display: none !important; }
    body{ background: #fff !important; }
    .page{ box-shadow:none; margin:0; }
    .purchase-wrapper{ padding: 6mm !important; }
}

/* Wrapper padding increased for larger layout */
.purchase-wrapper {
    width: 100%;
    box-sizing: border-box;
    padding: 6mm;
    background: #fff;
    font-size: 13px; /* global font bump */
}

.purchase-header { text-align: left; margin-bottom: 6px; }
.purchase-header h1 { font-size: 18px; margin: 0; font-weight: 800; }
.purchase-header p { margin: 2px 0; font-size: 12px; }

/* ===================== TABLE STYLING UPDATED ====================== */
.purchase-wrapper table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

.purchase-wrapper table th, 
.purchase-wrapper table td {
    border: 2px solid #000;
    padding: 6px 8px;
    font-size: 12px;
}

.purchase-wrapper table th {
    background: #000;
    color: #fff;
    font-weight: 800;
    font-size: 13px;
}

.summary { margin-top: 10px; font-weight: 900; }
.label { font-weight: 700; }
tr { page-break-inside: avoid; }

/* Buttons (screen only) */
.controls{ padding:10px 8px; }
.btn{ display:inline-block; border:none; padding:10px 16px; font-size:14px; cursor:pointer; border-radius:6px; text-decoration:none; color:#fff; font-weight:600; transition:0.25s ease; box-shadow:0 3px 6px rgba(0,0,0,0.15); }
.btn:hover{ transform:translateY(-2px); box-shadow:0 4px 10px rgba(0,0,0,0.25); }
.btn:active{ transform:scale(0.97); }
.btn-primary{ background:#007bff; }
.btn-primary:hover{ background:#0069d9; }
.btn-info{ background:#17a2b8; }
.btn-info:hover{ background:#138496; }{ background:#17a2b8; }
</style>
</head>
<body class="print-area">

<div style="margin-bottom:10px;">
    <a class="hide_print btn btn-info" onclick="history.back()" >← Back </a>
    <button class="hide_print btn btn-primary" style="margin-left:8px;" onclick="window.print();">Print</button>
</div>

<div class="purchase-wrapper">
<?php
    // Display purchase details
    $auth->display_purchase_details($purchase_id);
?>
</div>

<!-- JS Files -->
<script src="../../assets/js/app.min.js"></script>
<script src="../../assets/bundles/apexcharts/apexcharts.min.js"></script>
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
<script src="../../assets/js/scripts.js"></script>
<script src="../../assets/js/custom.js"></script>

</body>
</html>
