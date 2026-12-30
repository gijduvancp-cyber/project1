-- Fictional examples only. Run through db.php on a new development database.
-- All sample users are disabled; no passwords, API keys, or real phone numbers.
SET @demo_now = UTC_TIMESTAMP(6);
SET @demo_sale = @demo_now - INTERVAL 1 DAY;

INSERT INTO users (name, email, is_active) VALUES ('Demo cashier', 'cashier@example.invalid', 0);
SET @cashier = LAST_INSERT_ID();
INSERT INTO users (name, phone, email, is_active) VALUES ('Demo customer', '+12025550101', 'customer@example.invalid', 0);
SET @customer = LAST_INSERT_ID();
INSERT INTO model_has_roles (role_id, model_type, model_id)
SELECT id, 'user', @cashier FROM roles WHERE name='cashier' AND guard_name='web';
INSERT INTO model_has_roles (role_id, model_type, model_id)
SELECT id, 'user', @customer FROM roles WHERE name='customer' AND guard_name='web';

INSERT INTO categories (name, slug, is_active) VALUES ('Futbolkalar', 'demo-t-shirts', 1);
SET @category = LAST_INSERT_ID();
INSERT INTO brands (name, slug) VALUES ('Example Basics', 'demo-example-basics');
SET @brand = LAST_INSERT_ID();
INSERT INTO colors (name, hex_code) VALUES ('Qora', '#171717'), ('Oq', '#FFFFFF');
SELECT id INTO @black FROM colors WHERE name='Qora';
SELECT id INTO @white FROM colors WHERE name='Oq';
INSERT INTO sizes (name, sort_order) VALUES ('S',10), ('M',20), ('L',30);
SELECT id INTO @s FROM sizes WHERE name='S';
SELECT id INTO @m FROM sizes WHERE name='M';
SELECT id INTO @l FROM sizes WHERE name='L';

INSERT INTO products (category_id, brand_id, name, slug, article, description, base_price, is_active, is_published)
VALUES (@category, @brand, 'Demo Classic T-shirt', 'demo-classic-t-shirt', 'DEMO-TS-001',
'Fictional sample product for database testing. Product photos can be uploaded later.', 150000, 1, 1);
SET @product = LAST_INSERT_ID();
INSERT INTO product_colors (product_id, color_id, sort_order) VALUES (@product,@black,1);
SET @black_color = LAST_INSERT_ID();
INSERT INTO product_colors (product_id, color_id, sort_order) VALUES (@product,@white,2);
SET @white_color = LAST_INSERT_ID();

INSERT INTO product_variants (product_color_id,size_id,sku,barcode,price_override) VALUES
(@black_color,@s,'DEMO-TS-BK-S','DEMO0001',NULL),
(@black_color,@m,'DEMO-TS-BK-M','DEMO0002',NULL),
(@black_color,@l,'DEMO-TS-BK-L','DEMO0003',170000),
(@white_color,@s,'DEMO-TS-WH-S','DEMO0004',NULL),
(@white_color,@m,'DEMO-TS-WH-M','DEMO0005',NULL),
(@white_color,@l,'DEMO-TS-WH-L','DEMO0006',NULL);
SELECT id INTO @sale_variant FROM product_variants WHERE sku='DEMO-TS-BK-S';
SELECT id INTO @reserved_variant FROM product_variants WHERE sku='DEMO-TS-WH-M';
INSERT INTO product_discounts (product_id,type,value,starts_at,ends_at,is_active)
VALUES (@product,1,10,@demo_now - INTERVAL 7 DAY,@demo_now + INTERVAL 7 DAY,1);

INSERT INTO inventory (product_variant_id,quantity,average_cost)
SELECT pv.id, 0, 0 FROM product_variants pv
JOIN product_colors pc ON pc.id=pv.product_color_id WHERE pc.product_id=@product;

