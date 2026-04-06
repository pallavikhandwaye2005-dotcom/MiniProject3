<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Report Complaint - ZaVibe</title>
<link rel="stylesheet" href="chat_style.css">
</head>
<body>

<div class="report-container">
    <h2>📩 Contact Support</h2>
    <p>Click the button below to open chat with support:</p>
    <a href="contact.php" class="btn contact-btn">💬 Report a Problem / Complaint</a>
</div>

</body>
</html>
