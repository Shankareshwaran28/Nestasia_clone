<?php
session_start();
require 'Admin/config.php';

/* -----------------------------------------
   1. CHECK PRODUCT ID
------------------------------------------ */
if (!isset($_GET['product_id']) || empty($_GET['product_id'])) {
    header("Location: products.php");
    exit;
}

$product_id = intval($_GET['product_id']);

/* -----------------------------------------
   2. CHECK USER SESSION
------------------------------------------ */
if (!isset($_SESSION['customer_id'])) {
    $_SESSION['customer_id'] = "GUEST-" . rand(1000, 9999);
}
$customer_id = $_SESSION['customer_id'];

/* -----------------------------------------
   3. CHECK IF ALREADY IN WISHLIST
------------------------------------------ */
$check = $conn->prepare("SELECT id FROM wishlist WHERE product_id=? AND customer_id=? LIMIT 1");
$check->bind_param("is", $product_id, $customer_id);
$check->execute();
$res = $check->get_result();

$is_duplicate = ($res->num_rows > 0);

/* -----------------------------------------
   4. INSERT ONLY IF NOT EXISTS
------------------------------------------ */
if (!$is_duplicate) {
    $insert = $conn->prepare("INSERT INTO wishlist (product_id, customer_id) VALUES (?, ?)");
    $insert->bind_param("is", $product_id, $customer_id);
    $insert->execute();
}
?>
<!DOCTYPE html>
<html>
<head>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

<script>
Swal.fire({
    icon: '<?php echo $is_duplicate ? "info" : "success"; ?>',
    title: 'Wishlist',
    text: '<?php echo $is_duplicate 
        ? "Item already in your wishlist!" 
        : "Added to your wishlist successfully!"; ?>',
    timer: 1500,
    showConfirmButton: false
}).then(() => {
    window.location.href = "wishlist.php";  // redirect to wishlist page
});
</script>

</body>
</html>
