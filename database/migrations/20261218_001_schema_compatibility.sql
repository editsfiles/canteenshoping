-- Compatibility migration for installations created before the consolidated setup schema.
-- Run once after taking a backup. Each statement checks INFORMATION_SCHEMA first.

SET @schema_name = DATABASE();

SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@schema_name AND table_name='users' AND column_name='phone') = 0,
  'ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL AFTER email',
  'SELECT 1'
);
PREPARE migration_stmt FROM @sql; EXECUTE migration_stmt; DEALLOCATE PREPARE migration_stmt;

SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@schema_name AND table_name='orders' AND column_name='upi_id') = 0,
  'ALTER TABLE orders ADD COLUMN upi_id VARCHAR(100) DEFAULT NULL AFTER payment_method',
  'SELECT 1'
);
PREPARE migration_stmt FROM @sql; EXECUTE migration_stmt; DEALLOCATE PREPARE migration_stmt;

SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@schema_name AND table_name='orders' AND column_name='bank_utr') = 0,
  'ALTER TABLE orders ADD COLUMN bank_utr VARCHAR(100) DEFAULT NULL AFTER payment_id',
  'SELECT 1'
);
PREPARE migration_stmt FROM @sql; EXECUTE migration_stmt; DEALLOCATE PREPARE migration_stmt;

SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@schema_name AND table_name='orders' AND column_name='merchant_order_id') = 0,
  'ALTER TABLE orders ADD COLUMN merchant_order_id VARCHAR(255) DEFAULT NULL AFTER bank_utr',
  'SELECT 1'
);
PREPARE migration_stmt FROM @sql; EXECUTE migration_stmt; DEALLOCATE PREPARE migration_stmt;

SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@schema_name AND table_name='orders' AND column_name='food_status') = 0,
  'ALTER TABLE orders ADD COLUMN food_status VARCHAR(50) NOT NULL DEFAULT ''Preparing'' AFTER status',
  'SELECT 1'
);
PREPARE migration_stmt FROM @sql; EXECUTE migration_stmt; DEALLOCATE PREPARE migration_stmt;

SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@schema_name AND table_name='orders' AND column_name='qr_code') = 0,
  'ALTER TABLE orders ADD COLUMN qr_code MEDIUMTEXT DEFAULT NULL AFTER upi_id',
  'SELECT 1'
);
PREPARE migration_stmt FROM @sql; EXECUTE migration_stmt; DEALLOCATE PREPARE migration_stmt;

SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@schema_name AND table_name='orders' AND column_name='refund_status') = 0,
  'ALTER TABLE orders ADD COLUMN refund_status VARCHAR(100) DEFAULT NULL AFTER order_date',
  'SELECT 1'
);
PREPARE migration_stmt FROM @sql; EXECUTE migration_stmt; DEALLOCATE PREPARE migration_stmt;

SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@schema_name AND table_name='orders' AND column_name='refund_notes') = 0,
  'ALTER TABLE orders ADD COLUMN refund_notes VARCHAR(255) DEFAULT NULL AFTER refund_status',
  'SELECT 1'
);
PREPARE migration_stmt FROM @sql; EXECUTE migration_stmt; DEALLOCATE PREPARE migration_stmt;
