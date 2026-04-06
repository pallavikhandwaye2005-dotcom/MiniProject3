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
<title>Contact Support - ZaVibe</title>
<link rel="stylesheet" href="chat_style.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>

<div class="chat-container">
    <h2>📩 Contact Support</h2>

    <!-- Chat messages box -->
    <div id="chat-box" class="messages">
        <!-- Initial bot message -->
        <div class="message bot-msg">
            Hello! 👋 How can we help you today with your order?
        </div>
    </div>

    <!-- Form to send customer messages -->
    <form id="chat-form">
        <input type="hidden" name="sender_id" value="<?= $user_id ?>">
        <input type="hidden" name="sender_type" value="customer">
        <input type="hidden" name="receiver_id" value="1"> <!-- Admin ID -->
        <textarea name="message" placeholder="Type your message..." required></textarea>
        <button type="submit">Send</button>
    </form>
</div>

<script>
// Load messages every second
function loadMessages() {
    $.get("messages_ajax.php", { sender_id: <?= $user_id ?>, receiver_id: 1 }, function(data) {
        $("#chat-box").html('<div class="message bot-msg">Hello! 👋 How can we help you today with your order?</div>'+data);
        $("#chat-box").scrollTop($("#chat-box")[0].scrollHeight);
    });
}
setInterval(loadMessages, 1000);
loadMessages();

// Send customer message
$("#chat-form").submit(function(e){
    e.preventDefault();
    $.post("messages_ajax.php", $(this).serialize(), function(){
        $("textarea[name='message']").val('');
        loadMessages();
    });
});
</script>

</body>
</html>
