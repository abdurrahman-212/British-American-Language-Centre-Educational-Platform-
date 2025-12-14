<?php
// সেশন শুধুমাত্র একবার শুরু হবে
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// ডাটাবেজ কনফিগারেশন
define('DB_HOST', 'localhost');
define('DB_NAME', 'british_american');
define('DB_USER', 'root');
define('DB_PASS', '');

// ডাটাবেজ কানেকশন
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// সাইট কনফিগারেশন
define('SITE_NAME', 'British American Language Centre');
define('SITE_URL', 'http://localhost/british_american');
?>