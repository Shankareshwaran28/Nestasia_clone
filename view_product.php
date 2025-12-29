<?php
session_start();
include(__DIR__ . "/Admin/config.php");

// Handle wishlist add (non-AJAX)
if (isset($_POST['add_wishlist']) && isset($_POST['product_id'])) {
    if (!isset($_SESSION['customer_id'])) {
        header("Location: login.php");
        exit;
    }
    $customer_id = mysqli_real_escape_string($conn, $_SESSION['customer_id']);
    $product_id = mysqli_real_escape_string($conn, $_POST['product_id']);

    // Check if already in wishlist
    $check = $conn->query("SELECT id FROM wishlist WHERE customer_id='$customer_id' AND product_id='$product_id'");
    if ($check->num_rows === 0) {
        $conn->query("INSERT INTO wishlist (customer_id, product_id) VALUES ('$customer_id', '$product_id')");
    }
    header("Location: ".$_SERVER['REQUEST_URI']);
    exit;
}

// Handle add to cart (non-AJAX)
if (isset($_POST['add_cart']) && isset($_POST['product_id'])) {
    if (!isset($_SESSION['customer_id'])) {
        header("Location: login.php");
        exit;
    }
    $customer_id = mysqli_real_escape_string($conn, $_SESSION['customer_id']);
    $product_id = mysqli_real_escape_string($conn, $_POST['product_id']);

    // Check if already in cart
    $check = $conn->query("SELECT id, quantity FROM cart WHERE customer_id='$customer_id' AND product_id='$product_id'");
    if ($check->num_rows === 0) {
        $conn->query("INSERT INTO cart (customer_id, product_id, quantity) VALUES ('$customer_id', '$product_id', 1)");
    } else {
        $row = $check->fetch_assoc();
        $newQty = $row['quantity'] + 1;
        $conn->query("UPDATE cart SET quantity='$newQty' WHERE id=".$row['id']);
    }
    header("Location: ".$_SERVER['REQUEST_URI']);
    exit;
}

// -------------------------
// 1. LOAD CATEGORIES + SUBCATEGORIES
// -------------------------
$categories = [];
$getCats = $conn->query("SELECT * FROM categories ORDER BY id ASC");
if ($getCats && $getCats->num_rows > 0) {
    while ($cat = $getCats->fetch_assoc()) {
        $catId = mysqli_real_escape_string($conn, $cat['category_id']);
        $subData = [];
        $sub = $conn->query("SELECT * FROM subcategories WHERE category_id='$catId' ORDER BY id ASC");
        if ($sub && $sub->num_rows > 0) {
            while ($s = $sub->fetch_assoc()) $subData[] = $s;
        }
        $categories[] = [
            "category_id" => $cat['category_id'],
            "category_name" => $cat['category_name'],
            "subcategories" => $subData
        ];
    }
}

// -------------------------
// 2. LOAD SUBCATEGORY + PRODUCTS
// -------------------------
if (!isset($_GET['subcategory_id'])) die("No subcategory selected.");
$sub_id = mysqli_real_escape_string($conn, $_GET['subcategory_id']);

// Subcategory info
$subQ = $conn->query("SELECT * FROM subcategories WHERE subcategory_id='$sub_id'");
if (!$subQ || $subQ->num_rows === 0) die("Subcategory not found.");
$subcategory = $subQ->fetch_assoc();

// Load products
$prodResult = $conn->query("SELECT * FROM products WHERE subcategory_id='$sub_id' ORDER BY id ASC");

// Fetch wishlist count
$wishlist_count = 0;
if (isset($_SESSION['customer_id'])) {
    $cid = mysqli_real_escape_string($conn, $_SESSION['customer_id']);
    $wc = $conn->query("SELECT COUNT(*) as total FROM wishlist WHERE customer_id='$cid'");
    if ($wc) $wishlist_count = $wc->fetch_assoc()['total'];
}

// Fetch cart count
$cart_count = $_SESSION['cart_count'] ?? 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($subcategory['subcategory_name']) ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
<script>
    // Simple mobile menu toggle
    document.addEventListener('DOMContentLoaded', () => {
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');
        if (mobileMenuBtn && mobileMenu) {
            mobileMenuBtn.addEventListener('click', () => {
                mobileMenu.classList.toggle('hidden');
            });
        }
    });
