<?php
require_once "../../db/DB.php";

try {
    // Check if column exists
    $stmt = $DB_con->prepare("SHOW COLUMNS FROM scraped_purchases LIKE 'sale_id'");
    $stmt->execute();
    if ($stmt->rowCount() == 0) {
        $sql = "ALTER TABLE scraped_purchases ADD COLUMN sale_id INT NULL AFTER id";
        $DB_con->exec($sql);
        echo "Column 'sale_id' added successfully to scraped_purchases.";
    } else {
        echo "Column 'sale_id' already exists in scraped_purchases.";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>