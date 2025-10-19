<?php
// ==============================================
//  Database Connection - ByetHost Configuration
// ==============================================

// Database credentials
$host   = "localhost";          // MySQL Hostname
$user   = "root";                   // MySQL Username
$pass   = "";              // MySQL Password (keep this secret)
$dbname = "barangay_tubod";    // MySQL Database Name

// ==============================================
//  Create MySQLi Connection
// ==============================================
$conn = new mysqli($host, $user, $pass, $dbname);

// ==============================================
//  Check Connection
// ==============================================
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Optional: Uncomment for debugging
// echo "Database connected successfully!";
?>
