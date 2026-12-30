-- Run once, with all Laravel/POS writers stopped, on a verified backup of an existing installation.
-- MySQL DDL auto-commits. Do not restart a partially applied upgrade; inspect the schema first.
ALTER TABLE product_variants ADD COLUMN pool_variant_id BIGINT UNSIGNED NULL AFTER product_color_id;
ALTER TABLE product_variants ADD KEY ix_variant_pool (pool_variant_id);
ALTER TABLE product_variants ADD CONSTRAINT fk_variant_pool FOREIGN KEY (pool_variant_id) REFERENCES product_variants (id);
ALTER TABLE inventory MODIFY average_cost DECIMAL(18,6) NULL DEFAULT NULL, ADD COLUMN is_legacy BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE stock_receipts MODIFY supplier_id BIGINT UNSIGNED NULL, MODIFY reference_number VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL, MODIFY total_cost DECIMAL(18,2) NULL DEFAULT NULL;
ALTER TABLE stock_receipts ADD COLUMN intake_hash BINARY(32) NULL AFTER uuid;
ALTER TABLE stock_receipt_items MODIFY unit_cost DECIMAL(18,6) NULL;
ALTER TABLE stock_movements MODIFY unit_cost DECIMAL(18,6) NULL;
ALTER TABLE offline_allocations MODIFY unit_cost_snapshot DECIMAL(18,6) NULL;
ALTER TABLE order_items MODIFY unit_cost DECIMAL(18,6) NULL;

CREATE TEMPORARY TABLE color_pool_upgrade AS
SELECT pv.product_color_id, MIN(pv.id) AS pool_id,
       SUM(COALESCE(i.quantity, 0)) AS quantity,
       SUM(COALESCE(i.reserved_quantity, 0)) AS reserved_quantity,
       SUM(COALESCE(i.offline_allocated_quantity, 0)) AS offline_allocated_quantity,
       CASE WHEN SUM(CASE WHEN i.quantity > 0 AND i.average_cost IS NULL THEN 1 ELSE 0 END) > 0 THEN NULL
            WHEN SUM(COALESCE(i.quantity, 0)) = 0 THEN NULL
            ELSE ROUND(SUM(i.quantity * i.average_cost) / SUM(i.quantity), 6) END AS average_cost
FROM product_variants pv LEFT JOIN inventory i ON i.product_variant_id = pv.id
GROUP BY pv.product_color_id;
ALTER TABLE color_pool_upgrade ADD PRIMARY KEY (product_color_id);
UPDATE product_variants pv JOIN color_pool_upgrade p ON p.product_color_id = pv.product_color_id SET pv.pool_variant_id = p.pool_id;
INSERT INTO inventory (product_variant_id, quantity, reserved_quantity, offline_allocated_quantity, average_cost)
SELECT pool_id, quantity, reserved_quantity, offline_allocated_quantity, average_cost FROM color_pool_upgrade WHERE 1
ON DUPLICATE KEY UPDATE quantity = VALUES(quantity), reserved_quantity = VALUES(reserved_quantity),
    offline_allocated_quantity = VALUES(offline_allocated_quantity), average_cost = VALUES(average_cost);
UPDATE inventory i JOIN product_variants pv ON pv.id = i.product_variant_id
SET i.is_legacy = (pv.id <> pv.pool_variant_id);
DROP TEMPORARY TABLE color_pool_upgrade;
UPDATE settings SET value = '2.2.0' WHERE `key` = 'schema.version' AND value = '2.1.0';
