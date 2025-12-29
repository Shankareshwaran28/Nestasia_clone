<?php
session_start();
include("Admin/config.php");

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer-master/src/Exception.php';
require 'PHPMailer-master/src/PHPMailer.php';
require 'PHPMailer-master/src/SMTP.php';

// -----------------------------
// Ensure user is logged in
// -----------------------------
if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit;
}

$customer_id = $_SESSION['customer_id'];

// -----------------------------
// Fetch categories for navbar
// -----------------------------
$categories = [];
$catQuery = $conn->query("SELECT * FROM categories ORDER BY category_id ASC");
if ($catQuery && $catQuery->num_rows > 0) {
    while ($cat = $catQuery->fetch_assoc()) {
        $catId = $cat['category_id'];

        $subQuery = $conn->prepare("SELECT * FROM subcategories WHERE category_id=? ORDER BY subcategory_id ASC");
        $subQuery->bind_param("s", $catId);
        $subQuery->execute();
        $subResult = $subQuery->get_result();

        $subcategories = [];
        while ($sub = $subResult->fetch_assoc()) {
            $subcategories[] = $sub;
        }

        $cat['subcategories'] = $subcategories;
        $categories[] = $cat;
        $subQuery->close();
    }
}

// -----------------------------
// Cart Quantity Badge
// -----------------------------
$cartQtyCount = 0;
$cartCountStmt = $conn->prepare("SELECT SUM(quantity) as total_qty FROM cart WHERE customer_id=?");
$cartCountStmt->bind_param("s", $customer_id);
$cartCountStmt->execute();
$cartCountRow = $cartCountStmt->get_result()->fetch_assoc();
$cartQtyCount = (int)($cartCountRow['total_qty'] ?? 0);
$cartCountStmt->close();

// -----------------------------
// Fetch Customer Email & Name
// -----------------------------
$customer_name = "Customer";
$customer_email = "";

$userQuery = $conn->prepare("SELECT * FROM users WHERE customer_id=? LIMIT 1");
$userQuery->bind_param("s", $customer_id);
$userQuery->execute();
$userResult = $userQuery->get_result();

if ($user = $userResult->fetch_assoc()) {
    $customer_email = $user['email'] ?? $user['user_email'] ?? '';
    $customer_name = $user['full_name'] ?? $user['name'] ?? $user['username'] ?? 'Customer';
}
$userQuery->close();

// -----------------------------
// Fetch Wishlist Count
// -----------------------------
$wishlist_count = 0;
$wishlist_stmt = $conn->prepare("SELECT COUNT(*) as total FROM wishlist WHERE customer_id=?");
$wishlist_stmt->bind_param("s", $customer_id);
$wishlist_stmt->execute();
$wishlist_result = $wishlist_stmt->get_result()->fetch_assoc();
$wishlist_count = (int)($wishlist_result['total'] ?? 0);

