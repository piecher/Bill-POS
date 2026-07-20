-- ============================================================
-- SHOP BILLING — Simple Purchase-Based POS
-- Adapted from the AROMA Cafe Billing system for a general
-- retail/mobile shop: no recipes, no kitchen, no wastage.
-- A purchase entry both creates the product (if new) and adds
-- its stock; a sale deducts directly from that same stock.
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- USERS
-- Roles: 'admin' or 'cashier'. Add as many cashier accounts as
-- you have cashiers (cashier1, cashier2, ...) — all share the
-- same 'cashier' role/permissions.
-- ============================================================
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `username`   VARCHAR(50)  UNIQUE NOT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `role`       ENUM('admin','cashier') NOT NULL DEFAULT 'cashier',
  `full_name`  VARCHAR(100) NOT NULL,
  `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SETTINGS
-- ============================================================
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `id`             INT AUTO_INCREMENT PRIMARY KEY,
  `setting_key`    VARCHAR(50) UNIQUE NOT NULL,
  `setting_value`  TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- PRODUCTS
-- Merges the old "menu items" + "ingredients" idea into one:
-- the thing you buy IS the thing you sell. stock_qty is the
-- single live running balance — increased by purchases,
-- decreased by sales directly (no recipe/BOM layer). See
-- stock_ledger for the full movement history.
-- ============================================================
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id`              INT AUTO_INCREMENT PRIMARY KEY,
  `product_name`    VARCHAR(150)   NOT NULL,
  `unit`            ENUM('PCS','KG','GRAM','LITRE','ML','POCKET','BOX') NOT NULL DEFAULT 'PCS',
  `selling_price`   DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
  `purchase_price`  DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
  `purchase_qty`    DECIMAL(10,3)  NOT NULL DEFAULT 1.000,
  `cost_per_unit`   DECIMAL(12,4)  NOT NULL DEFAULT 0.0000,
  `stock_qty`       DECIMAL(12,3)  NOT NULL DEFAULT 0.000,
  `is_active`       TINYINT(1)     NOT NULL DEFAULT 1,
  `created_at`      TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_product_name_unit` (`product_name`,`unit`),
  KEY `idx_product_name` (`product_name`),
  KEY `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- PURCHASES
-- Linked to a real product so buying stock and selling stock
-- both move the same number. product_id is nullable only so
-- very old/legacy rows don't break; new entries always set it.
-- ============================================================
DROP TABLE IF EXISTS `purchases`;
CREATE TABLE `purchases` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `purchase_id`   VARCHAR(20)   UNIQUE NOT NULL,
  `item_name`     VARCHAR(150)  NOT NULL,
  `product_id`    INT           DEFAULT NULL,
  `qty`           DECIMAL(10,3) NOT NULL,
  `unit`          ENUM('PCS','KG','GRAM','LITRE','ML','POCKET','BOX') NOT NULL DEFAULT 'PCS',
  `price`         DECIMAL(10,2) NOT NULL,
  `total`         DECIMAL(10,2) NOT NULL,
  `purchase_date` DATE          NOT NULL,
  `purchase_from` VARCHAR(100)  DEFAULT NULL,
  `created_by`    INT           DEFAULT NULL,
  `created_at`    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_date` (`purchase_date`),
  INDEX `idx_purchases_item` (`item_name`),
  INDEX `idx_purchases_product` (`product_id`),
  CONSTRAINT `fk_purchase_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- BILLS
