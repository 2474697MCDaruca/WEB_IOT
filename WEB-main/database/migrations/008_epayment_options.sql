ALTER TABLE cash_requests
 ADD COLUMN IF NOT EXISTS payment_method ENUM('cash','ewallet','bank_transfer') NOT NULL DEFAULT 'cash',
 ADD COLUMN IF NOT EXISTS payment_provider VARCHAR(30) NOT NULL DEFAULT '',
 ADD COLUMN IF NOT EXISTS transaction_reference VARCHAR(100) NOT NULL DEFAULT '';
