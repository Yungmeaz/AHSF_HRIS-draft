<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/db.php';

// Administrator account details
$username = "admin";
$password = "ChangeMe@12345";
$role = "admin";

// Check whether the username already exists
$stmt = $conn->prepare(
    "SELECT id FROM users WHERE username = ? LIMIT 1"
);

$stmt->bind_param("s", $username);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows > 0) {
    exit("The administrator account already exists.");
}

// Hash the password
$passwordHash = password_hash(
    $password,
    PASSWORD_DEFAULT
);

// Create the administrator account
$insert = $conn->prepare(
    "INSERT INTO users (username, password_hash, role)
     VALUES (?, ?, ?)"
);

$insert->bind_param(
    "sss",
    $username,
    $passwordHash,
    $role
);

if ($insert->execute()) {
    echo "Administrator account created successfully!";
} else {
    echo "Error creating account: " . $insert->error;
}

$insert->close();
$stmt->close();

?>