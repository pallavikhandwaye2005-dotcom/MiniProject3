<?php
include 'db.php';
session_start();

$result = $conn->query("SELECT * FROM menu_items WHERE is_active = 1");


// ✅ fetch user info (mobile + address)

?>

<!DOCTYPE html>
<html>
<head>
  <title>Menu - Pizza Nation</title>
  <!-- New CSS file connection -->
  <link rel="stylesheet" type="text/css" href="menu.css">
</head>
<body>


<!-- Brand Section with Animation -->
<div class="brand-box">
  <h1 class="brand-name"> <span class="animate-text">Pizza Nation</span></h1>
  <p class="tagline">Nation of Flavours — Delivered Fresh ✨</p>
</div>


<form method="POST" action="order.php<?php if(isset($_GET['order_id'])) echo '?order_id=' . (int)$_GET['order_id']; ?>">

  <div class="menu-grid">
    <?php while($item = $result->fetch_assoc()): ?>
      <div class="item">
        <?php if (!empty($item['image'])): ?>
          <img src="<?= htmlspecialchars($item['image']); ?>" alt="<?= htmlspecialchars($item['name']); ?>">
        <?php else: ?>
          <img src="default-food.jpg" alt="Food Image">
        <?php endif; ?>

        <h3><?= htmlspecialchars($item['name']); ?></h3>
        <p>₹<?= number_format($item['price'],2); ?></p>

        <label>
          <input type="checkbox" name="menu_item_id[]" value="<?= $item['id']; ?>">
          Add to Cart
        </label>
        <br>

        <label>Quantity:</label>
        <input type="number" name="quantity[<?= $item['id']; ?>]" value="1" min="1">
      </div>
    <?php endwhile; ?>
  </div>



  <button type="submit" class="order-btn">Order Now</button>
</form>

</body>
</html>
