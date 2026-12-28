-- Management reports permission for new and existing installations.
INSERT INTO permissions (name, guard_name) VALUES ('reports.view', 'web')
ON DUPLICATE KEY UPDATE name = 'reports.view';

INSERT IGNORE INTO role_has_permissions (permission_id, role_id)
SELECT p.id, r.id FROM permissions p CROSS JOIN roles r
WHERE p.name = 'reports.view' AND p.guard_name = 'web' AND r.guard_name = 'web'
    AND r.name IN ('super_admin', 'manager', 'accountant');
