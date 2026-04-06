<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['order_id'])) {
    die("Invalid request.");
}

$order_id = (int)$_GET['order_id'];
$user_id = (int)$_SESSION['user_id'];

/* --- Fetch order --- */
$stmt = $conn->prepare("SELECT * FROM orders WHERE id=? AND user_id=?");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order_res = $stmt->get_result();
$order = $order_res->fetch_assoc();
$stmt->close();

if (!$order) die("Order not found or access denied.");

/* --- Fetch items --- */
$stmt = $conn->prepare("
    SELECT oi.id AS order_item_id, oi.quantity, m.name, m.price
    FROM order_items oi
    JOIN menu_items m ON oi.menu_item_id = m.id
    WHERE oi.order_id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items_res = $stmt->get_result();
$items = $items_res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* --- Calculate grand total --- */
$grand_total = 0;
foreach ($items as $it) {
    $grand_total += ($it['price'] * $it['quantity']);
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Final Order - Pizza Nation</title>
    <link rel="stylesheet" href="bill_style1.css">
</head>
<body>
<div class="bill-container">

    <div class="bill-header">
        <h2>🍕 Pizza Nation</h2>
        <div class="small">Final Order Receipt</div>
        <div class="small">Order ID: #<?= htmlspecialchars($order_id) ?></div>
        <div class="small">Status: <?= htmlspecialchars($order['status']) ?></div>
    </div>

    <table>
        <tr>
            <th>Item</th>
            <th class="right">Qty</th>
            <th class="right">Price</th>
            <th class="right">Subtotal</th>
        </tr>
        <?php if(count($items) === 0): ?>
            <tr><td colspan="4" class="small">No items in this order.</td></tr>
        <?php else: ?>
            <?php foreach($items as $it):
                $subtotal = $it['price'] * $it['quantity'];
            ?>
            <tr>
                <td><?= htmlspecialchars($it['name']) ?></td>
                <td class="right"><?= (int)$it['quantity'] ?></td>
                <td class="right">₹<?= number_format($it['price'],2) ?></td>
                <td class="right">₹<?= number_format($subtotal,2) ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>

    <div class="grand">Grand Total: ₹<?= number_format($grand_total,2) ?></div>

    <div class="actions">
        <a href="menu.php" class="btn back-btn">⬅️ Go to Menu</a>
        <a href="feedback.php?order_id=<?= $order_id ?>" class="btn edit-btn">📝 Feedback</a>
        <a href="order_history.php" class="btn edit-btn">📜 Order History</a>
    </div>

    <!-- Contact Support Button -->
    <a href="report_complaint.php" class="contact-btn">📩 Contact Support</a>

    <p class="creator">Website created by Nadim Shaikh</p>

</div>
</body>
</html>
