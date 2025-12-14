<?php
require_once "../../db/DB.php";

try {
    $stmt = $DB_con->prepare("SHOW COLUMNS FROM scraped_sales LIKE 'discount'");
    $stmt->execute();
    if ($stmt->rowCount() == 0) {
        $sql = "ALTER TABLE scraped_sales ADD COLUMN discount DECIMAL(10,2) DEFAULT 0.00 AFTER total_amount";
        $DB_con->exec($sql);
        echo "Column 'discount' added successfully.";
    } else {
        echo "Column 'discount' already exists.";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>