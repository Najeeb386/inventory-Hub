<?php
require_once "../db/DB.php";

try {
    // Check if business_name exists in admin table
    $stmt = $DB_con->prepare("SHOW COLUMNS FROM admin LIKE 'business_name'");
    $stmt->execute();
    if ($stmt->rowCount() == 0) {
        $sql = "ALTER TABLE admin ADD COLUMN business_name VARCHAR(255) DEFAULT 'Barki Batteries'";
        $DB_con->exec($sql);
        echo "Column 'business_name' added.<br>";
    }

    // Check if logo exists in admin table
    $stmt = $DB_con->prepare("SHOW COLUMNS FROM admin LIKE 'logo'");
    $stmt->execute();
    if ($stmt->rowCount() == 0) {
        $sql = "ALTER TABLE admin ADD COLUMN logo VARCHAR(255) DEFAULT 'logo.png'";
        $DB_con->exec($sql);
        echo "Column 'logo' added.<br>";
    }

    echo "Admin table updated successfully.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>