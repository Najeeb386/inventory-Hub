<?php
// Temporary DB.php that bypasses corrupted auth.php
$DB_host = "127.0.0.1";
$DB_port = 3307;
$DB_user = "root";
$DB_pass = "";
$DB_name = "japansolarfinal";

try {
    $DB_con = new PDO("mysql:host={$DB_host};port={$DB_port};dbname={$DB_name}", $DB_user, $DB_pass);
    $DB_con->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo $e->getMessage();
}

// Include business helper
include_once 'business_helper.php';
$business_info = get_business_info($DB_con);

// Note: Auth class is temporarily unavailable due to file corruption
// You'll need to restore auth.php from backup or version control
?>