// -----------------------------
// Handle Order Placement
// -----------------------------
$order_success = false;
$order_id_display = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $address = trim($_POST['address'] ?? '');
    $mobile  = trim($_POST['mobile'] ?? '');
    $payment_type = trim($_POST['payment_type'] ?? '');

    if (empty($address) || empty($mobile)) {
        die("Address and Mobile are required. <a href='checkout.php'>Go back</a>");
    }

    // Fetch cart items with product details
    $cartQuery = $conn->prepare("
        SELECT c.product_id, c.quantity, p.price, p.product_name
        FROM cart c
        JOIN products p ON c.product_id = p.product_id
        WHERE c.customer_id=?
    ");
    $cartQuery->bind_param("s", $customer_id);
    $cartQuery->execute();
    $cartResult = $cartQuery->get_result();

    if ($cartResult->num_rows === 0) {
        die("Your cart is empty. <a href='index.php'>Shop Now</a>");
    }

    // Generate Order ID (ORD001 style)
    $lastOrder = $conn->query("SELECT order_id FROM orders ORDER BY id DESC LIMIT 1")->fetch_assoc();
    if ($lastOrder && preg_match('/ORD(\d+)/', $lastOrder['order_id'], $match)) {
        $newNum = (int)$match[1] + 1;
    } else {
        $newNum = 1;
    }
    $order_id = "ORD" . str_pad($newNum, 3, "0", STR_PAD_LEFT);
    $order_id_display = $order_id;

    // Prepare for email
    $items_list = "";
    $total_amount = 0;

    $conn->begin_transaction();

    try {
        // Insert cart items into orders
        $insertStmt = $conn->prepare("
            INSERT INTO orders (order_id, user_id, product_id, quantity, price, address, mobile, payment_type)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        while ($item = $cartResult->fetch_assoc()) {
            $quantity = (int)$item['quantity'];
            $price = (float)$item['price'];
            $line_total = $quantity * $price;
            $total_amount += $line_total;

            $items_list .= htmlspecialchars($item['product_name']) . " (Qty: $quantity) - ₹" . number_format($line_total, 2) . "<br>";

            $insertStmt->bind_param(
                "sssidsss",
                $order_id,
                $customer_id,
                $item['product_id'],
                $quantity,
                $price,
                $address,
                $mobile,
                $payment_type
            );
            $insertStmt->execute();
        }
        $insertStmt->close();

        // Clear cart
        $clearCart = $conn->prepare("DELETE FROM cart WHERE customer_id=?");
        $clearCart->bind_param("s", $customer_id);
        $clearCart->execute();
        $clearCart->close();

        $conn->commit();

        // Send Confirmation Email
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = "smtp.gmail.com";
            $mail->SMTPAuth   = true;
            $mail->Username   = "mrx172025@gmail.com";
            $mail->Password   = "ojmxhovbwllilryj";
            $mail->SMTPSecure = "tls";
            $mail->Port       = 587;

            $mail->setFrom("mrx172025@gmail.com", "SilverStore");
            $mail->addAddress($customer_email, $customer_name);

            $mail->isHTML(true);
            $mail->Subject = "Order Confirmation - $order_id";

            $mail->Body = "
                <h2>Hello $customer_name,</h2>
                <p>Thank you for your order!</p>
                <h3>Your Order <strong>$order_id</strong> has been placed successfully.</h3>
                <h4>Order Details:</h4>
                <p>$items_list</p>
                <p><strong>Total Amount:</strong> ₹" . number_format($total_amount, 2) . "</p>
                <p><strong>Estimated Delivery:</strong> 4–6 Business Days</p>
                <br>
                <p>Warm regards,<br>SilverStore Support</p>
            ";

            $mail->send();
        } catch (Exception $e) {
            error_log("Mailer Error: " . $mail->ErrorInfo);
        }

        $order_success = true;

    } catch (Exception $e) {
        $conn->rollback();
        die("Order failed: " . $e->getMessage());
    }
}
$order_success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Here you would normally process the order, e.g., save to database
    // For demonstration, we just set success to true
    $order_success = true;

    // Optionally, clear POST data to avoid resubmission
    // $_POST = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Place Order</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
<script>
    // Mobile menu toggle
    document.addEventListener('DOMContentLoaded', () => {
        const btn = document.getElementById('mobile-menu-btn');
        const menu = document.getElementById('mobile-menu');
        if (btn && menu) {
            btn.addEventListener('click', () => menu.classList.toggle('hidden'));
        }
    });
</script>
</head>
<body class="bg-gray-100 min-h-screen">

<!-- HEADER (same as before with Orders icon) -->
<!-- Top Announcement Bar -->
<div class="bg-[#b79c61] text-white text-center py-2 text-sm font-medium relative">
    B.O.T.M. SALE IS LIVE | CODE: NESTBOTM10
    <a href="#" class="absolute right-4 top-1/2 -translate-y-1/2 text-white hover:underline flex items-center transition">
        <i class="fas fa-map-marker-alt mr-1"></i> OUR STORES
    </a>
</div>

