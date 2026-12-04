<?php
// Database credentials
$host = "localhost";   // Your local server
$user = "root";        // Default Laragon MySQL user
$pass = "";            // Default Laragon MySQL password is empty
$db = "smart_dry_iot";  // The database you created

// Create connection
$conn = mysqli_connect($host, $user, $pass, $db);

// Check connection
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>