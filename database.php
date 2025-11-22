<?php
// Database configuration for localhost XAMPP/WAMP
define('DB_HOST', 'localhost');
define('DB_NAME', 'health_tracker');
define('DB_USER', 'root');
define('DB_PASS', ''); // Default XAMPP password is empty

// Create database connection
function getDBConnection() {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch(PDOException $e) {
        die("Connection failed: " . $e->getMessage());
    }
}
?>