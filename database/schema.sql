-- KrafBorneo — complete database schema (all members, 12 tables)
--
-- One-shot setup for a fresh machine (XAMPP / MariaDB or MySQL 8):
--   1. this file              mysql -u root < database/schema.sql
--   2. catalogue seed data    mysql -u root < database/02_catalog_seed.sql
--   3. lecturer test accounts php database/seed_users.php
--
-- Every statement is "IF NOT EXISTS", so it is safe to run again and safe to run after
-- 01_users_auth.sql / 04_orders_checkout.sql. All keys are INT UNSIGNED so every FOREIGN KEY
-- matches its parent column exactly (a signed/unsigned mismatch makes MySQL refuse the table).
-- The database name must match DB_NAME in .env (default: krafborneo).

CREATE DATABASE IF NOT EXISTS krafborneo
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE krafborneo;

-- 1. USERS (Member 1) — same definition as 01_users_auth.sql
CREATE TABLE IF NOT EXISTS users (
  user_id        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  full_name      VARCHAR(100)  NOT NULL,
  email          VARCHAR(100)  NOT NULL,
  contact_no     VARCHAR(15)   NOT NULL,
  address        VARCHAR(200)  NOT NULL,
  postcode       CHAR(5)       NOT NULL,
  city           VARCHAR(60)   NOT NULL,
  state          VARCHAR(30)   NOT NULL,
  password_hash  VARCHAR(255)  NOT NULL,
  role           ENUM('member','admin')     NOT NULL DEFAULT 'member',
  status         ENUM('active','suspended') NOT NULL DEFAULT 'active',
  last_login_at  DATETIME      NULL,
  created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_email (email),
  CONSTRAINT chk_users_email_lower CHECK (email = LOWER(email)),
  CONSTRAINT chk_users_postcode    CHECK (postcode REGEXP '^[0-9]{5}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. LOGIN_ATTEMPTS (Member 1) — brute-force throttling
CREATE TABLE IF NOT EXISTS login_attempts (
  attempt_id    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email         VARCHAR(100)    NOT NULL,
  ip_address    VARCHAR(45)     NOT NULL,
  success       TINYINT(1)      NOT NULL DEFAULT 0,
  attempted_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (attempt_id),
  KEY idx_attempts_lookup (email, ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. CATEGORIES (Member 2 & 5)
CREATE TABLE IF NOT EXISTS categories (
  category_id    INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  category_name  VARCHAR(100)  NOT NULL,
  slug           VARCHAR(100)  NOT NULL,
  description    TEXT          NULL,
  is_active      TINYINT(1)    NOT NULL DEFAULT 1,
  PRIMARY KEY (category_id),
  UNIQUE KEY uq_categories_name (category_name),
  UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. PRODUCTS (Member 2 & 5)
CREATE TABLE IF NOT EXISTS products (
  product_id      INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  category_id     INT UNSIGNED   NOT NULL,
  product_name    VARCHAR(100)   NOT NULL,
  description     TEXT           NOT NULL,
  price_rm        DECIMAL(10,2)  NOT NULL,
  stock_qty       INT            NOT NULL DEFAULT 0,
  image_filename  VARCHAR(255)   NULL,
  is_available    TINYINT(1)     NOT NULL DEFAULT 1,
  PRIMARY KEY (product_id),
  UNIQUE KEY uq_product_per_category (product_name, category_id),
  KEY idx_products_category (category_id),
  CONSTRAINT chk_products_price CHECK (price_rm > 0),
  CONSTRAINT chk_products_stock CHECK (stock_qty >= 0),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories (category_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. TAGS (Member 2)
CREATE TABLE IF NOT EXISTS tags (
  tag_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tag_name  VARCHAR(50)  NOT NULL,
  PRIMARY KEY (tag_id),
  UNIQUE KEY uq_tags_name (tag_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. PRODUCT_TAGS — many-to-many (Member 2 & 5)
CREATE TABLE IF NOT EXISTS product_tags (
  product_id  INT UNSIGNED NOT NULL,
  tag_id      INT UNSIGNED NOT NULL,
  PRIMARY KEY (product_id, tag_id),
  KEY idx_product_tags_tag (tag_id),
  CONSTRAINT fk_product_tags_product FOREIGN KEY (product_id) REFERENCES products (product_id) ON DELETE CASCADE,
  CONSTRAINT fk_product_tags_tag     FOREIGN KEY (tag_id)     REFERENCES tags (tag_id)         ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. CARTS (Member 3) — user_id NULL + session_token for guest carts
CREATE TABLE IF NOT EXISTS carts (
  cart_id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id        INT UNSIGNED NULL,
  session_token  VARCHAR(255) NULL,
  updated_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (cart_id),
  KEY idx_carts_user (user_id),
  CONSTRAINT fk_carts_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. CART_ITEMS (Member 3)
CREATE TABLE IF NOT EXISTS cart_items (
  cart_item_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cart_id       INT UNSIGNED NOT NULL,
  product_id    INT UNSIGNED NOT NULL,
  quantity      INT UNSIGNED NOT NULL,
  added_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (cart_item_id),
  KEY idx_cart_items_cart (cart_id),
  CONSTRAINT chk_cart_items_qty CHECK (quantity > 0),
  CONSTRAINT fk_cart_items_cart    FOREIGN KEY (cart_id)    REFERENCES carts (cart_id)       ON DELETE CASCADE,
  CONSTRAINT fk_cart_items_product FOREIGN KEY (product_id) REFERENCES products (product_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. ORDERS (Member 4 & 7) — same definition as 04_orders_checkout.sql
CREATE TABLE IF NOT EXISTS orders (
  order_id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  user_id           INT UNSIGNED  NOT NULL,
  order_number      VARCHAR(32)   NOT NULL,
  order_status      ENUM('Cart','Pending Payment','Confirmed','Processing','Completed','Cancelled','Failed')
                                  NOT NULL DEFAULT 'Pending Payment',
  payment_method    ENUM('S Pay Global','FPX','Dummy Card') NOT NULL DEFAULT 'FPX',
  subtotal_rm       DECIMAL(10,2) NOT NULL,
  shipping_rm       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total_rm          DECIMAL(10,2) NOT NULL,
  delivery_address  VARCHAR(200)  NOT NULL,
  postcode          CHAR(5)       NOT NULL,
  city              VARCHAR(80)   NOT NULL,
  state             VARCHAR(60)   NOT NULL,
  created_at        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (order_id),
  UNIQUE KEY uq_orders_number (order_number),
  KEY idx_orders_user_status (user_id, order_status),
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users (user_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. ORDER_ITEMS (Member 4 & 7) — unit_price_snapshot preserves the price paid
CREATE TABLE IF NOT EXISTS order_items (
  order_item_id        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  order_id             INT UNSIGNED  NOT NULL,
  product_id           INT UNSIGNED  NOT NULL,
  quantity             INT UNSIGNED  NOT NULL,
  unit_price_snapshot  DECIMAL(10,2) NOT NULL,
  line_total_rm        DECIMAL(10,2) NOT NULL,
  created_at           TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (order_item_id),
  KEY idx_order_items_order (order_id),
  CONSTRAINT fk_order_items_order   FOREIGN KEY (order_id)   REFERENCES orders (order_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products (product_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. AUDIT_LOGS (Member 5 & 7) — PRICE_CHANGE, STOCK_CHANGE, ORDER_STATUS_CHANGE
CREATE TABLE IF NOT EXISTS audit_logs (
  log_id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_user_id  INT UNSIGNED NOT NULL,
  action_type    VARCHAR(50)  NOT NULL,
  target_id      INT UNSIGNED NOT NULL,
  old_value      TEXT         NULL,
  new_value      TEXT         NULL,
  reason         TEXT         NULL,
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (log_id),
  KEY idx_audit_action (action_type, created_at),
  CONSTRAINT fk_audit_admin FOREIGN KEY (admin_user_id) REFERENCES users (user_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. EMAIL_NOTIFICATIONS (Member 7) — simulated e-mail log shown on the receipt page
CREATE TABLE IF NOT EXISTS email_notifications (
  notification_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id         INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NOT NULL,
  subject          VARCHAR(255) NOT NULL,
  body             TEXT         NOT NULL,
  sent_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (notification_id),
  KEY idx_email_order (order_id),
  CONSTRAINT fk_email_order FOREIGN KEY (order_id) REFERENCES orders (order_id) ON DELETE CASCADE,
  CONSTRAINT fk_email_user  FOREIGN KEY (user_id)  REFERENCES users (user_id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
