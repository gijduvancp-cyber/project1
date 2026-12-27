-- Required configuration and RBAC records (not demo data).
-- db.php executes this once, inside a transaction.
INSERT INTO roles (name, guard_name) VALUES
('super_admin','web'), ('manager','web'), ('cashier','web'),
('warehouse_manager','web'), ('accountant','web'), ('customer','web');

INSERT INTO permissions (name, guard_name) VALUES
('admin.access','web'), ('products.manage','web'), ('inventory.manage','web'),
('orders.manage','web'), ('pos.sell','web'), ('returns.manage','web'),
('finance.view','web'), ('finance.manage','web'), ('users.manage','web');

INSERT INTO role_has_permissions (permission_id, role_id)
SELECT p.id, r.id FROM permissions p CROSS JOIN roles r
WHERE p.guard_name='web' AND r.guard_name='web' AND (
    r.name='super_admin'
    OR (r.name='manager' AND p.name IN ('admin.access','products.manage','inventory.manage','orders.manage','returns.manage','finance.view'))
    OR (r.name='cashier' AND p.name IN ('pos.sell','returns.manage'))
    OR (r.name='warehouse_manager' AND p.name IN ('admin.access','inventory.manage'))
    OR (r.name='accountant' AND p.name IN ('admin.access','finance.view','finance.manage'))
);

INSERT INTO settings (`key`, value, type) VALUES
('store.currency','UZS',1),
('store.timezone','Asia/Tashkent',1),
('inventory.cost_policy','weighted_average',1),
('inventory.reservation.prepaid_minutes','15',2),
('inventory.reservation.cod_minutes','60',2),
('auth.otp.ttl_seconds','300',2),
('auth.otp.max_attempts','5',2),
('pos.offline.enabled','true',5),
('pos.offline.cost_policy','allocation_snapshot_pending_accounting_validation',1);
