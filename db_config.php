<?php
/**
 * Central Database Configuration File
 * 
 * This file contains all database connection settings.
 * Include this file at the beginning of any PHP file that needs database access.
 * 
 * Usage: require_once 'db_config.php';
 * 
 * NOTES:
 * - The $conn variable is now globally available to all included files
 * - To use in functions, either pass $conn as parameter or declare it global
 * - For production environment, consider using environment variables:
 *   $servername = getenv('DB_HOST') ?: 'localhost';
 *   $db_username = getenv('DB_USER') ?: 'root';
 *   $db_password = getenv('DB_PASSWORD') ?: '';
 *   $dbname = getenv('DB_NAME') ?: 'twezimbemicrofinancelm';
 */

// Database connection parameters
$servername = "localhost";
$db_username = "root";
$db_password = "";
$dbname = "twezimbemicrofinancelm";

// Create connection
$conn = new mysqli($servername, $db_username, $db_password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Set charset to UTF-8
$conn->set_charset("utf8mb4");

// Optional: Disable autocommit if you need to use transactions
// $conn->autocommit(false);

?>
