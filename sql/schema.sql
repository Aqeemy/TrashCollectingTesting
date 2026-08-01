-- ============================================================
-- Trash Point Collector — Real Version
-- Jabatan Kejuruteraan Elektrik, Politeknik Kota Kinabalu
-- ============================================================
-- This REPLACES the prototype schema. If you already imported the old
-- schema.sql, drop the old database first (or import into a fresh one):
--   DROP DATABASE IF EXISTS trash_reward_system;
-- then import this file.

CREATE DATABASE IF NOT EXISTS trash_reward_system;
USE trash_reward_system;

-- Staff / admin accounts (separate login, for the /admin overview panel)
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL, -- bcrypt hash
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Students: real accounts with their own username/password, linked to
-- one RFID card each. This is what students log in with publicly.
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uid VARCHAR(50) NOT NULL UNIQUE,          -- RFID card UID
    name VARCHAR(100) NOT NULL,
    reg_number VARCHAR(30) NOT NULL,          -- e.g. 07DTK24F1010
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,           -- bcrypt hash
    total_points INT NOT NULL DEFAULT 0,
    total_weight_grams FLOAT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Every time a student's card is scanned at the trash bin
CREATE TABLE IF NOT EXISTS logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    weight_grams FLOAT NOT NULL DEFAULT 0,
    points_earned INT NOT NULL DEFAULT 0,
    scanned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- Holds the most recent UNREGISTERED uid scanned by the ESP32, so the
-- Register page can detect "card tapped" in real time while signing up.
CREATE TABLE IF NOT EXISTS pending_scan (
    id INT PRIMARY KEY DEFAULT 1,
    uid VARCHAR(50) DEFAULT NULL,
    scanned_at TIMESTAMP NULL
);
INSERT INTO pending_scan (id, uid, scanned_at) VALUES (1, NULL, NULL)
    ON DUPLICATE KEY UPDATE id = id;

-- NOTE: no default admin account is inserted here — run setup_admin.php
-- once after importing this file to create your first admin login safely.
