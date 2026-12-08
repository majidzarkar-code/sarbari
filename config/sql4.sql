CREATE TABLE IF NOT EXISTS cargo_offers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cargo_id INT NOT NULL,
    driver_id INT NOT NULL,
    price DECIMAL(15,0) NOT NULL,
    description TEXT NULL,
    status ENUM('pending', 'accepted', 'rejected') DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cargo_id) REFERENCES cargos(id) ON DELETE CASCADE,
    FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE CASCADE
);
ALTER TABLE cargos ADD COLUMN assigned_at DATETIME NULL AFTER assigned_driver_id;