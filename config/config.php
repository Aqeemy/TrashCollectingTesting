<?php
/**
 * Trash Point Reward System — Config
 * Jabatan Kejuruteraan Elektrik, Politeknik Kota Kinabalu
 */

// ---- Edit these if your XAMPP MySQL setup is different ----
define('DB_HOST', 'localhost');
define('DB_NAME', 'trash_reward_system');
define('DB_USER', 'root');
define('DB_PASS', '');

// ---- Points formula: how many points per gram of trash ----
// Example: 0.1 = 10 points per 100g. Change to tune the reward rate.
define('POINTS_PER_GRAM', 0.1);

// ---- Site text ----
define('SITE_TITLE', 'Trash Point Collector');
define('SITE_SUBTITLE', 'Reward Points From Trash Weight — Jabatan Kejuruteraan Elektrik, Politeknik Kota Kinabalu');

session_start();

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed. Make sure XAMPP MySQL is running and you imported sql/schema.sql. (" . $e->getMessage() . ")");
}
