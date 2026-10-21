<?php
define('DB_HOST', 'mysql.hostinger.com');
define('DB_NAME', 'u100517965_tashawandb');
define('DB_USER', 'u100517965_tashawan');
define('DB_PASS', 'T@shawan@112233');

try {
    $pdo = new PDO(
        "mysql:host=".DB_HOST.";unix_socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock;dbname=".DB_NAME.";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        array(PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4")
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Function to automatically set expired exhibitions to inactive
function updateExpiredExhibitions($pdo) {
    try {
        $stmt = $pdo->prepare("UPDATE exhibitions SET status = 'inactive' WHERE end_date < CURDATE() AND status = 'active'");
        $stmt->execute();
        return $stmt->rowCount(); // Return number of updated exhibitions
    } catch(PDOException $e) {
        error_log("Error updating expired exhibitions: " . $e->getMessage());
        return 0;
    }
}