-- Project1 · baseline schema v2.1 (MySQL 8.4 LTS; MySQL 8.0.16+ syntax).
-- The db.php installer selects the validated database and executes this complete DDL.
-- No DROP, TRUNCATE, disabled foreign keys, or data overwrites.
-- Business tables: 44. Laravel infrastructure tables: 8.
-- All business timestamps are stored in UTC. Status codes: docs/database.md.
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS `users` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NULL,
    email VARCHAR(255) NULL,
    password VARCHAR(255) NULL,
    remember_token VARCHAR(100) NULL,
    phone_verified_at DATETIME(6) NULL,
    email_verified_at DATETIME(6) NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_users_phone (phone),
    UNIQUE KEY uq_users_email (email),
    CHECK (phone IS NOT NULL OR email IS NOT NULL),
    CHECK (is_active IN (0,1))
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `roles` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(125) NOT NULL,
    guard_name VARCHAR(125) NOT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_roles_guard (name, guard_name)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permissions` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(125) NOT NULL,
    guard_name VARCHAR(125) NOT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_permissions_guard (name, guard_name)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `model_has_roles` (
    role_id BIGINT UNSIGNED NOT NULL,
    model_type VARCHAR(125) NOT NULL,
    model_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (role_id, model_id, model_type),
    KEY ix_model_roles (model_id, model_type),
    FOREIGN KEY (role_id) REFERENCES `roles` (id) ON DELETE CASCADE
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `model_has_permissions` (
    permission_id BIGINT UNSIGNED NOT NULL,
    model_type VARCHAR(125) NOT NULL,
    model_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (permission_id, model_id, model_type),
    KEY ix_model_permissions (model_id, model_type),
    FOREIGN KEY (permission_id) REFERENCES `permissions` (id) ON DELETE CASCADE
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_has_permissions` (
    permission_id BIGINT UNSIGNED NOT NULL,
    role_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (permission_id, role_id),
    KEY ix_role_permissions_role (role_id),
    FOREIGN KEY (permission_id) REFERENCES `permissions` (id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES `roles` (id) ON DELETE CASCADE
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `addresses` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    recipient_name VARCHAR(150) NULL,
    phone VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NULL,
    region VARCHAR(100) NOT NULL,
    district VARCHAR(100) NOT NULL,
    address VARCHAR(500) NOT NULL,
    landmark VARCHAR(255) NULL,
    is_default BOOLEAN NOT NULL DEFAULT FALSE,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    KEY ix_addresses_user_default (user_id, is_default),
    FOREIGN KEY (user_id) REFERENCES `users` (id) ON DELETE CASCADE,
    CHECK (is_default IN (0,1))
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `otp_codes` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    phone VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    code_hash VARCHAR(255) NOT NULL,
    purpose TINYINT UNSIGNED NOT NULL DEFAULT 1,
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    expires_at DATETIME(6) NOT NULL,
    verified_at DATETIME(6) NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    KEY ix_otp_phone_purpose (phone, purpose, expires_at),
    KEY ix_otp_expiry (expires_at)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `categories` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id BIGINT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    image VARCHAR(512) NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_categories_slug (slug),
    KEY ix_categories_parent_active (parent_id, is_active, sort_order),
    FOREIGN KEY (parent_id) REFERENCES `categories` (id)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `brands` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    logo VARCHAR(512) NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_brands_slug (slug)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `colors` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    hex_code CHAR(7) CHARACTER SET ascii COLLATE ascii_bin NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_colors_name (name)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sizes` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_sizes_name (name)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id BIGINT UNSIGNED NOT NULL,
    brand_id BIGINT UNSIGNED NULL,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    article VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    description TEXT NULL,
    base_price DECIMAL(18,2) NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    is_published BOOLEAN NOT NULL DEFAULT FALSE,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_products_article (article),
    UNIQUE KEY uq_products_slug (slug),
    KEY ix_products_catalog (category_id, is_published, is_active, id),
    KEY ix_products_brand (brand_id),
    FOREIGN KEY (category_id) REFERENCES `categories` (id),
    FOREIGN KEY (brand_id) REFERENCES `brands` (id) ON DELETE SET NULL,
    CHECK (base_price >= 0),
    CHECK (is_active IN (0,1) AND is_published IN (0,1))
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_colors` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id BIGINT UNSIGNED NOT NULL,
    color_id BIGINT UNSIGNED NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_product_color (product_id, color_id),
    FOREIGN KEY (product_id) REFERENCES `products` (id),
    FOREIGN KEY (color_id) REFERENCES `colors` (id)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_images` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_color_id BIGINT UNSIGNED NOT NULL,
    path VARCHAR(512) NOT NULL,
    alt_text VARCHAR(255) NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_primary BOOLEAN NOT NULL DEFAULT FALSE,
    primary_color_id BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN is_primary = 1 THEN product_color_id ELSE NULL END) VIRTUAL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_primary_color_image (primary_color_id),
    KEY ix_images_color_sort (product_color_id, sort_order, id),
    FOREIGN KEY (product_color_id) REFERENCES `product_colors` (id) ON DELETE CASCADE,
    CHECK (is_primary IN (0,1))
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_variants` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_color_id BIGINT UNSIGNED NOT NULL,
    pool_variant_id BIGINT UNSIGNED NULL,
    size_id BIGINT UNSIGNED NOT NULL,
    sku VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    barcode VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    price_override DECIMAL(18,2) NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_variant_color_size (product_color_id, size_id),
    UNIQUE KEY uq_variant_sku (sku),
    UNIQUE KEY uq_variant_barcode (barcode),
    KEY ix_variant_pool (pool_variant_id),
    FOREIGN KEY (product_color_id) REFERENCES `product_colors` (id),
    FOREIGN KEY (pool_variant_id) REFERENCES `product_variants` (id),
    FOREIGN KEY (size_id) REFERENCES `sizes` (id),
    CHECK (price_override IS NULL OR price_override >= 0),
    CHECK (is_active IN (0,1))
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_discounts` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id BIGINT UNSIGNED NOT NULL,
    type TINYINT UNSIGNED NOT NULL,
    value DECIMAL(18,2) NOT NULL,
    starts_at DATETIME(6) NOT NULL,
    ends_at DATETIME(6) NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    KEY ix_discounts_product_active (product_id, is_active, starts_at, ends_at),
    FOREIGN KEY (product_id) REFERENCES `products` (id),
    CHECK (type IN (1,2)),
    CHECK (value > 0 AND (type <> 1 OR value <= 100)),
    CHECK (ends_at IS NULL OR ends_at > starts_at)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventory` (
    product_variant_id BIGINT UNSIGNED PRIMARY KEY,
    quantity INT UNSIGNED NOT NULL DEFAULT 0,
    reserved_quantity INT UNSIGNED NOT NULL DEFAULT 0,
    offline_allocated_quantity INT UNSIGNED NOT NULL DEFAULT 0,
    average_cost DECIMAL(18,6) NULL DEFAULT NULL,
    is_legacy BOOLEAN NOT NULL DEFAULT FALSE,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    FOREIGN KEY (product_variant_id) REFERENCES `product_variants` (id),
    CHECK (reserved_quantity + offline_allocated_quantity <= quantity),
    CHECK (average_cost >= 0)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `suppliers` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NULL,
    address VARCHAR(500) NULL,
    notes TEXT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    KEY ix_suppliers_name (name)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stock_receipts` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid BINARY(16) NOT NULL,
    intake_hash BINARY(32) NULL,
    supplier_id BIGINT UNSIGNED NULL,
    reference_number VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    received_by BIGINT UNSIGNED NOT NULL,
    total_cost DECIMAL(18,2) NULL DEFAULT NULL,
    status TINYINT UNSIGNED NOT NULL DEFAULT 1,
    received_at DATETIME(6) NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_receipt_uuid (uuid),
    UNIQUE KEY uq_receipt_supplier_reference (supplier_id, reference_number),
    KEY ix_receipt_status_date (status, received_at),
    FOREIGN KEY (supplier_id) REFERENCES `suppliers` (id),
    FOREIGN KEY (received_by) REFERENCES `users` (id),
    CHECK (total_cost >= 0),
    CHECK (status IN (1,2,3))
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stock_receipt_items` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stock_receipt_id BIGINT UNSIGNED NOT NULL,
    product_variant_id BIGINT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_cost DECIMAL(18,6) NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    KEY ix_receipt_items (stock_receipt_id, product_variant_id),
    FOREIGN KEY (stock_receipt_id) REFERENCES `stock_receipts` (id),
    FOREIGN KEY (product_variant_id) REFERENCES `product_variants` (id),
    CHECK (quantity > 0),
    CHECK (unit_cost >= 0)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stock_movements` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid BINARY(16) NOT NULL,
    product_variant_id BIGINT UNSIGNED NOT NULL,
    type TINYINT UNSIGNED NOT NULL,
    quantity_change INT NOT NULL,
    unit_cost DECIMAL(18,6) NULL,
    reference_type VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
    reference_id BIGINT UNSIGNED NULL,
    user_id BIGINT UNSIGNED NULL,
    reason VARCHAR(255) NULL,
    occurred_at DATETIME(6) NOT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_stock_movement_uuid (uuid),
    KEY ix_stock_variant_date (product_variant_id, occurred_at, id),
    KEY ix_stock_reference (reference_type, reference_id),
    FOREIGN KEY (product_variant_id) REFERENCES `product_variants` (id),
    FOREIGN KEY (user_id) REFERENCES `users` (id),
    CHECK (quantity_change <> 0),
    CHECK (unit_cost >= 0),
    CHECK (type IN (1,2,3,4,5)),
    CHECK ((reference_type IS NULL) = (reference_id IS NULL))
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cash_registers` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_cash_register_code (code)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pos_devices` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid BINARY(16) NOT NULL,
    cash_register_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    last_synced_at DATETIME(6) NULL,
    last_sync_cursor BIGINT UNSIGNED NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_pos_device_uuid (uuid),
    UNIQUE KEY uq_pos_device_register (id, cash_register_id),
    FOREIGN KEY (cash_register_id) REFERENCES `cash_registers` (id)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cashier_sessions` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid BINARY(16) NOT NULL,
    cash_register_id BIGINT UNSIGNED NOT NULL,
    cashier_id BIGINT UNSIGNED NOT NULL,
    pos_device_id BIGINT UNSIGNED NOT NULL,
    opening_cash DECIMAL(18,2) NOT NULL DEFAULT 0,
    closing_cash DECIMAL(18,2) NULL,
    expected_cash DECIMAL(18,2) NULL,
    opened_at DATETIME(6) NOT NULL,
    closed_at DATETIME(6) NULL,
    status TINYINT UNSIGNED NOT NULL DEFAULT 1,
    open_register_id BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN status = 1 THEN cash_register_id ELSE NULL END) VIRTUAL,
    open_cashier_id BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN status = 1 THEN cashier_id ELSE NULL END) VIRTUAL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_cashier_session_uuid (uuid),
    UNIQUE KEY uq_open_register (open_register_id),
    UNIQUE KEY uq_open_cashier (open_cashier_id),
    KEY ix_cash_register_session_date (cash_register_id, opened_at),
    KEY ix_cashier_session_date (cashier_id, opened_at),
    FOREIGN KEY (cash_register_id) REFERENCES `cash_registers` (id),
    FOREIGN KEY (cashier_id) REFERENCES `users` (id),
    FOREIGN KEY (pos_device_id, cash_register_id) REFERENCES `pos_devices` (id, cash_register_id),
    CHECK (opening_cash >= 0 AND (closing_cash IS NULL OR closing_cash >= 0)),
    CHECK (status IN (1,2)),
    CHECK ((status = 1 AND closed_at IS NULL) OR (status = 2 AND closed_at IS NOT NULL AND closing_cash IS NOT NULL)),
    CHECK (closed_at IS NULL OR closed_at >= opened_at)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cash_movements` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid BINARY(16) NOT NULL,
    cashier_session_id BIGINT UNSIGNED NOT NULL,
    type TINYINT UNSIGNED NOT NULL,
    amount DECIMAL(18,2) NOT NULL,
    reason VARCHAR(255) NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    occurred_at DATETIME(6) NOT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_cash_movement_uuid (uuid),
    KEY ix_cash_movement_session_date (cashier_session_id, occurred_at),
    FOREIGN KEY (cashier_session_id) REFERENCES `cashier_sessions` (id),
    FOREIGN KEY (user_id) REFERENCES `users` (id),
    CHECK (type IN (1,2)),
    CHECK (amount > 0)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `offline_allocations` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid BINARY(16) NOT NULL,
    pos_device_id BIGINT UNSIGNED NOT NULL,
    product_variant_id BIGINT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    consumed_quantity INT UNSIGNED NOT NULL DEFAULT 0,
    unit_cost_snapshot DECIMAL(18,6) NULL,
    status TINYINT UNSIGNED NOT NULL DEFAULT 1,
    allocated_at DATETIME(6) NOT NULL,
    closed_at DATETIME(6) NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_offline_allocation_uuid (uuid),
    UNIQUE KEY uq_allocation_variant (id, product_variant_id),
    KEY ix_allocation_device_status (pos_device_id, status, product_variant_id),
    KEY ix_allocation_variant_status (product_variant_id, status),
    FOREIGN KEY (pos_device_id) REFERENCES `pos_devices` (id),
    FOREIGN KEY (product_variant_id) REFERENCES `product_variants` (id),
    CHECK (quantity > 0 AND consumed_quantity <= quantity),
    CHECK (unit_cost_snapshot >= 0),
    CHECK (status IN (1,2)),
    CHECK (closed_at IS NULL OR closed_at >= allocated_at)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pos_sync_operations` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid BINARY(16) NOT NULL,
    pos_device_id BIGINT UNSIGNED NOT NULL,
    sequence_number BIGINT UNSIGNED NOT NULL,
    operation_type TINYINT UNSIGNED NOT NULL,
    payload JSON NULL,
    payload_hash BINARY(32) NOT NULL,
    status TINYINT UNSIGNED NOT NULL DEFAULT 1,
    error_message VARCHAR(500) NULL,
    occurred_at DATETIME(6) NOT NULL,
    synced_at DATETIME(6) NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_pos_sync_uuid (uuid),
    UNIQUE KEY uq_pos_sync_sequence (pos_device_id, sequence_number),
    KEY ix_pos_sync_status (status, created_at),
    FOREIGN KEY (pos_device_id) REFERENCES `pos_devices` (id),
    CHECK (sequence_number > 0),
    CHECK (status IN (1,2,3))
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `carts` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    session_token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_cart_user (user_id),
    UNIQUE KEY uq_cart_session (session_token),
    FOREIGN KEY (user_id) REFERENCES `users` (id) ON DELETE CASCADE
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cart_items` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cart_id BIGINT UNSIGNED NOT NULL,
    product_variant_id BIGINT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_cart_variant (cart_id, product_variant_id),
    FOREIGN KEY (cart_id) REFERENCES `carts` (id) ON DELETE CASCADE,
    FOREIGN KEY (product_variant_id) REFERENCES `product_variants` (id),
    CHECK (quantity > 0)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orders` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid BINARY(16) NOT NULL,
    order_number VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    customer_id BIGINT UNSIGNED NULL,
    created_by BIGINT UNSIGNED NULL,
    cashier_session_id BIGINT UNSIGNED NULL,
    pos_sync_operation_id BIGINT UNSIGNED NULL,
    source TINYINT UNSIGNED NOT NULL,
    status TINYINT UNSIGNED NOT NULL DEFAULT 1,
    payment_condition TINYINT UNSIGNED NOT NULL,
    payment_status TINYINT UNSIGNED NOT NULL DEFAULT 0,
    subtotal DECIMAL(18,2) NOT NULL,
    discount_total DECIMAL(18,2) NOT NULL DEFAULT 0,
    delivery_fee DECIMAL(18,2) NOT NULL DEFAULT 0,
    total DECIMAL(18,2) NOT NULL,
    sold_at DATETIME(6) NULL,
    occurred_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    notes VARCHAR(500) NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_order_uuid (uuid),
    UNIQUE KEY uq_order_number (order_number),
    UNIQUE KEY uq_order_sync (pos_sync_operation_id),
    KEY ix_order_source_sold (source, sold_at),
    KEY ix_order_status_created (status, created_at),
    KEY ix_order_customer_created (customer_id, created_at),
    KEY ix_order_sold (sold_at, id),
    KEY ix_order_session (cashier_session_id, occurred_at),
    FOREIGN KEY (customer_id) REFERENCES `users` (id),
    FOREIGN KEY (created_by) REFERENCES `users` (id),
    FOREIGN KEY (cashier_session_id) REFERENCES `cashier_sessions` (id),
    FOREIGN KEY (pos_sync_operation_id) REFERENCES `pos_sync_operations` (id),
    CHECK (source IN (1,2,3)),
    CHECK (status BETWEEN 1 AND 8),
    CHECK (payment_condition IN (1,2,3)),
    CHECK (payment_status BETWEEN 0 AND 5),
    CHECK (subtotal >= 0 AND discount_total >= 0 AND discount_total <= subtotal AND delivery_fee >= 0 AND total = subtotal - discount_total + delivery_fee)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_items` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    line_number SMALLINT UNSIGNED NOT NULL,
    product_variant_id BIGINT UNSIGNED NOT NULL,
    offline_allocation_id BIGINT UNSIGNED NULL,
    product_name VARCHAR(255) NOT NULL,
    color_name VARCHAR(100) NOT NULL,
    size_name VARCHAR(50) NOT NULL,
    sku VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_price DECIMAL(18,2) NOT NULL,
    unit_cost DECIMAL(18,6) NULL,
    discount_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
    total DECIMAL(18,2) NOT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_order_line (order_id, line_number),
    UNIQUE KEY uq_order_item_variant (id, product_variant_id),
    UNIQUE KEY uq_order_item_order (id, order_id),
    KEY ix_order_item_variant_order (product_variant_id, order_id),
    FOREIGN KEY (order_id) REFERENCES `orders` (id),
    FOREIGN KEY (product_variant_id) REFERENCES `product_variants` (id),
    FOREIGN KEY (offline_allocation_id, product_variant_id) REFERENCES `offline_allocations` (id, product_variant_id),
    CHECK (line_number > 0 AND quantity > 0),
    CHECK (unit_price >= 0 AND unit_cost >= 0 AND discount_amount >= 0 AND discount_amount <= unit_price * quantity AND total = unit_price * quantity - discount_amount)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_status_histories` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    old_status TINYINT UNSIGNED NULL,
    new_status TINYINT UNSIGNED NOT NULL,
    changed_by BIGINT UNSIGNED NULL,
    notes VARCHAR(500) NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    KEY ix_order_history (order_id, created_at, id),
    FOREIGN KEY (order_id) REFERENCES `orders` (id),
    FOREIGN KEY (changed_by) REFERENCES `users` (id),
    CHECK (old_status IS NULL OR old_status BETWEEN 1 AND 8),
    CHECK (new_status BETWEEN 1 AND 8)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `deliveries` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    recipient_name VARCHAR(150) NOT NULL,
    phone VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    region VARCHAR(100) NOT NULL,
    district VARCHAR(100) NOT NULL,
    address VARCHAR(500) NOT NULL,
    landmark VARCHAR(255) NULL,
    customer_note VARCHAR(500) NULL,
    status TINYINT UNSIGNED NOT NULL DEFAULT 1,
    delivered_at DATETIME(6) NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_delivery_order (order_id),
    KEY ix_delivery_status (status, created_at),
    FOREIGN KEY (order_id) REFERENCES `orders` (id),
    CHECK (status BETWEEN 1 AND 5)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stock_reservations` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_item_id BIGINT UNSIGNED NOT NULL,
    product_variant_id BIGINT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    expires_at DATETIME(6) NOT NULL,
    status TINYINT UNSIGNED NOT NULL DEFAULT 1,
    released_at DATETIME(6) NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    KEY ix_reservations_expiry (status, expires_at),
    KEY ix_reservations_variant_status (product_variant_id, status),
    FOREIGN KEY (order_item_id, product_variant_id) REFERENCES `order_items` (id, product_variant_id),
    FOREIGN KEY (product_variant_id) REFERENCES `product_variants` (id),
    CHECK (quantity > 0),
    CHECK (status BETWEEN 1 AND 4)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `returns` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid BINARY(16) NOT NULL,
    order_id BIGINT UNSIGNED NOT NULL,
    processed_by BIGINT UNSIGNED NOT NULL,
    replacement_order_id BIGINT UNSIGNED NULL,
    type TINYINT UNSIGNED NOT NULL,
    reason VARCHAR(255) NOT NULL,
    status TINYINT UNSIGNED NOT NULL DEFAULT 1,
    total_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
    processed_at DATETIME(6) NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_return_uuid (uuid),
    UNIQUE KEY uq_return_replacement (replacement_order_id),
    UNIQUE KEY uq_return_order (id, order_id),
    KEY ix_returns_order_date (order_id, created_at),
    FOREIGN KEY (order_id) REFERENCES `orders` (id),
    FOREIGN KEY (processed_by) REFERENCES `users` (id),
    FOREIGN KEY (replacement_order_id) REFERENCES `orders` (id),
    CHECK (type IN (1,2)),
    CHECK (status BETWEEN 1 AND 3),
    CHECK (total_amount >= 0)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `return_items` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    return_id BIGINT UNSIGNED NOT NULL,
    order_id BIGINT UNSIGNED NOT NULL,
    order_item_id BIGINT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    refund_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
    `condition` TINYINT UNSIGNED NOT NULL,
    restock BOOLEAN NOT NULL DEFAULT FALSE,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_return_item (return_id, order_item_id),
    KEY ix_return_item_original (order_item_id, order_id),
    FOREIGN KEY (return_id, order_id) REFERENCES `returns` (id, order_id),
    FOREIGN KEY (order_item_id, order_id) REFERENCES `order_items` (id, order_id),
    CHECK (quantity > 0),
    CHECK (refund_amount >= 0),
    CHECK (`condition` IN (1,2)),
    CHECK (restock IN (0,1) AND (restock = 0 OR `condition` = 1))
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payments` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid BINARY(16) NOT NULL,
    order_id BIGINT UNSIGNED NOT NULL,
    cashier_session_id BIGINT UNSIGNED NULL,
    method TINYINT UNSIGNED NOT NULL,
    amount DECIMAL(18,2) NOT NULL,
    status TINYINT UNSIGNED NOT NULL DEFAULT 1,
    paid_at DATETIME(6) NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_payment_uuid (uuid),
    UNIQUE KEY uq_payment_order (id, order_id),
    KEY ix_payments_status_paid (status, paid_at),
    KEY ix_payments_session_date (cashier_session_id, paid_at),
    FOREIGN KEY (order_id) REFERENCES `orders` (id),
    FOREIGN KEY (cashier_session_id) REFERENCES `cashier_sessions` (id),
    CHECK (amount > 0),
    CHECK (method BETWEEN 1 AND 4),
    CHECK (status BETWEEN 1 AND 4)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payment_transactions` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payment_id BIGINT UNSIGNED NOT NULL,
    provider TINYINT UNSIGNED NOT NULL,
    external_transaction_id VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    status TINYINT UNSIGNED NOT NULL DEFAULT 1,
    metadata JSON NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_provider_transaction (provider, external_transaction_id),
    FOREIGN KEY (payment_id) REFERENCES `payments` (id),
    CHECK (provider IN (1,2)),
    CHECK (status BETWEEN 1 AND 4)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `refunds` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid BINARY(16) NOT NULL,
    payment_id BIGINT UNSIGNED NOT NULL,
    order_id BIGINT UNSIGNED NOT NULL,
    return_id BIGINT UNSIGNED NULL,
    cashier_session_id BIGINT UNSIGNED NULL,
    amount DECIMAL(18,2) NOT NULL,
    status TINYINT UNSIGNED NOT NULL DEFAULT 1,
    external_refund_id VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin NULL,
    refunded_at DATETIME(6) NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_refund_uuid (uuid),
    UNIQUE KEY uq_refund_payment_external (payment_id, external_refund_id),
    KEY ix_refunds_status_date (status, refunded_at),
    KEY ix_refunds_session_date (cashier_session_id, refunded_at),
    FOREIGN KEY (payment_id, order_id) REFERENCES `payments` (id, order_id),
    FOREIGN KEY (return_id, order_id) REFERENCES `returns` (id, order_id),
    FOREIGN KEY (cashier_session_id) REFERENCES `cashier_sessions` (id),
    CHECK (amount > 0),
    CHECK (status BETWEEN 1 AND 4)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `expense_categories` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description VARCHAR(500) NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_expense_category_name (name)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `expenses` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    expense_category_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    cashier_session_id BIGINT UNSIGNED NULL,
    amount DECIMAL(18,2) NOT NULL,
    description VARCHAR(500) NOT NULL,
    expense_date DATE NOT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    KEY ix_expenses_date (expense_date, id),
    KEY ix_expenses_category_date (expense_category_id, expense_date),
    FOREIGN KEY (expense_category_id) REFERENCES `expense_categories` (id),
    FOREIGN KEY (user_id) REFERENCES `users` (id),
    FOREIGN KEY (cashier_session_id) REFERENCES `cashier_sessions` (id),
    CHECK (amount > 0)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `settings` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `key` VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    value TEXT NOT NULL,
    type TINYINT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_settings_key (`key`),
    CHECK (type BETWEEN 1 AND 5)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_logs` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    action VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    subject_type VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    subject_id BIGINT UNSIGNED NULL,
    old_values JSON NULL,
    new_values JSON NULL,
    ip_address VARCHAR(45) CHARACTER SET ascii COLLATE ascii_bin NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    KEY ix_audit_subject (subject_type, subject_id, created_at),
    KEY ix_audit_user (user_id, created_at),
    KEY ix_audit_date (created_at, id),
    FOREIGN KEY (user_id) REFERENCES `users` (id),
    CHECK ((subject_type IS NULL) = (subject_id IS NULL))
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `migrations` (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    migration VARCHAR(255) NOT NULL,
    batch INT NOT NULL
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
    email VARCHAR(255) PRIMARY KEY,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sessions` (
    `id` VARCHAR(255) NOT NULL PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    payload LONGTEXT NOT NULL,
    last_activity INT NOT NULL,
    KEY sessions_user_id_index (user_id),
    KEY sessions_last_activity_index (last_activity)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache` (
    `key` VARCHAR(255) PRIMARY KEY,
    value MEDIUMTEXT NOT NULL,
    expiration INT NOT NULL,
    KEY ix_cache_expiration (expiration)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache_locks` (
    `key` VARCHAR(255) PRIMARY KEY,
    owner VARCHAR(255) NOT NULL,
    expiration INT NOT NULL,
    KEY ix_cache_locks_expiration (expiration)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `jobs` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    queue VARCHAR(255) NOT NULL,
    payload LONGTEXT NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL,
    reserved_at INT UNSIGNED NULL,
    available_at INT UNSIGNED NOT NULL,
    created_at INT UNSIGNED NOT NULL,
    KEY jobs_queue_index (queue)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `job_batches` (
    `id` VARCHAR(255) PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    total_jobs INT NOT NULL,
    pending_jobs INT NOT NULL,
    failed_jobs INT NOT NULL,
    failed_job_ids LONGTEXT NOT NULL,
    options MEDIUMTEXT NULL,
    cancelled_at INT NULL,
    created_at INT NOT NULL,
    finished_at INT NULL
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `failed_jobs` (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(255) NOT NULL UNIQUE,
    connection TEXT NOT NULL,
    queue TEXT NOT NULL,
    payload LONGTEXT NOT NULL,
    exception LONGTEXT NOT NULL,
    failed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
