<?php
/**
 * ============================================
 * MEAL MAFIA - Database Connection
 * ============================================
 * This file establishes a connection to MySQL.
 * Include this file in any page that needs DB access.
 */

$host = 'localhost';    // Database host
$user = 'root';         // Default XAMPP username
$pass = '';             // Default XAMPP password (empty)
$db   = 'meal_mafia';  // Our database name

// Create connection using MySQLi
$conn = new mysqli($host, $user, $pass, $db);

// Check if connection was successful
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set character encoding to UTF-8
$conn->set_charset("utf8mb4");
?>
