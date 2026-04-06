<?php
session_start();
include 'db.php';
if (isset($_POST['delete_msg_id']) && isset($_SESSION['admin_id'])) {
    $msg_id = (int)$_POST['delete_msg_id'];
    $stmt = $conn->prepare("DELETE FROM messages WHERE id=?");
    $stmt->bind_param("i", $msg_id);
    $stmt->execute();
    $stmt->close();
    exit();
}


// Handle sending message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $sender_id = (int)$_POST['sender_id'];
    $receiver_id = (int)$_POST['receiver_id'];
    $sender_type = $_POST['sender_type'];
    $message = trim($_POST['message']);

    if ($message !== '') {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, sender_type, receiver_id, message, read_status, created_at) VALUES (?, ?, ?, ?, 'unread', NOW())");
        $stmt->bind_param("isis", $sender_id, $sender_type, $receiver_id, $message);
        $stmt->execute();
        $stmt->close();
    }
    exit();
}

// Handle fetching messages
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $sender_id = (int)$_GET['sender_id'];
    $receiver_id = (int)$_GET['receiver_id'];

    $stmt = $conn->prepare("
        SELECT * FROM messages 
        WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?) 
        ORDER BY created_at ASC
    ");
    $stmt->bind_param("iiii", $sender_id, $receiver_id, $receiver_id, $sender_id);
    $stmt->execute();
    $res = $stmt->get_result();

    while ($msg = $res->fetch_assoc()) {
        $class = ($msg['sender_type'] === 'customer') ? 'customer-msg' : 'admin-msg';
        echo "<div class='message {$class}'>".htmlspecialchars($msg['message'])."<br><small>".date("d M H:i", strtotime($msg['created_at']))."</small></div>";
    }
    $stmt->close();
    exit();
}
