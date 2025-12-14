<?php
include("../../db/DB.php");
session_start();

if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

$id = $_GET["id"];
$result = $auth->delete_product($id);

// Only redirect with JS after showing alert
if ($result === true) {
    echo "<script>alert('Product deleted successfully.'); window.location='products.php';</script>";
} else {
    // The delete_product method already shows an alert for errors
    echo "<script>window.location='products.php';</script>";
}
exit;
?>