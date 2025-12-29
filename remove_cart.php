<?php
session_start();
include(__DIR__ . "/Admin/config.php");

if(!isset($_SESSION['customer_id'])){
    header("Location: login.php");
    exit;
}

$customer_id = $_SESSION['customer_id'];

if(isset($_GET['cart_id'])){
    $cart_id = intval($_GET['cart_id']);

    $delete = $conn->prepare("DELETE FROM cart WHERE id=? AND customer_id=?");
    $delete->bind_param("is", $cart_id, $customer_id);
    $delete->execute();

    // Update session cart count
    $countResult = $conn->prepare("SELECT SUM(quantity) as total_qty FROM cart WHERE customer_id=?");
    $countResult->bind_param("s", $customer_id);
    $countResult->execute();
    $countData = $countResult->get_result()->fetch_assoc();
    $_SESSION['cart_count'] = (int)$countData['total_qty'];

    header("Location: cart.php");
    exit;
}
