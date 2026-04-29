<?php
// config/db.php
// DB Admin & Security Team is responsible for this file
// Database connection file - used by all PHP pages

$host     = 'localhost';
$dbname   = 'vcsdr_db';
$username = 'root';        // Change in production
$password = '';            // Change in production // Leave blank for XAMPP default

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $username,
        $password
    );
    // Throw exceptions on errors instead of silent failure
    $pdo->setAttribute(PDO::ATTR_ERRMODE,
                       PDO::ERRMODE_EXCEPTION);
    // Return results as associative arrays
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,
                       PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
