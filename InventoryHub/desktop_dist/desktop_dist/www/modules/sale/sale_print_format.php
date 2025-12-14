<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once("../../db/DB.php");

session_start();

if (
  (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') &&
  (!isset($_SESSION['Semail']) || $_SESSION['Srole'] != 'Cashier')
) {
  header("Location: ../../auth/login.php");
  exit;
}

$id = $_GET['id'] ?? null;

if (!$id) {
    die("Error: No Sale ID provided.");
}

if (!isset($auth) && isset($DB_con)) {
    $auth = new Auth($DB_con);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Invoice</title>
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

    .right {
      text-align: right;
    }

    .summary {
      width: 40%;
      float: right;
      margin-top: 10px;
      border: 1px solid #000;
    }

    .summary td {
      border: 1px solid #000;
      padding: 5px;
    }

    .footer {
      margin-top: 40px;
      display: flex;
      justify-content: space-between;
      font-size: 12px;
    }

    .watermark {
      position: absolute;
      top: 45%;
      left: 20%;
      font-size: 32px;
      color: rgba(0, 0, 0, 0.08);
      transform: rotate(-30deg);
      pointer-events: none;
    }
  </style>
</head>

<body>

  <?php 
  if (isset($auth)) {
      $auth->fetch_sale_record_for_print($id); 
  } else {
      echo "Error: Auth object not available.";
  }
  ?>

</body>

</html>