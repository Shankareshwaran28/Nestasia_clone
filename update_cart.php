<?php
session_start();
include(__DIR__ . "/Admin/config.php");

// LOGIN CHECK
if(!isset($_SESSION['customer_id'])){
    header("Location: login.php");
    exit;
}

$customer_id = $_SESSION['customer_id'];

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $cart_id = intval($_POST['cart_id']);
    $quantity = max(1, intval($_POST['quantity'])); // minimum 1

    // Update only the quantity in cart table
    $update = $conn->prepare("UPDATE cart SET quantity=? WHERE id=? AND customer_id=?");
    $update->bind_param("iis", $quantity, $cart_id, $customer_id);
    $update->execute();
    $update->close();

    // DO NOT update $_SESSION['cart_count']

    // Redirect back to cart page
    header("Location: cart.php");
    exit;
}
