<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'money_counter'); // Ganti dengan nama database Anda
define('DB_USER', 'root');          // Ganti dengan username database Anda
define('DB_PASS', ''); // Set your database password here

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    // Return json error if it is an API request
    if (strpos($_SERVER['REQUEST_URI'], '.php') !== false && 
        (strpos($_SERVER['REQUEST_URI'], 'save.php') !== false || strpos($_SERVER['REQUEST_URI'], 'delete.php') !== false)) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed: ' . $e->getMessage()
        ]);
        exit;
    }
    
    // Web page connection failure output
    die("Database connection failed. Please verify configuration in config.php. Error: " . htmlspecialchars($e->getMessage()));
}
