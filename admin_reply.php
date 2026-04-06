<?php
session_start();
include 'db.php';

// Check if admin logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];

// Get customer ID
if (!isset($_GET['user_id'])) {
    die("User ID missing.");
}
$user_id = (int)$_GET['user_id'];
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Admin Reply - ZaVibe</title>
<link rel="stylesheet" href="chat_style.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>

<div class="chat-container">
    <h2>💬 Chat with Customer</h2>

    <!-- Chat messages box -->
    <div id="chat-box" class="messages"></div>

    <!-- Form to send admin messages -->
    <form id="chat-form">
        <input type="hidden" name="sender_id" value="<?= $admin_id ?>">
        <input type="hidden" name="sender_type" value="admin">
        <input type="hidden" name="receiver_id" value="<?= $user_id ?>">
        <textarea name="message" placeholder="Type your reply..." required></textarea>
        <button type="submit">Send</button>
    </form>
</div>

<script>
// Load messages every second
function loadMessages() {
    $.get("messages_ajax.php", { sender_id: <?= $admin_id ?>, receiver_id: <?= $user_id ?> }, function(data) {
        $("#chat-box").html(data);
        $("#chat-box").scrollTop($("#chat-box")[0].scrollHeight);
    });
}
setInterval(loadMessages, 1000);
loadMessages(); // Initial load

// Send admin message
$("#chat-form").submit(function(e){
    e.preventDefault();
    $.post("messages_ajax.php", $(this).serialize(), function(){
        $("textarea[name='message']").val('');
        loadMessages();
    });
});
$(".delete-msg-btn").click(function(e) {
    e.preventDefault();
    if(!confirm("Are you sure you want to delete this message?")) return;

    var msg_id = $(this).data("msgid");

    $.post("messages_ajax.php", { delete_msg_id: msg_id }, function(response) {
        // Refresh messages after deletion
        loadMessages(); 
    });
});

</script>

</body>
</html>
