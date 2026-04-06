<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$user_id = $_SESSION['user_id'];
$address = $_SESSION['user_address']; // Use saved address from session
$mobile  = $_SESSION['user_mobile'];  // Use saved mobile from session

// ✅ Cancel Order
if (isset($_POST['cancel_order'])) {
    $cancel_id = $_POST['cancel_order_id'];
    $stmt = $conn->prepare("UPDATE orders SET status='Cancelled' WHERE id=? AND user_id=? AND status='Pending'");
    $stmt->bind_param("ii", $cancel_id, $user_id);
    $stmt->execute();
    echo "<p style='color:red;'>❌ Order #$cancel_id cancelled successfully.</p>";
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['menu_item_id'])) {
    $menu_item_ids  = isset($_POST['menu_item_id']) ? $_POST['menu_item_id'] : [];
    $quantities     = isset($_POST['quantity']) ? $_POST['quantity'] : [];

    if (empty($menu_item_ids)) { 
        die("Error: No menu items selected."); 
    }

    $total = 0;
    $order_items = [];

    // Calculate total
    foreach ($menu_item_ids as $menu_item_id) {
        $menu_item_id = (int)$menu_item_id;
        $quantity = isset($quantities[$menu_item_id]) ? max(1, (int)$quantities[$menu_item_id]) : 1;

        $stmt = $conn->prepare("SELECT price FROM menu_items WHERE id=?");
        $stmt->bind_param("i", $menu_item_id);
        $stmt->execute();
        $stmt->bind_result($price);
        if ($stmt->fetch()) {
            $total += $price * $quantity;
            $order_items[] = [
                'id' => $menu_item_id,
                'qty' => $quantity
            ];
        }
        $stmt->close();
    }

    // Insert order
   // Determine order ID
if (isset($_GET['order_id'])) {
    $order_id = (int)$_GET['order_id']; // use existing order
} else {
    // create new order
    $stmt = $conn->prepare("INSERT INTO orders (user_id,total_price,status,payment_method,address,mobile) 
                            VALUES (?,?, 'Pending','COD',?,?)");
    $stmt->bind_param("idss", $user_id, $total, $address, $mobile);
    $stmt->execute();
    $order_id = $stmt->insert_id;
    $stmt->close();
}


    // Insert order items
    foreach ($order_items as $item) {
    $menu_id = $item['id'];
    $qty = $item['qty'];

    // Check if item already exists in order
    $stmt = $conn->prepare("SELECT id, quantity FROM order_items WHERE order_id=? AND menu_item_id=?");
    $stmt->bind_param("ii", $order_id, $menu_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        // Item exists, update quantity
        $row = $res->fetch_assoc();
        $new_qty = $row['quantity'] + $qty;
        $update = $conn->prepare("UPDATE order_items SET quantity=? WHERE id=?");
        $update->bind_param("ii", $new_qty, $row['id']);
        $update->execute();
        $update->close();
    } else {
        // Insert new item
        $insert = $conn->prepare("INSERT INTO order_items (order_id,menu_item_id,quantity) VALUES (?,?,?)");
        $insert->bind_param("iii", $order_id, $menu_id, $qty);
        $insert->execute();
        $insert->close();
    }
}

    header("Location: bill.php?order_id=$order_id");
exit();


    // Show success
    echo "<h2>✅ Order placed successfully (COD)</h2>
      <p>Order ID: #$order_id</p>
      <p>Total: ₹".number_format($total,2)."</p>
      <p>Status: Pending (waiting for admin approval)</p>
      <p><a href='menu.php'>🍔 Order More</a></p>
      <p>📝 After delivery, <a href='feedback.php?order_id=$order_id'>Give Feedback</a></p>
      <form method='GET'>
        <button type='submit' name='show_history' value='1'>📜 View My Order History</button>
      </form>";
}

// ✅ Show history only if button clicked
if (isset($_GET['show_history'])) {
    $query = "SELECT id,total_price,status,created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    echo "<h2>📜 Your Order History</h2>
          <table border='1' cellpadding='8' cellspacing='0'>
            <tr>
              <th>Order ID</th>
              <th>Total Price</th>
              <th>Status</th>
              <th>Created At</th>
              <th>Actions</th>
            </tr>";

    while($row = $result->fetch_assoc()) {
        echo "<tr>
                <td>#{$row['id']}</td>
                <td>₹{$row['total_price']}</td>
                <td>{$row['status']}</td>
                <td>{$row['created_at']}</td>
                <td>";

        // Cancel option
        if ($row['status'] == 'Pending') {
            echo "<form method='POST' style='display:inline;'>
                    <input type='hidden' name='cancel_order_id' value='{$row['id']}'>
                    <button type='submit' name='cancel_order'>❌ Cancel</button>
                  </form> ";
            echo "<a href='edit_order.php?order_id={$row['id']}'>✏️ Edit</a>";
        }

        echo "</td></tr>";
    }

    echo "</table>
          <p><a href='menu.php'>⬅️ Back to Menu</a></p>";

    $stmt->close();

    // ✅ Contact Us form at bottom
    echo "<h3>📩 Contact Us</h3>
          <form method='POST' action='contact.php'>
            <label>Your Message:</label><br>
            <textarea name='message' required></textarea><br>
            <button type='submit' name='send'>Send</button>
          </form>";
}
?>
