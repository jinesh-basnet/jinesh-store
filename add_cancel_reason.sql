-- Add cancel_reason field to orders table
-- Run this SQL script in your database to enable order cancellation functionality

ALTER TABLE orders ADD COLUMN cancel_reason TEXT NULL; 