<!-- Main Header + Navbar -->
<nav class="bg-white shadow-md sticky top-0 z-50">
    <div class="mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-20 max-w-7xl mx-auto">

            <!-- LOGO -->
            <a href="index.php" class="flex items-center">
                <img src="https://nestasia.in/cdn/shop/files/Nestasia_website_top_logo_x200.svg"
                     class="h-14 w-auto object-contain">
            </a>

            <!-- DESKTOP MENU -->
            <div class="hidden lg:flex items-center flex-1 justify-center gap-8
                        text-amber-900 text-xs font-medium uppercase tracking-wider">

                <a href="newin.php" class="hover:text-amber-600">New In</a>
                <a href="xmas.php" class="hover:text-amber-600 flex items-center gap-1">
                    Xmas 🎄
                </a>

                <!-- DYNAMIC CATEGORIES -->
                <?php foreach ($categories as $category): ?>
                    <div class="relative">
                        <button
                            onclick="toggleDropdown('cat<?= $category['category_id'] ?>')"
                            class="flex items-center gap-1 hover:text-amber-600">
                            <?= htmlspecialchars($category['category_name']) ?>
                            <!-- Chevron -->
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4"
                                 fill="none" viewBox="0 0 24 24"
                                 stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <!-- CATEGORY DROPDOWN -->
                        <div id="cat<?= $category['category_id'] ?>"
                             class="hidden absolute left-1/2 -translate-x-1/2 top-full mt-3
                                    w-56 bg-white shadow-lg border-t-4 border-amber-600
                                    rounded-b-md py-4 px-6 z-50">

                            <?php if (!empty($category['subcategories'])): ?>
                                <?php foreach ($category['subcategories'] as $sub): ?>
                                    <a href="view_product.php?subcategory_id=<?= $sub['subcategory_id'] ?>"
                                       class="block py-2 hover:text-amber-600 no-underline"
                                       style="color: #C7AA6A;">
                                        <?= htmlspecialchars($sub['subcategory_name']) ?>
                                    </a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <a href="view_category.php?category_id=<?= $category['category_id'] ?>"
                                   class="block py-2 hover:text-amber-600 no-underline"
                                   style="color: #C7AA6A;">
                                    View All
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <a href="sale.php" class="text-red-600">Sale</a>
                <a href="gifts.php">Gifts 🎁</a>
                <a href="kids.php">Kids 🎈</a>

                <!-- SEARCH -->
                <button class="text-gray-600 hover:text-black">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6"
                         fill="none" viewBox="0 0 24 24"
                         stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1 0 3.75 10.65
                                 a7.5 7.5 0 0 0 12.9 5.25Z" />
                    </svg>
                </button>

                <!-- WISHLIST -->
                <a href="wishlist.php" class="text-gray-600 hover:text-black">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6"
                         fill="none" viewBox="0 0 24 24"
                         stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5
                                 -1.935 0-3.597 1.126-4.312 2.733
                                 -.715-1.607-2.377-2.733-4.313-2.733
                                 C5.1 3.75 3 5.765 3 8.25
                                 c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                    </svg>
                </a>

                <!-- PROFILE -->
                <div class="relative">
                    <?php if (isset($_SESSION['user_id'])): ?>

                        <!-- USER ICON (LOGGED IN) -->
                        <button onclick="toggleDropdown('profileMenu')"
                                class="text-gray-600 hover:text-black">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                 class="w-6 h-6"
                                 fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor"
                                 stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M15.75 6a3.75 3.75 0 1 1-7.5 0
                                         3.75 3.75 0 0 1 7.5 0ZM4.5 20.25
                                         a7.5 7.5 0 0 1 15 0" />
                            </svg>
                        </button>

                        <!-- PROFILE DROPDOWN -->
                        <div id="profileMenu"
                             class="hidden absolute right-0 top-full mt-3 w-44
                                    bg-white shadow-lg rounded-lg border py-2 z-50">

                            <a href="profile.php" class="block px-4 py-2 hover:bg-gray-100 no-underline">
                                👤 View Profile
                            </a>

                            <a href="orders.php" class="block px-4 py-2 hover:bg-gray-100 no-underline">
                                📦 My Orders
                            </a>

                            <hr>

                            <a href="logout.php"
                               class="block px-4 py-2 text-red-600 hover:bg-red-50 no-underline">
                                🚪 Logout
                            </a>
                        </div>

                    <?php else: ?>

                        <!-- USER ICON (LOGGED OUT → LOGIN) -->
                        <a href="login.php" class="text-gray-600 hover:text-black no-underline">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                 class="w-6 h-6"
                                 fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor"
                                 stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M15.75 6a3.75 3.75 0 1 1-7.5 0
                                         3.75 3.75 0 0 1 7.5 0ZM4.5 20.25
                                         a7.5 7.5 0 0 1 15 0" />
                            </svg>
                        </a>

                    <?php endif; ?>
                </div>

                <!-- CART -->
                <a href="cart.php" class="text-gray-600 hover:text-black no-underline">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6"
                         fill="none" viewBox="0 0 24 24"
                         stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M2.25 3h1.5l1.5 12.75h11.25
                                 M6.75 21a.75.75 0 1 1-1.5 0
                                 .75.75 0 0 1 1.5 0Zm10.5 0
                                 a.75.75 0 1 1-1.5 0
                                 .75.75 0 0 1 1.5 0ZM5.25 6h15l-1.5 9H6.75" />
                    </svg>
                </a>

            </div>
        </div>
    </div>
</nav>

