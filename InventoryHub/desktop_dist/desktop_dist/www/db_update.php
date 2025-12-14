<?php
require 'db/DB.php';

try {
    $sql = "
    CREATE TABLE IF NOT EXISTS `scraped_products` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `name` varchar(255) NOT NULL,
      `brand` varchar(255) DEFAULT NULL,
      `stock` int(11) DEFAULT 0,
      `cost_price` decimal(10,2) DEFAULT 0.00,
      `sell_price` decimal(10,2) DEFAULT 0.00,
      `description` text,
      `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`)
    );

    CREATE TABLE IF NOT EXISTS `scraped_purchases` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `supplier_name` varchar(255) DEFAULT NULL,
      `purchase_date` date DEFAULT NULL,
      `total_amount` decimal(10,2) DEFAULT 0.00,
      `paid_amount` decimal(10,2) DEFAULT 0.00,
      `balance` decimal(10,2) DEFAULT 0.00,
      `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`)
    );

    CREATE TABLE IF NOT EXISTS `scraped_purchase_items` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `purchase_id` int(11) NOT NULL,
      `product_name` varchar(255) NOT NULL,
      `quantity` int(11) NOT NULL,
      `price` decimal(10,2) NOT NULL,
      `total` decimal(10,2) NOT NULL,
      PRIMARY KEY (`id`)
    );

    CREATE TABLE IF NOT EXISTS `scraped_sales` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `customer_name` varchar(255) DEFAULT NULL,
      `sale_date` date DEFAULT NULL,
      `total_amount` decimal(10,2) DEFAULT 0.00,
      `paid_amount` decimal(10,2) DEFAULT 0.00,
      `balance` decimal(10,2) DEFAULT 0.00,
      `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`)
    );

    CREATE TABLE IF NOT EXISTS `scraped_sale_items` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `sale_id` int(11) NOT NULL,
      `product_name` varchar(255) NOT NULL,
      `quantity` int(11) NOT NULL,
      `price` decimal(10,2) NOT NULL,
      `total` decimal(10,2) NOT NULL,
      PRIMARY KEY (`id`)
    );
    ";

    $DB_con->exec($sql);
    echo "Database updated successfully! Scraped tables created.\n";

} catch (PDOException $e) {
    echo "Error updating database: " . $e->getMessage() . "\n";
}
?>