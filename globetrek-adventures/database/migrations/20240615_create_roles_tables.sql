CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS role_permissions (
    role_id INT NOT NULL,
    resource VARCHAR(100) NOT NULL,
    action VARCHAR(50) NOT NULL,
    PRIMARY KEY (role_id, resource, action),
    CONSTRAINT fk_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed default roles
INSERT INTO roles (name, description) VALUES
    ('admin', 'Full system administrator'),
    ('staff', 'Operational staff / guide'),
    ('customer', 'End‑customer user')
    ON DUPLICATE KEY UPDATE name=name;

-- Seed permissions (resource:action pairs). For brevity we grant broad access per role.
-- Admin can * on all resources
INSERT INTO role_permissions (role_id, resource, action)
SELECT r.id, '*', '*'
FROM roles r WHERE r.name = 'admin' ON DUPLICATE KEY UPDATE role_id=role_id;

-- Staff permissions
INSERT INTO role_permissions (role_id, resource, action) VALUES
    ((SELECT id FROM roles WHERE name='staff'), 'package', 'manage'),
    ((SELECT id FROM roles WHERE name='staff'), 'booking', 'manage'),
    ((SELECT id FROM roles WHERE name='staff'), 'hotel', 'manage'),
    ((SELECT id FROM roles WHERE name='staff'), 'transport', 'manage'),
    ((SELECT id FROM roles WHERE name='staff'), 'inquiry', 'manage'),
    ((SELECT id FROM roles WHERE name='staff'), 'review', 'moderate')
    ON DUPLICATE KEY UPDATE role_id=role_id;

-- Customer permissions
INSERT INTO role_permissions (role_id, resource, action) VALUES
    ((SELECT id FROM roles WHERE name='customer'), 'dashboard', 'view'),
    ((SELECT id FROM roles WHERE name='customer'), 'booking', 'view'),
    ((SELECT id FROM roles WHERE name='customer'), 'wishlist', 'view'),
    ((SELECT id FROM roles WHERE name='customer'), 'profile', 'view')
    ON DUPLICATE KEY UPDATE role_id=role_id;
