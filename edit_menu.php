<?php
session_start();
include 'db.php';

// ✅ Check admin login
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$id = $_GET['id'];

// ✅ Fetch item
$stmt = $conn->prepare("SELECT * FROM menu_items WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();

// ✅ Update item
if (isset($_POST['update'])) {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $category = $_POST['category'];

    $stmt = $conn->prepare("UPDATE menu_items SET name=?, price=?, category=? WHERE id=?");
    $stmt->bind_param("sdsi", $name, $price, $category, $id);
    $stmt->execute();

    header("Location: admin_menu.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head><title>Edit Menu Item</title></head>
<body>
<h2>Edit Item</h2>
<form method="POST">
    <input type="text" name="name" value="<?= $item['name']; ?>" required><br>
    <input type="number" step="0.01" name="price" value="<?= $item['price']; ?>" required><br>
    <select name="category">
        <option value="Pizza" <?= ($item['category']=="Pizza"?"selected":""); ?>>Pizza</option>
        <option value="Burger" <?= ($item['category']=="Burger"?"selected":""); ?>>Burger</option>
        <option value="Chicken" <?= ($item['category']=="Chicken"?"selected":""); ?>>Chicken</option>
        <option value="Drinks" <?= ($item['category']=="Drinks"?"selected":""); ?>>Drinks</option>
    </select><br>
    <input type="submit" name="update" value="Update Item">
</form>
</body>
</html>