<!-- DROPDOWN SCRIPT -->
<script>
    function toggleDropdown(id) {
        document.querySelectorAll('[id^="cat"], #profileMenu').forEach(el => {
            if (el.id !== id) el.classList.add('hidden');
        });
        document.getElementById(id).classList.toggle('hidden');
    }
</script>

<!-- Hover Underline Effect CSS -->
<style>
    .hover-underline::after {
        content: '';
        position: absolute;
        width: 0;
        height: 2px;
        bottom: 0;
        left: 50%;
        background-color: #b79c61;
        transition: all 0.3s ease;
        transform: translateX(-50%);
    }
    .hover-underline:hover::after {
        width: 100%;
    }
</style>

<!-- DESKTOP NAVIGATION (same as before) -->
<nav class="bg-[#0f172a] text-white hidden lg:block">
    <!-- ... same navigation ... -->
</nav>

<!-- MAIN CONTENT -->
<!-- PLACE ORDER FORM -->
<div class="min-h-screen flex items-center justify-center px-6 bg-gradient-to-br from-[#f5e8d1] via-white to-[#e8d9bf]">
    <div class="bg-white/95 backdrop-blur-lg w-full max-w-5xl rounded-3xl shadow-2xl border border-gray-100 p-10">

        <?php if ($order_success): ?>
            <!-- SUCCESS MESSAGE -->
            <div class="bg-green-100 border border-green-400 text-green-700 px-6 py-4 rounded-xl mb-6 text-center">
                <h3 class="text-lg font-semibold">Order Placed Successfully!</h3>
                <p class="text-sm mt-1">Thank you for your order. We will process it shortly.</p>
            </div>
        <?php endif; ?>

        <form method="post" class="space-y-0">

            <!-- FORM HEADER -->
            <div class="bg-white/50 px-10 py-6 border-b border-gray-200 rounded-t-3xl">
                <h2 class="text-2xl font-bold text-gray-800">Billing Details</h2>
                <p class="text-sm text-gray-500 mt-1">
                    Please enter your details to complete the order
                </p>
            </div>

            <!-- FORM BODY -->
            <div class="px-10 py-8 grid grid-cols-1 lg:grid-cols-2 gap-10">
                <!-- LEFT COLUMN -->
                <div class="space-y-6">
                    <div class="grid grid-cols-2 gap-6">
                        <div>
                            <label class="block mb-2 text-sm font-semibold text-gray-700">First Name</label>
                            <input type="text" name="first_name" required
                                   class="w-full border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-amber-500 focus:outline-none bg-white/80">
                        </div>

                        <div>
                            <label class="block mb-2 text-sm font-semibold text-gray-700">Last Name</label>
                            <input type="text" name="last_name" required
                                   class="w-full border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-amber-500 focus:outline-none bg-white/80">
                        </div>
                    </div>

                    <div>
                        <label class="block mb-2 text-sm font-semibold text-gray-700">Email Address</label>
                        <input type="email" name="email" required
                               value="<?= htmlspecialchars($customer_email ?? '') ?>"
                               class="w-full border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-amber-500 focus:outline-none bg-white/80">
                    </div>

                    <div>
                        <label class="block mb-2 text-sm font-semibold text-gray-700">Phone Number</label>
                        <input type="text" name="mobile" required
                               class="w-full border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-amber-500 focus:outline-none bg-white/80">
                    </div>
                </div>

                <!-- RIGHT COLUMN -->
                <div class="space-y-6">
                    <div>
                        <label class="block mb-2 text-sm font-semibold text-gray-700">Delivery Address</label>
                        <textarea name="address" rows="6" required
                                  class="w-full border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-amber-500 focus:outline-none bg-white/80"></textarea>
                    </div>

                    <div>
                        <label class="block mb-2 text-sm font-semibold text-gray-700">Payment Method</label>
                        <select name="payment_type" required
                                class="w-full border border-gray-300 rounded-xl px-4 py-3 bg-white/80 focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            <option value="">Select Payment Type</option>
                            <option value="Cash on Delivery">Cash on Delivery</option>
                            <option value="Online Payment">Online Payment</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- FORM FOOTER -->
            <div class="px-10 py-6 flex justify-end">
                <button type="submit"
                        class="bg-[#C7AA6A] hover:bg-[#b89a5b] text-white text-lg font-semibold px-12 py-4 rounded-xl transition shadow-lg">
                    Place Order
                </button>
            </div>

        </form>
    </div>
</div>



