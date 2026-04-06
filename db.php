<?php
$host="localhost";
$user="root";
$pass="";
$db="zavibe_pizza";
$conn = new mysqli($host, $user, $pass, $db);

if($conn->connect_error){
    die("connection failed:".$conn->connect_error);

}
?>