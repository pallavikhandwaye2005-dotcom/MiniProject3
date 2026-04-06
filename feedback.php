<?php
session_start();
include 'db.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['order_id']) && !isset($_POST['order_id'])) {
    echo "Invalid request!";
    exit();
}

$order_id = isset($_POST['order_id']) ? $_POST['order_id'] : $_GET['order_id'];
$user_id = $_SESSION['user_id'];
$feedback_submitted = false;
$feedback_error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $rating = $_POST['rating'];
    $comments = $_POST['comments'];

    $stmt = $conn->prepare("INSERT INTO feedback (order_id, user_id, rating, comments) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiis", $order_id, $user_id, $rating, $comments);

    if ($stmt->execute()) {
        $feedback_submitted = true;
    } else {
        $feedback_error = "❌ Error: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Give Feedback - Pizza Nation</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #fff8f0;
            margin: 0;
            padding: 0;
        }

        .container {
            width: 90%;
            max-width: 500px;
            margin: 50px auto;
            padding: 20px;
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            text-align: center;
        }

        h2 {
            color: #e63946;
            margin-bottom: 20px;
        }

        form {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        select, textarea {
            width: 90%;
            padding: 10px;
            margin: 10px 0;
            border-radius: 6px;
            border: 1px solid #ccc;
            font-size: 16px;
        }

        textarea {
            resize: vertical;
        }

        button {
            background-color: #f4a261;
            color: white;
            border: none;
            padding: 12px 25px;
            font-size: 16px;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 15px;
            transition: 0.3s;
        }

        button:hover {
            background-color: #e07b39;
        }

        .success {
            color: #2a9d8f;
            font-size: 18px;
            margin-top: 20px;
        }

        .error {
            color: #e63946;
            font-size: 16px;
            margin-top: 20px;
        }

        a {
            display: inline-block;
            margin-top: 15px;
            color: #264653;
            text-decoration: none;
            font-weight: bold;
        }

        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($feedback_submitted): ?>
            <div class="success">✅ Thank you for your feedback!</div>
            <a href="menu.php">⬅️ Back to Menu</a>
        <?php else: ?>
            <?php if ($feedback_error): ?>
                <div class="error"><?= $feedback_error ?></div>
            <?php endif; ?>

            <h2>We'd love your feedback!</h2>
            <form method="POST" action="">
                <input type="hidden" name="order_id" value="<?= htmlspecialchars($order_id) ?>">

                <label>Rate Us (1 to 5):</label>
                <select name="rating" required>
                    <option value="">Select rating</option>
                    <option value="1">⭐</option>
                    <option value="2">⭐⭐</option>
                    <option value="3">⭐⭐⭐</option>
                    <option value="4">⭐⭐⭐⭐</option>
                    <option value="5">⭐⭐⭐⭐⭐</option>
                </select>

                <label>Comments:</label>
                <textarea name="comments" rows="4" placeholder="Write your comments here..."></textarea>

                <button type="submit">Submit Feedback</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