<!-- FOOTER -->
<footer class="bg-[#FBF7EF] text-gray-700">
  <div class="max-w-7xl mx-auto px-6 py-14">

    <!-- GRID -->
    <div class="grid grid-cols-1 md:grid-cols-6 gap-10">

      <!-- BRAND / NEWSLETTER -->
      <div class="md:col-span-2 space-y-6">
        <h2 class="text-5xl font-[cursive] text-[#C7AA6A]">nestasia</h2>

        <div>
          <h4 class="font-semibold text-black mb-3">Stay In Touch</h4>
          <p class="text-sm leading-relaxed mb-4">
            Sign up for exclusive offers, original stories, events and more.
          </p>

          <div class="flex items-center border-b border-gray-400 pb-2 max-w-sm">
            <input
              type="email"
              placeholder="kabiraja8668@gmail.com"
              class="bg-transparent outline-none w-full text-sm"
            />
            <span class="text-xl ml-2">→</span>
          </div>
        </div>

        <!-- CONTACT -->
        <div>
          <h4 class="font-semibold text-black mb-3">Contact us</h4>
          <div class="flex items-center gap-4 text-sm">
            <span class="flex items-center gap-2">
              ✉ info@nestasia.in
            </span>
          </div>
          <div class="flex items-center gap-4 text-sm mt-2">
            <span class="flex items-center gap-2">
              💬 +91 9903504754
            </span>
          </div>
        </div>
      </div>

      <!-- TOP CATEGORIES -->
      <div>
        <h4 class="font-semibold text-black mb-4">Top Categories</h4>
        <ul class="space-y-2 text-sm">
          <li>Dining</li>
          <li>Kitchen</li>
          <li>Décor</li>
          <li>Bath + Storage</li>
          <li>Gifts</li>
          <li>Bag</li>
          <li>Luxe</li>
          <li>Soft Furnishing</li>
          <li>Stationery</li>
        </ul>
      </div>

      <!-- DECOR -->
      <div>
        <h4 class="font-semibold text-black mb-4">Decor</h4>
        <ul class="space-y-2 text-sm">
          <li>Flower Vases</li>
          <li>Candles + Votives</li>
          <li>Photo Frame</li>
          <li>Decor Objects</li>
          <li>Dried Flowers</li>
          <li>Wall Decor</li>
          <li>Wall Mirror</li>
          <li>Boxes</li>
        </ul>
      </div>

      <!-- ABOUT US -->
      <div>
        <h4 class="font-semibold text-black mb-4">About us</h4>
        <ul class="space-y-2 text-sm">
          <li>Our Story</li>
          <li>Store Locator</li>
          <li>Nestasia Board</li>
          <li>Blog</li>
          <li>Careers</li>
          <li>Designer Affiliate Program</li>
          <li>Nestasia Store Events</li>
        </ul>
      </div>

      <!-- QUICK LINKS -->
      <div>
        <h4 class="font-semibold text-black mb-4">Quick Links</h4>
        <ul class="space-y-2 text-sm">
          <li>Shop All</li>
          <li>Sale</li>
          <li>Gifts For Christmas</li>
          <li>Gifts For New Year</li>
          <li>Gift Cards</li>
          <li>Offers</li>
        </ul>
      </div>

      <!-- HELP -->
      <div>
        <h4 class="font-semibold text-black mb-4">Help</h4>
        <ul class="space-y-2 text-sm">
          <li>Create a Return</li>
          <li>Shipping</li>
          <li>Privacy Policy</li>
          <li>Return Policy</li>
          <li>Terms & Conditions</li>
          <li>Contact Us</li>
          <li>FAQs</li>
        </ul>
      </div>
    </div>

    <!-- PAYMENT ROW -->
    <div class="flex flex-col md:flex-row items-center justify-between mt-14 gap-6">
      <p class="text-sm">We Accept</p>
      <div class="flex items-center gap-4">
        <img src="https://upload.wikimedia.org/wikipedia/commons/5/5e/Visa_Inc._logo.svg" class="h-6" />
        <img src="https://upload.wikimedia.org/wikipedia/commons/2/2a/Mastercard-logo.svg" class="h-6" />
        <img src="rupay_icon.svg" class="h-6" />
        <img src="paytm_icon.svg" class="h-6" />
        <span class="text-sm">and more..</span>
      </div>
    </div>

    <!-- BOTTOM BAR -->
    <div class="border-t border-gray-300 mt-10 pt-6 text-center text-sm text-gray-600">
      New Leaf Retail Technologies Private Limited © 2025
    </div>

  </div>
</footer>

</body>
</html>