</script>
</head>
<body class="bg-gray-100">

<!-- ================== HEADER ================== -->
<!-- TOP SALE BAR -->
<div class="bg-[#b79c61] text-white text-center py-2 text-sm font-medium relative">
    B.O.T.M. SALE IS LIVE | CODE: NESTBOTM10
    <a href="#" class="absolute right-4 top-1/2 -translate-y-1/2 text-white hover:underline flex items-center transition">
        <svg class="w-5 h-5 mr-1" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
        </svg>
        OUR STORES
    </a>
</div>

<!-- HEADER -->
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
                                       class="block py-2 hover:text-amber-600"
                                       style="color: #C7AA6A;">
                                        <?= htmlspecialchars($sub['subcategory_name']) ?>
                                    </a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <a href="view_category.php?category_id=<?= $category['category_id'] ?>"
                                   class="block py-2 hover:text-amber-600"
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

                            <a href="profile.php" class="block px-4 py-2 hover:bg-gray-100">
                                👤 View Profile
                            </a>

                            <a href="orders.php" class="block px-4 py-2 hover:bg-gray-100">
                                📦 My Orders
                            </a>

                            <hr>

                            <a href="logout.php"
                               class="block px-4 py-2 text-red-600 hover:bg-red-50">
                                🚪 Logout
                            </a>
                        </div>

                    <?php else: ?>

                        <!-- USER ICON (LOGGED OUT → LOGIN) -->
                        <a href="login.php" class="text-gray-600 hover:text-black">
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
                <a href="cart.php" class="text-gray-600 hover:text-black">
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


<!-- ================== PRODUCT GRID ================== -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-8">

    <!-- Page Title -->
    <h1 class="text-2xl sm:text-3xl font-bold mb-8">
        <?= htmlspecialchars($subcategory['subcategory_name'] ?? 'Products') ?>
    </h1>

    <!-- Products Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-8">

        <?php if ($prodResult && $prodResult->num_rows > 0): ?>
            <?php while ($p = $prodResult->fetch_assoc()): ?>

                <!-- PRODUCT CARD -->
                <div class="max-w-sm mx-auto bg-white rounded-xl shadow-md hover:shadow-xl transition overflow-hidden flex flex-col">

                    <!-- Image -->
                    <div class="relative">
                        <img
                            src="Admin/uploads/<?= htmlspecialchars($p['image']) ?>"
                            alt="<?= htmlspecialchars($p['product_name']) ?>"
                            class="w-full h-96 object-cover"
                        >

                        <!-- Wishlist -->
                        <form method="POST" class="absolute top-4 right-4">
                            <input type="hidden" name="product_id" value="<?= htmlspecialchars($p['product_id']) ?>">
                            <button type="submit" name="add_wishlist"
                                class="text-gray-400 hover:text-red-500 transition">
                                <i class="fa-regular fa-heart text-2xl"></i>
                            </button>
                        </form>

                        <!-- Cart -->
                        <form method="POST" class="absolute bottom-4 right-4">
                            <input type="hidden" name="product_id" value="<?= htmlspecialchars($p['product_id']) ?>">
                            <button type="submit" name="add_cart"
                                class="text-gray-600 hover:text-green-600 transition">
                                <i class="fa-solid fa-shopping-bag text-2xl"></i>
                            </button>
                        </form>
                    </div>

                    <!-- Details -->
                    <div class="p-6 flex flex-col flex-grow">
                        <h3 class="text-lg font-medium text-gray-900 leading-tight line-clamp-2">
                            <?= htmlspecialchars($p['product_name']) ?>
                        </h3>

                        <div class="mt-4">
                            <span class="text-2xl font-bold text-gray-900">
                                ₹<?= number_format($p['price'], 2) ?>
                            </span>
                        </div>

                        <a href="place_order.php?product_id=<?= urlencode($p['product_id']) ?>"
   class="mt-6 block text-center bg-[#C7AA6A] text-white py-3 rounded-lg font-medium hover:bg-[#b3945a] transition">
    Buy Now
</a>
                    </div>
                </div>
                <!-- END CARD -->

            <?php endwhile; ?>
        <?php else: ?>
            <p class="col-span-full text-center text-gray-500 py-10">
                No products found.
            </p>
        <?php endif; ?>

    </div>
</div>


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
              placeholder="Enter your email"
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