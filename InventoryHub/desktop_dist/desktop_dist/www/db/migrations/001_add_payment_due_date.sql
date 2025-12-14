-- Migration: add payment_due_date column to sales (if missing)
-- Run with: mysql -u <user> -p <database> < 001_add_payment_due_date.sql

SET @tbl := 'sales';

-- Only run ADD COLUMN if it does not already exist
ALTER TABLE sales
  ADD COLUMN IF NOT EXISTS payment_due_date DATE NULL AFTER grand_total;

-- No data to backfill for past rows (left NULL). If you want to set a default or backfill,
-- run an UPDATE statement separately.

-- Optionally show table structure
SELECT COLUMN_NAME, DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = @tbl AND COLUMN_NAME = 'payment_due_date';
