<?php
// Database configuration
$db_host = 'localhost';
$db_user = 'root'; // XAMPP default
$db_pass = ''; // XAMPP default is empty
$db_name = 'cleantrack_db';

// Create connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to UTF-8
$conn->set_charset("utf8");

// Start session for user login
session_start();
?>