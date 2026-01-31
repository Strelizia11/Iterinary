<?php
/**
 * Creates itinerary tables if they do not exist. Include after connection.php.
 */
if (!isset($conn) || !$conn) {
    return;
}
try {
    $conn->exec("
        CREATE TABLE IF NOT EXISTS itineraries (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            owner_email VARCHAR(255) NOT NULL,
            title VARCHAR(255) NOT NULL,
            share_code VARCHAR(20) UNIQUE DEFAULT NULL,
            start_date DATE DEFAULT NULL,
            end_date DATE DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_owner (owner_email),
            INDEX idx_share_code (share_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $conn->exec("
        CREATE TABLE IF NOT EXISTS itinerary_stops (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            itinerary_id INT UNSIGNED NOT NULL,
            name VARCHAR(255) NOT NULL,
            address VARCHAR(500) DEFAULT NULL,
            lat DECIMAL(10,8) DEFAULT NULL,
            lng DECIMAL(11,8) DEFAULT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (itinerary_id) REFERENCES itineraries(id) ON DELETE CASCADE,
            INDEX idx_itinerary (itinerary_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $conn->exec("
        CREATE TABLE IF NOT EXISTS bucket_list (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_email VARCHAR(255) NOT NULL,
            item VARCHAR(500) NOT NULL,
            checked TINYINT(1) NOT NULL DEFAULT 0,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user (user_email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $conn->exec("
        CREATE TABLE IF NOT EXISTS itinerary_collaborators (
            itinerary_id INT UNSIGNED NOT NULL,
            user_email VARCHAR(255) NOT NULL,
            joined_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (itinerary_id, user_email),
            FOREIGN KEY (itinerary_id) REFERENCES itineraries(id) ON DELETE CASCADE,
            INDEX idx_user (user_email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
} catch (PDOException $e) {
    if (defined("DB_DEBUG") && DB_DEBUG) {
        error_log("init-db: " . $e->getMessage());
    }
}
try {
    $conn->exec("ALTER TABLE userinfo ADD COLUMN address VARCHAR(500) DEFAULT NULL");
} catch (PDOException $e) {
    // column may already exist
}
try {
    $conn->exec("ALTER TABLE userinfo ADD COLUMN birthdate DATE DEFAULT NULL");
} catch (PDOException $e) {
    // column may already exist
}
