-- Migration: add payment_method column to purchases table
-- Run this in your MySQL/MariaDB client against the application's database.

ALTER TABLE `purchases` 
  ADD COLUMN `payment_method` VARCHAR(64) DEFAULT NULL AFTER `paid_amount`;

-- Optional: if you want a default
-- ALTER TABLE `purchases` MODIFY COLUMN `payment_method` VARCHAR(64) NOT NULL DEFAULT 'Cash';
