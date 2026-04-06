<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

include 'db.php'; // Connect to the database

// Step 1: Collect form data (including new fields)
$name = $_POST['name'];
$email = $_POST['email'];
$password = $_POST['password'];
$mobile = $_POST['mobile'];     // new
$address = $_POST['address'];   // new

// Step 2: Hash the password securely
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Step 3: Check if email already exists
$checkQuery = "SELECT * FROM users WHERE email = ?";
$stmt = $conn->prepare($checkQuery);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "⚠️ Email already registered!";
} else {
    // Step 4: Insert new user into database (including mobile and address)
    $insertQuery = "INSERT INTO users (name, email, password, mobile, address) VALUES (?, ?, ?, ?, ?)";
    $insertStmt = $conn->prepare($insertQuery);
    $insertStmt->bind_param("sssss", $name, $email, $hashed_password, $mobile, $address);
    $insertStmt->execute();

    echo "✅ Registration successful!";
}
?>
