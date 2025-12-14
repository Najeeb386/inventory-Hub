<?php
require 'db/DB.php';

try {
    $sql = "
    -- Add weight to scraped_products if it doesn't exist
    SET @dbname = DATABASE();
    SET @tablename = 'scraped_products';
    SET @columnname = 'weight';
    SET @preparedStatement = (SELECT IF(
      (
        SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
        WHERE
          (table_name = @tablename)
          AND (table_schema = @dbname)
          AND (column_name = @columnname)
      ) > 0,
      'SELECT 1',
      'ALTER TABLE scraped_products ADD COLUMN weight decimal(10,2) DEFAULT 0.00 AFTER brand;'
    ));
    PREPARE alterIfNotExists FROM @preparedStatement;
    EXECUTE alterIfNotExists;
    DEALLOCATE PREPARE alterIfNotExists;

    -- Add weight to scraped_purchase_items
    SET @tablename = 'scraped_purchase_items';
    SET @preparedStatement = (SELECT IF(
      (
        SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
        WHERE
          (table_name = @tablename)
          AND (table_schema = @dbname)
          AND (column_name = @columnname)
      ) > 0,
      'SELECT 1',
      'ALTER TABLE scraped_purchase_items ADD COLUMN weight decimal(10,2) DEFAULT 0.00 AFTER quantity;'
    ));
    PREPARE alterIfNotExists FROM @preparedStatement;
    EXECUTE alterIfNotExists;
    DEALLOCATE PREPARE alterIfNotExists;

    -- Add weight to scraped_sale_items
    SET @tablename = 'scraped_sale_items';
    SET @preparedStatement = (SELECT IF(
      (
        SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
        WHERE
          (table_name = @tablename)
          AND (table_schema = @dbname)
          AND (column_name = @columnname)
      ) > 0,
      'SELECT 1',
      'ALTER TABLE scraped_sale_items ADD COLUMN weight decimal(10,2) DEFAULT 0.00 AFTER quantity;'
    ));
    PREPARE alterIfNotExists FROM @preparedStatement;
    EXECUTE alterIfNotExists;
    DEALLOCATE PREPARE alterIfNotExists;

    ";

    $DB_con->exec($sql);
    echo "Database updated successfully! Weight column added to Scrape tables.\n";

} catch (PDOException $e) {
    echo "Error updating database: " . $e->getMessage() . "\n";
}
?>