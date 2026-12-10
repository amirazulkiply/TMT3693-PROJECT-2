-- KrafBorneo - Member 1 (Auth, Profile & Security)
-- Run once:  mysql -u root -p < database/01_users_auth.sql
-- Other members append their own tables in their own numbered files (02_..., 03_...).

CREATE DATABASE IF NOT EXISTS krafborneo
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE krafborneo;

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
) ENGINE=InnoDB;

-- Records every login attempt so repeated failures can be throttled.
CREATE TABLE IF NOT EXISTS login_attempts (
  attempt_id    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email         VARCHAR(100)    NOT NULL,
  ip_address    VARCHAR(45)     NOT NULL,
  success       TINYINT(1)      NOT NULL DEFAULT 0,
  attempted_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (attempt_id),
  KEY idx_attempts_lookup (email, ip_address, attempted_at)
) ENGINE=InnoDB;
