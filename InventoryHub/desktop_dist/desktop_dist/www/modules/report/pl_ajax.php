<?php
// AJAX endpoint to return Profit & Loss cards HTML for a given date range
header('Content-Type: text/html; charset=utf-8');
include("../../db/DB.php");
session_start();

// Simple auth check (must be admin)
if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
  http_response_code(403);
  echo '<div class="alert alert-danger">Unauthorized</div>';
  exit;
}

$start_date = null;
$end_date = null;
if (!empty($_GET['start_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['start_date'])) {
  $start_date = $_GET['start_date'];
}
if (!empty($_GET['end_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['end_date'])) {
  $end_date = $_GET['end_date'];
}

// Call the existing method which echoes the HTML cards
$auth->profit_and_loss_summary($start_date, $end_date);

?>
