<?php
// File: includes/db.php
require_once __DIR__ . '/../config.php'; // Use the new config file

// Create connection using definitions from config.php
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8mb4");
?>