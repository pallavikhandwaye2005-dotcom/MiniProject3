<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Fetch user details including mobile and address
    $stmt = $conn->prepare("SELECT id, name, password, mobile, address FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $stmt->bind_result($id, $name, $hashed_password, $mobile, $address);
        $stmt->fetch();

        if (password_verify($password, $hashed_password)) {
            // Save all needed info in session
            $_SESSION['user_id'] = $id;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_mobile'] = $mobile;
            $_SESSION['user_address'] = $address;

            header("Location: menu.php");
            exit();
        } else {
            echo "❌ Wrong password!";
        }
    } else {
        echo "❌ Email not found!";
    }

    $stmt->close();
}
?>
