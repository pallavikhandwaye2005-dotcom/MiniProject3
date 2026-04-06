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

/* --- Handle quantity update --- */
if (isset($_POST['update_item'])) {
    $order_item_id = (int)$_POST['order_item_id'];
    $quantity = max(1, (int)$_POST['quantity']);

    $stmt = $conn->prepare("UPDATE order_items SET quantity=? WHERE id=? AND order_id=?");
    $stmt->bind_param("iii", $quantity, $order_item_id, $order_id);
    $stmt->execute();
    $stmt->close();
    header("Location: bill.php?order_id=$order_id");
    exit();
}

/* --- Handle delete single item --- */
if (isset($_POST['delete_item'])) {
    $order_item_id = (int)$_POST['order_item_id'];

    $stmt = $conn->prepare("DELETE FROM order_items WHERE id=? AND order_id=?");
    $stmt->bind_param("ii", $order_item_id, $order_id);
    $stmt->execute();
    $stmt->close();
    header("Location: bill.php?order_id=$order_id");
    exit();
}

/* --- Handle confirm order --- */
if (isset($_POST['confirm_order'])) {
    $stmt = $conn->prepare("UPDATE orders SET status='Confirmed' WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();
    $stmt->close();
    header("Location: final_bill.php?order_id=$order_id");
    exit();
}

/* --- Handle cancel order --- */
if (isset($_POST['cancel_order'])) {
    $stmt = $conn->prepare("DELETE FROM order_items WHERE order_id=?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("DELETE FROM orders WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();
    $stmt->close();

    header("Location: menu.php");
    exit();
}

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
    <title>Order Receipt - Pizza Nation</title>
    <link rel="stylesheet" href="bill_style1.css">
</head>
<body>
<div class="bill-container">

    <div class="bill-header">
        <h2>🍕 Pizza Nation</h2>
        <div class="small">Order Receipt</div>
        <div class="small">Order ID: #<?= htmlspecialchars($order_id) ?></div>
        <div class="small">Status: <?= htmlspecialchars($order['status']) ?></div>
    </div>

    <table>
        <tr>
            <th>Item</th>
            <th class="right">Qty</th>
            <th class="right">Price</th>
            <th class="right">Subtotal</th>
            <th class="right">Action</th>
        </tr>
        <?php if (count($items) === 0): ?>
            <tr><td colspan="5" class="small">No items in this order.</td></tr>
        <?php else: ?>
            <?php foreach ($items as $it):
                $subtotal = $it['price'] * $it['quantity'];
            ?>
                <tr>
                    <td><?= htmlspecialchars($it['name']) ?></td>
                    <td class="right">
                        <form method="POST" style="display:inline;">
                            <input type="number" name="quantity" value="<?= $it['quantity'] ?>" min="1">
                            <input type="hidden" name="order_item_id" value="<?= $it['order_item_id'] ?>">
                            <button type="submit" name="update_item">Update</button>
                        </form>
                    </td>
                    <td class="right">₹<?= number_format($it['price'],2) ?></td>
                    <td class="right">₹<?= number_format($subtotal,2) ?></td>
                    <td class="right">
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="order_item_id" value="<?= $it['order_item_id'] ?>">
                            <button type="submit" name="delete_item">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>

    <div class="grand">Grand Total: ₹<?= number_format($grand_total,2) ?></div>

    <div class="actions">
        <form method="POST" style="text-align:center;">
            <button type="submit" name="confirm_order" class="confirm-order-btn">✅ Confirm Order</button>
        </form>

        <form method="POST" style="display:inline;">
            <button type="submit" name="cancel_order">❌ Cancel Order</button>
        </form>

        <a href="menu.php?order_id=<?= $order_id ?>" class="btn back-btn">➕ Add New Item</a>
    </div>

    <!-- Contact Support Button -->
    <a href="report_complaint.php" class="contact-btn">📩 Contact Support</a>

    <div class="actions">
        <a href="feedback.php?order_id=<?= $order_id ?>" class="btn edit-btn">📝 Feedback</a>
        <a href="order_history.php" class="btn edit-btn">📜 Order History</a>
    </div>

    <p class="creator">Website created by Nadim Shaikh</p>

</div>
</body>
</html>
