-- Non-destructive migration: add payment method, payment status, and mock transaction reference to `orders`.
-- Preserves all existing orders with safe COD defaults and keeps payment status separate from fulfillment status.

ALTER TABLE orders
  ADD COLUMN IF NOT EXISTS payment_method ENUM('cod','card_visa','card_mastercard','ewallet_gcash','ewallet_maya') NOT NULL DEFAULT 'cod' AFTER total_amount,
  ADD COLUMN IF NOT EXISTS payment_status ENUM('awaiting_collection','mock_paid','mock_failed','mock_cancelled') NOT NULL DEFAULT 'awaiting_collection' AFTER payment_method,
  ADD COLUMN IF NOT EXISTS payment_reference VARCHAR(64) NULL DEFAULT NULL AFTER payment_status;
