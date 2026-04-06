<?php
session_start();
include 'db.php';

// 1. Check if admin logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// 2. Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin_login.php");
    exit();
}

// 3. Handle order status update
if (isset($_POST['update_order'])) {
    $order_id = $_POST['order_id'];
    $status = $_POST['status'];
    $stmt = $conn->prepare("UPDATE orders SET status=? WHERE id=?");
    $stmt->bind_param("si", $status, $order_id);
    $stmt->execute();
}

// 4. Handle menu add/edit/delete
if (isset($_POST['add_menu'])) {
    $name = $_POST['name'];
    $desc = $_POST['description'];
    $price = $_POST['price'];
    $image = $_POST['image'];
    $stmt = $conn->prepare("INSERT INTO menu_items (name, description, price, image) VALUES (?,?,?,?)");
    $stmt->bind_param("ssss", $name, $desc, $price, $image);
    $stmt->execute();
}

if (isset($_POST['edit_menu'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $desc = $_POST['description'];
    $price = $_POST['price'];
    $image = $_POST['image'];
    $stmt = $conn->prepare("UPDATE menu_items SET name=?, description=?, price=?, image=? WHERE id=?");
    $stmt->bind_param("ssssi", $name, $desc, $price, $image, $id);
    $stmt->execute();
}

if (isset($_GET['delete_menu'])) {
    $id = $_GET['delete_menu'];
    $stmt = $conn->prepare("DELETE FROM menu_items WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}
// Handle feedback delete
if (isset($_GET['delete_feedback'])) {
    $id = $_GET['delete_feedback'];
    $stmt = $conn->prepare("DELETE FROM feedback WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

// Handle message deletion
if (isset($_POST['delete_message_id'])) {
    $msg_id = (int)$_POST['delete_message_id'];
    $stmt = $conn->prepare("DELETE FROM messages WHERE id=?");
    $stmt->bind_param("i", $msg_id);
    $stmt->execute();
    $stmt->close();
    // Optional: Refresh page to reflect changes
    header("Location: admin_panel.php#messages");
    exit();
}
// Toggle menu item visibility
if (isset($_GET['toggle_menu']) && isset($_GET['status'])) {
    $id = (int)$_GET['toggle_menu'];
    $status = (int)$_GET['status']; // 0 = hide, 1 = show

    $stmt = $conn->prepare("UPDATE menu_items SET is_active = ? WHERE id = ?");
    $stmt->bind_param("ii", $status, $id);
    $stmt->execute();

    header("Location: admin_panel.php"); // refresh page
    exit;
}



?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel</title>
    <link rel="stylesheet" href="admin_style.css">
    <script>
        function showTab(tab) {
            document.querySelectorAll('.tab-content').forEach(c => c.style.display = 'none');
            document.getElementById(tab).style.display = 'block';
            document.querySelectorAll('nav.tabs button').forEach(b => b.classList.remove('active'));
            document.getElementById(tab+'-btn').classList.add('active');
        }
        window.onload = function() { showTab('orders'); };
    </script>
</head>
<body>

<header>
    <h1>Admin Panel</h1>
    <a class="logout-btn" href="?logout=1">Logout</a>
</header>

<nav class="tabs">
    <button id="orders-btn" onclick="showTab('orders')">Orders</button>
    <button id="menu-btn" onclick="showTab('menu')">Menu</button>
    <button id="feedback-btn" onclick="showTab('feedback')">Feedback</button>
    <button id="messages-btn" onclick="showTab('messages')">Messages</button>
    
</nav>

<div class="container">

<!-- ORDERS TAB -->
<div id="orders" class="tab-content">
    <h2>Orders</h2>
    <table>
        <tr>
    <th>Order ID</th>
    <th>Customer</th>
    <th>Mobile</th>
    <th>Address</th>
    <th>Ordered Items</th>
    <th>Total</th>
    <th>Status</th>
    <th>Date</th>
    <th>Action</th>
</tr>

       <?php
$orders = $conn->query("SELECT o.*, u.name as customer, u.mobile, u.address 
                        FROM orders o 
                        JOIN users u ON o.user_id = u.id 
                        ORDER BY created_at DESC");
while($row = $orders->fetch_assoc()):
    // Get ordered items
    $items = [];
    $order_items = $conn->prepare("SELECT m.name, oi.quantity 
                                   FROM order_items oi 
                                   JOIN menu_items m ON oi.menu_item_id = m.id 
                                   WHERE oi.order_id = ?");
    $order_items->bind_param("i", $row['id']);
    $order_items->execute();
    $result_items = $order_items->get_result();
    while($i = $result_items->fetch_assoc()) {
        $items[] = $i['name']." (x".$i['quantity'].")";
    }
    $order_items->close();
?>
<tr>
    <td>#<?= $row['id'] ?></td>
    <td><?= $row['customer'] ?></td>
    <td><?= $row['mobile'] ?></td>
    <td><?= $row['address'] ?></td>
    <td><?= implode(", ", $items) ?></td>
    <td>₹<?= $row['total_price'] ?></td>
    <td><?= $row['status'] ?></td>
    <td><?= $row['created_at'] ?></td>
    <td>
        <form method="POST" class="inline-form">
            <input type="hidden" name="order_id" value="<?= $row['id'] ?>">
            <select name="status">
                <option value="Pending" <?= $row['status']=='Pending'?'selected':'' ?>>Pending</option>
                <option value="Completed" <?= $row['status']=='Completed'?'selected':'' ?>>Completed</option>
                <option value="Cancelled" <?= $row['status']=='Cancelled'?'selected':'' ?>>Cancelled</option>
            </select>
            <button type="submit" name="update_order" class="action-btn update-btn">Update</button>
        </form>
    </td>
</tr>
<?php endwhile; ?>

    </table>
</div>

<!-- MENU TAB -->
<div id="menu" class="tab-content" style="display:none;">
    <h2>Menu Management</h2>

    <!-- Add Menu Form -->
    <form method="POST" class="inline-form" style="margin-bottom:20px;">
        <input type="text" name="name" placeholder="Name" required>
        <input type="text" name="description" placeholder="Description" required>
        <input type="text" name="price" placeholder="Price" required>
        <input type="text" name="image" placeholder="Image URL" required>
        <button type="submit" name="add_menu" class="action-btn edit-btn">Add Item</button>
    </form>

    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Description</th>
            <th>Price</th>
            <th>Image</th>
            <th>Action</th>
        </tr>
        <?php
        $menu = $conn->query("SELECT * FROM menu_items");
        while($item = $menu->fetch_assoc()):
            // Determine current status
            $statusText = ($item['is_active'] ?? 1) ? "Hide" : "Show";
            $newStatus = ($item['is_active'] ?? 1) ? 0 : 1;
        ?>
        <tr>
            <td><?= $item['id'] ?></td>
            <td><?= $item['name'] ?></td>
            <td><?= $item['description'] ?></td>
            <td>₹<?= $item['price'] ?></td>
            <td><img src="<?= $item['image'] ?>" width="80"></td>
            <td>
                <a href="admin_panel.php?toggle_menu=<?= $item['id'] ?>&status=<?= $newStatus ?>" 
                   class="action-btn delete-btn" 
                   onclick="return confirm('Are you sure you want to <?= $statusText ?> this item?')">
                   <?= $statusText ?>
                </a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>


<!-- MESSAGES TAB -->
<div id="messages" class="tab-content" style="display:none;">
    <h2>Customer Messages</h2>
    <table>
        <tr>
            <th>ID</th>
            <th>Customer</th>
            <th>Order ID</th>
            <th>Message</th>
            <th>Date</th>
            <th>Action</th>
        </tr>
        <?php
        // Fetch all messages with sender/customer info
        $messages = $conn->query("
            SELECT m.*, u.name AS customer, u.mobile
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            ORDER BY m.created_at DESC
        ");
        while($msg = $messages->fetch_assoc()):
        ?>
        <tr>
            <td><?= $msg['id'] ?></td>
            <td><?= htmlspecialchars($msg['customer']) ?> (<?= htmlspecialchars($msg['mobile']) ?>)</td>
            <td><?= $msg['order_id'] ? '#'.$msg['order_id'] : '-' ?></td>
            <td><?= htmlspecialchars($msg['message']) ?></td>
            <td><?= $msg['created_at'] ?></td>
            <td>
                <!-- Reply button -->
                <a href="admin_reply.php?user_id=<?= $msg['sender_id'] ?>" class="action-btn edit-btn">Reply</a>

                <!-- Delete button using POST -->
                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this message?');">
                    <input type="hidden" name="delete_message_id" value="<?= $msg['id'] ?>">
                    <button type="submit" class="action-btn delete-btn">Delete</button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>




<!-- FEEDBACK TAB -->
<div id="feedback" class="tab-content" style="display:none;">
    <h2>Customer Feedback</h2>
    <table>
        <tr>
            <th>ID</th>
            <th>Customer</th>
            <th>Mobile</th>
            <th>Order ID</th>
            <th>Rating</th>
            <th>Comments</th>
            <th>Action</th>
        </tr>
        <?php
        $feedback = $conn->query("SELECT f.*, u.name AS customer, u.mobile 
                                  FROM feedback f 
                                  JOIN users u ON f.user_id = u.id 
                                  ORDER BY f.id DESC");
        while($f = $feedback->fetch_assoc()):
            // Highlight good/bad ratings
            $ratingStars = str_repeat("⭐", $f['rating']);
            $ratingClass = ($f['rating'] <= 2) ? "bad-rating" : "good-rating";
        ?>
        <tr>
            <td><?= $f['id'] ?></td>
            <td><?= $f['customer'] ?></td>
            <td><?= $f['mobile'] ?></td>
            <td>#<?= $f['order_id'] ?></td>
            <td class="<?= $ratingClass ?>"><?= $ratingStars ?></td>
            <td><?= $f['comments'] ?></td>
            <td>
                <a href="admin_panel.php?delete_feedback=<?= $f['id'] ?>" 
                   class="action-btn delete-btn" 
                   onclick="return confirm('Delete this feedback?')">Delete</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>


</div>
</body>
</html>
