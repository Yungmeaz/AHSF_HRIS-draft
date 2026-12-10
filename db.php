<?php

// Database connection settings
$host = "sql303.infinityfree.com";
$username = "if0_43446749";
$password = "codedwasiu55";
$database = "if0_43446749_ahsfhris";

// Create database connection
    $conn = new mysqli(
        $host,
        $username,
        $password,
        $database
    );

    // Check connection
    if ($conn->connect_error) {
        die("Database connection
        failed: " .
        $conn->connect_error);
        }

        // Set character encoding
        $conn->set_charset("utf8mb4");

        ?>