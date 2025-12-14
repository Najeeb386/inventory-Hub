<?php
require_once "../db/DB.php";

try {
    echo "<h3>Admin Table Columns:</h3>";
    $stmt = $DB_con->prepare("DESCRIBE admin");
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo $col['Field'] . " (" . $col['Type'] . ")<br>";
    }

    echo "<h3>Tables in DB:</h3>";
    $stmt = $DB_con->prepare("SHOW TABLES");
    $stmt->execute();
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        echo $table . "<br>";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>