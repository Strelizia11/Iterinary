<?php
$serverHost = "localhost";
$user = "root";
$password = "";
$dbName = "website";

// Set to true only in local/dev; never in production
define("DB_DEBUG", true);

$conn = null;
try {
    $conn = new PDO(
        "mysql:host=$serverHost;dbname=$dbName;charset=utf8mb4",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    if (defined("DB_DEBUG") && DB_DEBUG) {
        echo "Database error: " . htmlspecialchars($e->getMessage());
    } else {
        header("Location: /error.php?code=db");
    }
    exit;
}
