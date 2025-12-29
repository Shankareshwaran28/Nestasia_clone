<?php
session_start();
include("Admin/config.php");

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit;
}

$customer_id = $_SESSION['customer_id'];  // STRING: CUS001
$product_id  = $_GET['product_id'] ?? "";

if ($product_id === "") {
    header("Location: wishlist.php");
    exit;
}

$stmt = $conn->prepare("
    DELETE FROM wishlist 
    WHERE customer_id = ? AND product_id = ?
    LIMIT 1
");
$stmt->bind_param("ss", $customer_id, $product_id); // <-- IMPORTANT FIX
$stmt->execute();

if ($stmt->affected_rows > 0) {
    header("Location: wishlist.php?removed=1");
} else {
    header("Location: wishlist.php?notfound=1");
}
exit;
?>
