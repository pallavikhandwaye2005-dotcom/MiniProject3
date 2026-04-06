<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

/* Fetch all orders for this user */
$stmt = $conn->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$orders = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Order History - Pizza Nation</title>
    <link rel="stylesheet" href="bill_style1.css">
</head>
<body>
<div class="bill-container">
    <h2>🍕 Pizza Nation</h2>
    <h3>📜 Your Order History</h3>

    <table>
        <tr>
            <th>Order ID</th>
            <th>Status</th>
            <th>Total</th>
            <th>Created At</th>
            <th>Action</th>
        </tr>
        <?php if(count($orders) === 0): ?>
            <tr><td colspan="5">No orders found.</td></tr>
        <?php else: ?>
            <?php foreach($orders as $order): ?>
            <tr>
                <td>#<?= $order['id'] ?></td>
                <td><?= htmlspecialchars($order['status']) ?></td>
                <td>₹<?= number_format($order['total_price'],2) ?></td>
                <td><?= htmlspecialchars($order['created_at']) ?></td>
                <td>
                    <a href="final_bill.php?order_id=<?= $order['id'] ?>" class="btn edit-btn">View Receipt</a>
                    <?php if($order['status'] === 'Pending'): ?>
                        <form method="POST" action="final_bill.php?order_id=<?= $order['id'] ?>" style="display:inline;">
                            <button type="submit" name="cancel_order" class="btn cancel-btn">❌ Cancel</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>

    <a href="menu.php" class="btn back-btn">⬅️ Back to Menu</a>
    <p class="creator">Website created by Nadim Shaikh</p>
</div>
</body>
</html>
