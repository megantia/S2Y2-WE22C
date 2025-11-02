<?php

// Database Connection
$dbServerName = "localhost";
$dbUsername = "root";
$dbPassword = "";
$dbName = "car_rental";

$conn = new mysqli($dbServerName, $dbUsername, $dbPassword, $dbName);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>