-- Non-destructive migration: add optional usage_count to `products` for shop filtering.
-- Preserves all existing product rows with NULL (displayed as "Not provided").

ALTER TABLE products
  ADD COLUMN IF NOT EXISTS usage_count INT UNSIGNED NULL DEFAULT NULL AFTER condition_label;
