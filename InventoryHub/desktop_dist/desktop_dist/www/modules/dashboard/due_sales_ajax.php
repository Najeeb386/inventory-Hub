<?php
include("../../db/DB.php");
session_start();
if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
  http_response_code(403);
  echo 'Unauthorized';
  exit;
}
$from_date = isset($_GET['from_date']) && $_GET['from_date'] !== '' ? $_GET['from_date'] : null;
$to_date = isset($_GET['to_date']) && $_GET['to_date'] !== '' ? $_GET['to_date'] : null;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;

// Output table rows only
$auth->display_sales_with_due_dates($limit, $from_date, $to_date);
