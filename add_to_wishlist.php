<?php
session_start();
include(__DIR__ . "/Admin/config.php"); // DB connection only

// Prevent extra whitespace/output
ob_start();

// 1️⃣ Check if user is logged in
if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit;
}

$customer_id = mysqli_real_escape_string($conn, $_SESSION['customer_id']);

// 2️⃣ Validate product ID
if (!isset($_POST['product_id']) || empty($_POST['product_id'])) {
    echo "<p class='text-red-500'>No product selected.</p>";
    exit;
}

$product_id = intval($_POST['product_id']);
if ($product_id <= 0) {
    echo "<p class='text-red-500'>Invalid product selected.</p>";
    exit;
}

// 3️⃣ Check if product already exists in wishlist
$stmtCheck = $conn->prepare("SELECT id FROM wishlist WHERE customer_id=? AND product_id=?");
$stmtCheck->bind_param("si", $customer_id, $product_id);
$stmtCheck->execute();
$resultCheck = $stmtCheck->get_result();
if ($resultCheck->num_rows > 0) {
    $stmtCheck->close();
    echo "<p class='text-yellow-500'>This product is already in your wishlist.</p>";
    exit;
}
$stmtCheck->close();

// 4️⃣ Insert product into wishlist
$stmtInsert = $conn->prepare("INSERT INTO wishlist (customer_id, product_id, added_at) VALUES (?, ?, NOW())");
$stmtInsert->bind_param("si", $customer_id, $product_id);
$inserted = $stmtInsert->execute();
$stmtInsert->close();

if ($inserted) {
    echo "<p class='text-green-500'>Product added to your wishlist successfully!</p>";
} else {
    echo "<p class='text-red-500'>Error adding product to wishlist: " . htmlspecialchars($conn->error) . "</p>";
}

ob_end_flush();
exit;
