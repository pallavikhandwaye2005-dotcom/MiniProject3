<?php
session_start();
include'db.php';
if(!isset($_SESSION ['user_id'])){
    die("YOU must be logged in to place an order.");
}
$menu_item_id = $_POST['menu__item_id'];
$quantity = $_POST['quantity'];
$user= $_SESSION['user_id'];

$itemQuery= "SELECT price FROM menu_items WHERE id = ?";
$stmt = $conn->prepare($itemQuery);
$stmt->bind_param("i",$menu_item_id);
$stmt->execute();
$result=$stmt->get_result();
$item=$result->fetch_assoc();

if(!$item){
    die("ITEM not found,");

}
$price=$item['price'];
$total_price=$price*$quantity;

$orderQuery = "INSERT INTO orders (user_id, total_price, status) VALUES(?,?,'pending')";
$orderstmt=$conn->prepare($orderQuery);
$orderstmt->bind_param("id",$user_id,$total_price);
$orderstmt->execute();
$order_id=$orderstmt->insert_id;

$orderItemQuery="INSERT INTO order_items(order_id,menu_item,quantity)VALUES(?,?,?)";
$orderItemstmt=$conn->prepare($orderItemQuery);
$orderItemstmt->bind_param("iii",$order_id,$menu_item_id,$quantity);
$orderItemstmt->execute();

echo"order places successfully! Your order ID is:".$order_id;

$stmt->close();
$orderstmt->close();
$orderItemstmt->close();
$conn->close();
?>