INSERT INTO suppliers (name,notes) VALUES ('Demo supplier','Fictional example; no real supplier contact data.');
SET @supplier = LAST_INSERT_ID();
INSERT INTO stock_receipts (uuid,supplier_id,reference_number,received_by,total_cost,status,received_at)
VALUES (UNHEX(REPLACE(UUID(), '-', '')),@supplier,'DEMO-RECEIPT-001',@cashier,2720000,2,@demo_sale - INTERVAL 1 DAY);
SET @receipt = LAST_INSERT_ID();
INSERT INTO stock_receipt_items (stock_receipt_id,product_variant_id,quantity,unit_cost)
SELECT @receipt,id,CASE sku WHEN 'DEMO-TS-BK-S' THEN 10 WHEN 'DEMO-TS-BK-L' THEN 7 WHEN 'DEMO-TS-WH-S' THEN 5 WHEN 'DEMO-TS-WH-M' THEN 8 ELSE 4 END,80000
FROM product_variants WHERE sku IN ('DEMO-TS-BK-S','DEMO-TS-BK-L','DEMO-TS-WH-S','DEMO-TS-WH-M','DEMO-TS-WH-L');
UPDATE inventory i JOIN stock_receipt_items sri ON sri.product_variant_id=i.product_variant_id AND sri.stock_receipt_id=@receipt
SET i.quantity=sri.quantity,i.average_cost=sri.unit_cost;
INSERT INTO stock_movements (uuid,product_variant_id,type,quantity_change,unit_cost,reference_type,reference_id,user_id,occurred_at)
SELECT UNHEX(REPLACE(UUID(), '-', '')),product_variant_id,1,quantity,unit_cost,'stock_receipt_item',id,@cashier,@demo_sale - INTERVAL 1 DAY
FROM stock_receipt_items WHERE stock_receipt_id=@receipt;

INSERT INTO cash_registers (name,code,is_active) VALUES ('Demo register','DEMO-POS',0);
SET @register = LAST_INSERT_ID();
INSERT INTO pos_devices (uuid,cash_register_id,name,last_synced_at,is_active)
VALUES (UNHEX(REPLACE(UUID(), '-', '')),@register,'Demo POS device',@demo_sale,0);
SET @device = LAST_INSERT_ID();
INSERT INTO cashier_sessions (uuid,cash_register_id,cashier_id,pos_device_id,opening_cash,closing_cash,expected_cash,opened_at,closed_at,status)
VALUES (UNHEX(REPLACE(UUID(), '-', '')),@register,@cashier,@device,100000,235000,235000,@demo_sale - INTERVAL 1 HOUR,@demo_sale + INTERVAL 1 HOUR,2);
SET @session = LAST_INSERT_ID();

INSERT INTO orders (uuid,order_number,created_by,cashier_session_id,source,status,payment_condition,payment_status,subtotal,discount_total,delivery_fee,total,sold_at,occurred_at,created_at)
VALUES (UNHEX(REPLACE(UUID(), '-', '')),'DEMO-POS-001',@cashier,@session,3,5,3,3,150000,15000,0,135000,@demo_sale,@demo_sale,@demo_sale);
SET @sale = LAST_INSERT_ID();
INSERT INTO order_items (order_id,line_number,product_variant_id,product_name,color_name,size_name,sku,quantity,unit_price,unit_cost,discount_amount,total)
VALUES (@sale,1,@sale_variant,'Demo Classic T-shirt','Qora','S','DEMO-TS-BK-S',1,150000,80000,15000,135000);
SET @sale_item = LAST_INSERT_ID();
UPDATE inventory SET quantity=quantity-1 WHERE product_variant_id=@sale_variant;
INSERT INTO stock_movements (uuid,product_variant_id,type,quantity_change,unit_cost,reference_type,reference_id,user_id,occurred_at)
VALUES (UNHEX(REPLACE(UUID(), '-', '')),@sale_variant,2,-1,80000,'order_item',@sale_item,@cashier,@demo_sale);
INSERT INTO order_status_histories (order_id,old_status,new_status,changed_by,created_at)
VALUES (@sale,NULL,5,@cashier,@demo_sale);
INSERT INTO payments (uuid,order_id,cashier_session_id,method,amount,status,paid_at)
VALUES (UNHEX(REPLACE(UUID(), '-', '')),@sale,@session,1,135000,2,@demo_sale);

