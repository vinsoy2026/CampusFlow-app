-- In phpMyAdmin, import this file from the Home screen.
-- Use a new database name if campusflow_demo already belongs to another project.
CREATE DATABASE IF NOT EXISTS campusflow_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE campusflow_demo;

CREATE TABLE IF NOT EXISTS offices (
    id INT UNSIGNED PRIMARY KEY,
    name VARCHAR(60) NOT NULL,
    prefix CHAR(1) NOT NULL UNIQUE,
    minutes_each SMALLINT UNSIGNED NOT NULL,
    paused TINYINT(1) NOT NULL DEFAULT 0,
    last_number INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

INSERT IGNORE INTO offices (id,name,prefix,minutes_each) VALUES
    (1, 'Registrar', 'R', 4), (2, 'Cashier', 'C', 3),
    (3, 'Clinic', 'H', 8), (4, 'Document requests', 'D', 5);

CREATE TABLE IF NOT EXISTS tickets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    office_id INT UNSIGNED NOT NULL,
    number INT UNSIGNED NOT NULL,
    state ENUM('waiting','called','done','cancelled','missed') NOT NULL DEFAULT 'waiting',
    joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    called_at DATETIME NULL,
    ended_at DATETIME NULL,
    UNIQUE KEY office_number (office_id, number),
    KEY line_order (office_id, state, number),
    FOREIGN KEY (office_id) REFERENCES offices(id)
) ENGINE=InnoDB;

-- One local staff account for the teaching demo.
CREATE TABLE IF NOT EXISTS staff (
    id TINYINT UNSIGNED PRIMARY KEY,
    password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;
