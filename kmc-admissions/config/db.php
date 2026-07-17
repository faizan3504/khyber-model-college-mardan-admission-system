<?php
/**
 * Database connection (PDO)
 * -------------------------------------------------
 * IMPORTANT: Update the 4 values below with the details from
 * Hostinger hPanel > Databases > MySQL Databases.
 * Hostinger DB host is almost always "localhost".
 */

$DB_HOST = 'localhost';
$DB_NAME = 'xxxxxxx';   // <-- replace with your real DB name
$DB_USER = 'xxxxxxxxxxxxx';        // <-- replace with your real DB user
$DB_PASS = 'xxxxxxxxxxx';       // <-- replace with your real DB password

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // Never leak DB credentials or raw error details to visitors
    error_log('DB Connection failed: ' . $e->getMessage());
    die('Database connection failed. Please try again later.');
}