INSERT INTO orders (uuid,order_number,customer_id,source,status,payment_condition,payment_status,subtotal,discount_total,delivery_fee,total)
VALUES (UNHEX(REPLACE(UUID(), '-', '')),'DEMO-WEB-001',@customer,1,1,1,0,150000,15000,20000,155000);
SET @online = LAST_INSERT_ID();
INSERT INTO order_items (order_id,line_number,product_variant_id,product_name,color_name,size_name,sku,quantity,unit_price,unit_cost,discount_amount,total)
VALUES (@online,1,@reserved_variant,'Demo Classic T-shirt','Oq','M','DEMO-TS-WH-M',1,150000,80000,15000,135000);
SET @online_item = LAST_INSERT_ID();
INSERT INTO stock_reservations (order_item_id,product_variant_id,quantity,expires_at,status)
VALUES (@online_item,@reserved_variant,1,@demo_now + INTERVAL 15 MINUTE,1);
UPDATE inventory SET reserved_quantity=reserved_quantity+1 WHERE product_variant_id=@reserved_variant;
INSERT INTO order_status_histories (order_id,old_status,new_status) VALUES (@online,NULL,1);
INSERT INTO deliveries (order_id,recipient_name,phone,region,district,address,customer_note,status)
VALUES (@online,'Demo customer','+12025550101','Demo region','Demo district','Fictional demo address','Not a real delivery.',1);

INSERT INTO expense_categories (name,description) VALUES ('Demo utilities','Fictional expense example');
SET @expense_category = LAST_INSERT_ID();
INSERT INTO expenses (expense_category_id,user_id,amount,description,expense_date)
VALUES (@expense_category,@cashier,10000,'Demo expense only',DATE(@demo_sale));

INSERT INTO audit_logs (user_id,action,subject_type,subject_id,new_values)
VALUES (@cashier,'demo.seed','product',@product,JSON_OBJECT('example_only',true));
CREATE TEMPORARY TABLE color_pool_seed AS
SELECT pv.product_color_id, MIN(pv.id) AS pool_id,
       SUM(COALESCE(i.quantity, 0)) AS quantity,
       SUM(COALESCE(i.reserved_quantity, 0)) AS reserved_quantity,
       SUM(COALESCE(i.offline_allocated_quantity, 0)) AS offline_allocated_quantity,
       CASE WHEN SUM(COALESCE(i.quantity, 0)) = 0 THEN NULL
            ELSE ROUND(SUM(i.quantity * i.average_cost) / SUM(i.quantity), 6) END AS average_cost
FROM product_variants pv LEFT JOIN inventory i ON i.product_variant_id = pv.id
GROUP BY pv.product_color_id;
ALTER TABLE color_pool_seed ADD PRIMARY KEY (product_color_id);
UPDATE product_variants pv JOIN color_pool_seed p ON p.product_color_id = pv.product_color_id SET pv.pool_variant_id = p.pool_id;
UPDATE inventory i JOIN color_pool_seed p ON p.pool_id = i.product_variant_id
SET i.quantity = p.quantity, i.reserved_quantity = p.reserved_quantity,
    i.offline_allocated_quantity = p.offline_allocated_quantity, i.average_cost = p.average_cost;
UPDATE inventory i JOIN product_variants pv ON pv.id = i.product_variant_id
SET i.is_legacy = (pv.id <> pv.pool_variant_id);
DROP TEMPORARY TABLE color_pool_seed;
