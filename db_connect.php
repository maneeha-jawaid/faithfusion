<?php
// db_connect.php - Handles database connection

$servername = "localhost"; // Or your database host
$username = "root"; // Your database username
$password = ""; // Your database password
$dbname = "faith_fusion"; // The database name you created

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to UTF-8
$conn->set_charset("utf8mb4");

// You can uncomment the line below for debugging purposes to confirm connection
// echo "Database connected successfully!";
?>
