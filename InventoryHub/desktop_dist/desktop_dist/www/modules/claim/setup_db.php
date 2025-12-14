<?php
include("../../db/DB.php");

try {
    $sql = "
    CREATE TABLE IF NOT EXISTS `claims` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `invoice_no` varchar(50) DEFAULT NULL,
      `customer_name` varchar(100) NOT NULL,
      `brand` varchar(100) NOT NULL,
      `claim_date` date NOT NULL,
      `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

    CREATE TABLE IF NOT EXISTS `claim_items` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `claim_id` int(11) NOT NULL,
      `product_name` varchar(255) NOT NULL,
      `quantity` int(11) NOT NULL DEFAULT 1,
      `status` varchar(50) DEFAULT 'Pending',
      PRIMARY KEY (`id`),
      CONSTRAINT `fk_claim` FOREIGN KEY (`claim_id`) REFERENCES `claims` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";

    $DB_con->exec($sql);
    echo "Tables created successfully.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>