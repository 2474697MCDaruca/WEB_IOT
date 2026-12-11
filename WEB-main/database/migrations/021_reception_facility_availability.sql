INSERT IGNORE INTO permissions(name) VALUES ('facilities.availability');

INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id
FROM roles r
JOIN permissions p ON p.name='facilities.availability'
WHERE r.name='receptionist';