-- Simple over-the-counter sale: no dine-in/table/kitchen concept.
-- ============================================================
DROP TABLE IF EXISTS `bills`;
CREATE TABLE `bills` (
  `id`             INT AUTO_INCREMENT PRIMARY KEY,
  `bill_no`        VARCHAR(20)   UNIQUE NOT NULL,
  `subtotal`       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `discount`       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `grand_total`    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_mode`   ENUM('CASH','UPI') NOT NULL DEFAULT 'CASH',
  `received_cash`  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `change_given`   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status`         ENUM('completed','cancelled') NOT NULL DEFAULT 'completed',
  `cancel_reason`  TEXT          DEFAULT NULL,
  `cancelled_by`   INT           DEFAULT NULL,
  `created_by`     INT           DEFAULT NULL,
  `created_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `completed_at`   DATETIME      DEFAULT NULL,
  `updated_at`     TIMESTAMP     NULL DEFAULT NULL,
  INDEX `idx_status`   (`status`),
  INDEX `idx_date`     (`created_at`),
  INDEX `idx_bill_no`  (`bill_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- BILL ITEMS
-- ============================================================
DROP TABLE IF EXISTS `bill_items`;
CREATE TABLE `bill_items` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `bill_id`    INT           NOT NULL,
  `product_id` INT           DEFAULT NULL,
  `item_name`  VARCHAR(150)  NOT NULL,
  `qty`        DECIMAL(10,2) NOT NULL,
  `price`      DECIMAL(10,2) NOT NULL,
  `total`      DECIMAL(10,2) NOT NULL,
  INDEX `idx_bill_id` (`bill_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- BILL EDIT LOG
-- ============================================================
DROP TABLE IF EXISTS `bill_edit_log`;
CREATE TABLE `bill_edit_log` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `bill_id`    INT NOT NULL,
  `bill_no`    VARCHAR(20) NOT NULL,
  `edited_by`  INT DEFAULT NULL,
  `old_total`  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `new_total`  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `changes`    TEXT,
  `reason`     VARCHAR(255) DEFAULT NULL,
  `edited_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_bill_id` (`bill_id`),
  INDEX `idx_edited_at` (`edited_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- STOCK LEDGER
-- Single source of truth for every stock movement: purchases add,
-- sales subtract, edits/cancels reverse. products.stock_qty is
-- always just the running sum of this table for that product.
-- ============================================================
DROP TABLE IF EXISTS `stock_ledger`;
CREATE TABLE `stock_ledger` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `product_id`    INT NOT NULL,
  `change_qty`    DECIMAL(12,3) NOT NULL COMMENT 'positive = added to stock, negative = removed',
  `reason`        ENUM('PURCHASE','SALE','SALE_REVERSAL','ADJUSTMENT') NOT NULL,
  `ref_type`      VARCHAR(30) DEFAULT NULL COMMENT 'e.g. purchase, bill, purchase_reversal',
  `ref_id`        INT DEFAULT NULL COMMENT 'purchases.id or bills.id',
  `note`          VARCHAR(255) DEFAULT NULL,
  `created_by`    INT DEFAULT NULL,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_product` (`product_id`),
  KEY `idx_reason` (`reason`),
  KEY `idx_ref` (`ref_type`,`ref_id`),
  KEY `idx_created` (`created_at`),
  CONSTRAINT `fk_ledger_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- BILL STOCK DEDUCTIONS
-- Idempotency guard: makes sure a bill's stock is only ever
-- deducted once, and lets it be safely reversed + redone if the
-- bill gets edited.
-- ============================================================
DROP TABLE IF EXISTS `bill_stock_deductions`;
CREATE TABLE `bill_stock_deductions` (
  `bill_id`     INT NOT NULL PRIMARY KEY,
  `deducted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_deduction_bill` FOREIGN KEY (`bill_id`) REFERENCES `bills`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- COUNTERS
-- Atomic, race-safe number generation for bill_no / purchase_id.
-- One row per day per counter type. Incrementing this row (via
-- INSERT ... ON DUPLICATE KEY UPDATE) takes a row lock in InnoDB,
-- so two cashiers hitting "new bill" at the same instant can never
-- be handed the same number — the second one simply waits a few
-- milliseconds for the row lock and gets the next one.
-- ============================================================
DROP TABLE IF EXISTS `counters`;
CREATE TABLE `counters` (
  `counter_key` VARCHAR(20) NOT NULL PRIMARY KEY COMMENT 'e.g. BILL-090726, PUR-090726',
  `last_no`     INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- EMPLOYEES / SALARY PAYMENTS
-- ============================================================
DROP TABLE IF EXISTS `employees`;
CREATE TABLE `employees` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `emp_name` VARCHAR(100) NOT NULL,
    `designation` VARCHAR(100) NOT NULL,
    `salary` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `joining_date` DATE NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `salary_payments`;
CREATE TABLE `salary_payments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `emp_id` INT NOT NULL,
    `emp_name` VARCHAR(100) NOT NULL,
    `basic_salary` DECIMAL(10,2) NOT NULL,
    `paid_amount` DECIMAL(10,2) NOT NULL,
    `payment_date` DATE NOT NULL,
    `remarks` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`emp_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- EXPENSE CATEGORIES / EXPENSES
-- ============================================================
DROP TABLE IF EXISTS `expense_categories`;
CREATE TABLE `expense_categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_name` VARCHAR(100) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `expenses`;
CREATE TABLE `expenses` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT NOT NULL,
    `category_name` VARCHAR(100) NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `expense_date` DATE NOT NULL,
    `remarks` VARCHAR(255),
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `expense_categories`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- PRINTER SETTINGS
-- ============================================================
DROP TABLE IF EXISTS `printer_settings`;
CREATE TABLE `printer_settings` (
  `id`           INT AUTO_INCREMENT PRIMARY KEY,
  `user_id`      INT          NOT NULL UNIQUE,
  `printer_name` VARCHAR(255) NOT NULL,
  `is_default`   TINYINT(1)   NOT NULL DEFAULT 1,
  `updated_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- ERROR LOGS
-- ============================================================
DROP TABLE IF EXISTS `error_logs`;
CREATE TABLE `error_logs` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `user_id`       INT          DEFAULT NULL,
  `error_type`    VARCHAR(100) NOT NULL DEFAULT 'ERROR',
  `error_message` TEXT         NOT NULL,
  `page_url`      VARCHAR(255) DEFAULT NULL,
  `is_resolved`   TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_resolved` (`is_resolved`),
  INDEX `idx_date`     (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- BACKUP LOG
-- ============================================================
DROP TABLE IF EXISTS `backup_log`;
CREATE TABLE `backup_log` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `backup_file` VARCHAR(255) NOT NULL,
  `backup_type` ENUM('manual','auto') NOT NULL DEFAULT 'auto',
  `status`      ENUM('success','failed') NOT NULL DEFAULT 'success',
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- DEFAULT DATA
-- ============================================================

-- Users (default password: "password" — change this immediately)
INSERT INTO `users` (`username`, `password`, `role`, `full_name`) VALUES
('admin',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',   'Administrator'),
('cashier1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'cashier', 'Cashier One'),
('cashier2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'cashier', 'Cashier Two');

-- Settings — edit these to your shop's details in Admin > Settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('cafe_name',           'My Mobile Shop'),
('cafe_slogan',         'Best Deals, Best Service'),
('cafe_address',        'Your Shop Address Here'),
('cafe_mobile',         '+91 9876543210'),
('backup_time',         '23:00'),
('serial_key',          'UNLICENSED'),
('serial_verified',     '0');

-- No default products — add stock via Purchase Entry; the first
-- purchase of a product name also creates it in the product list.
