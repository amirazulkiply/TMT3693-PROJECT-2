-- KrafBorneo - repair an older live database so checkout and order tracking work.
--
-- Run it in phpMyAdmin on the host: select the store's database first, open the SQL tab,
-- paste this whole file and press Go. Safe to run more than once. It never deletes data.
--
-- Why: databases first built from the November "10-table blueprint" have an orders table
-- without payment_method, postcode, city, state and updated_at, and no email_notifications
-- table. schema.sql only uses CREATE TABLE IF NOT EXISTS, so it never adds those columns,
-- and every checkout fails with "Unable to complete checkout. Please try again."
--
-- No USE statement: the database name on the host (for example if0_..._krafborneo) differs.
-- No stored procedure: free hosts often refuse CREATE PROCEDURE. Each step adds a column
-- only when information_schema shows it is missing.

-- orders.payment_method
SET @kb = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'payment_method'), 'SELECT 1',
  'ALTER TABLE orders ADD COLUMN payment_method ENUM(''S Pay Global'',''FPX'',''Dummy Card'') NOT NULL DEFAULT ''FPX'' AFTER order_status');
PREPARE kb_step FROM @kb; EXECUTE kb_step; DEALLOCATE PREPARE kb_step;

-- orders.postcode
SET @kb = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'postcode'), 'SELECT 1',
  'ALTER TABLE orders ADD COLUMN postcode CHAR(5) NOT NULL DEFAULT '''' AFTER delivery_address');
PREPARE kb_step FROM @kb; EXECUTE kb_step; DEALLOCATE PREPARE kb_step;

-- orders.city
SET @kb = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'city'), 'SELECT 1',
  'ALTER TABLE orders ADD COLUMN city VARCHAR(80) NOT NULL DEFAULT '''' AFTER postcode');
PREPARE kb_step FROM @kb; EXECUTE kb_step; DEALLOCATE PREPARE kb_step;

-- orders.state
SET @kb = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'state'), 'SELECT 1',
  'ALTER TABLE orders ADD COLUMN state VARCHAR(60) NOT NULL DEFAULT '''' AFTER city');
PREPARE kb_step FROM @kb; EXECUTE kb_step; DEALLOCATE PREPARE kb_step;

-- orders.updated_at
SET @kb = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'updated_at'), 'SELECT 1',
  'ALTER TABLE orders ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');
PREPARE kb_step FROM @kb; EXECUTE kb_step; DEALLOCATE PREPARE kb_step;

-- order_items.created_at
SET @kb = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'order_items' AND COLUMN_NAME = 'created_at'), 'SELECT 1',
  'ALTER TABLE order_items ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
PREPARE kb_step FROM @kb; EXECUTE kb_step; DEALLOCATE PREPARE kb_step;

-- Every status the order state machine uses, with the same default as schema.sql.
ALTER TABLE orders MODIFY order_status
  ENUM('Cart','Pending Payment','Confirmed','Processing','Completed','Cancelled','Failed')
  NOT NULL DEFAULT 'Pending Payment';

-- Simulated e-mail log written on every order status change and shown on the receipt.
-- No foreign keys here: older tables may use signed INT keys, which an UNSIGNED
-- foreign key would refuse. The application only reads it by order_id and user_id.
CREATE TABLE IF NOT EXISTS email_notifications (
  notification_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id         INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NOT NULL,
  subject          VARCHAR(255) NOT NULL,
  body             TEXT         NOT NULL,
  sent_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (notification_id),
  KEY idx_email_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
