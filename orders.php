<?php
session_start();
include("Admin/config.php");

// Check login
if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit;
}

$customer_id = $_SESSION['customer_id'];

// -----------------------------
// FETCH ORDERS
// -----------------------------
$orderQuery = $conn->prepare("
    SELECT o.id, o.order_id, o.product_id, o.price, o.address, o.mobile, o.created_at, p.product_name, p.image
    FROM orders o
    JOIN products p ON o.product_id = p.product_id
    WHERE o.user_id = ?
    ORDER BY o.id DESC
");
$orderQuery->bind_param("s", $customer_id);
$orderQuery->execute();
$orderResult = $orderQuery->get_result();

// Group orders by order_id
$orders = [];
while($row = $orderResult->fetch_assoc()) {
    $oid = $row['order_id'];
    if (!isset($orders[$oid])) {
        $orders[$oid] = [
            'order_id' => $oid,
            'address' => $row['address'],
            'mobile' => $row['mobile'],
            'created_at' => $row['created_at'],
            'items' => []
        ];
    }
    $orders[$oid]['items'][] = [
        'product_id' => $row['product_id'],
        'product_name' => $row['product_name'],
        'price' => $row['price'],
        'image' => $row['image']
    ];
}

// -----------------------------
// FETCH WISHLIST COUNT
// -----------------------------
$wishlist_count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM wishlist WHERE customer_id=?");
$wishlist_count_stmt->bind_param("s", $customer_id);
$wishlist_count_stmt->execute();
$wishlist_count_result = $wishlist_count_stmt->get_result()->fetch_assoc();
$wishlist_count = (int)($wishlist_count_result['total'] ?? 0);

// -----------------------------
// FETCH CART COUNT
// -----------------------------
$cart_count_stmt = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE customer_id=?");
$cart_count_stmt->bind_param("s", $customer_id);
$cart_count_stmt->execute();
$cart_count_result = $cart_count_stmt->get_result()->fetch_assoc();
$cart_count = (int)($cart_count_result['total'] ?? 0);

// -----------------------------
// FETCH CATEGORIES AND SUBCATEGORIES
// -----------------------------
$categories = [];
$catQuery = $conn->query("SELECT * FROM categories ORDER BY category_id ASC");
if($catQuery && $catQuery->num_rows > 0){
    while($cat = $catQuery->fetch_assoc()){
        $catId = $cat['category_id'];
        $subcategories = [];
        $subQuery = $conn->prepare("SELECT * FROM subcategories WHERE category_id=? ORDER BY subcategory_id ASC");
        $subQuery->bind_param("s", $catId);
        $subQuery->execute();
        $subResult = $subQuery->get_result();
        while($sub = $subResult->fetch_assoc()){
            $subcategories[] = $sub;
        }
        $cat['subcategories'] = $subcategories;
        $categories[] = $cat;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Orders</title>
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

<!-- HEADER -->
<!-- Top Promo Bar -->
<div class="bg-[#b79c61] text-white text-center py-2 text-sm font-medium relative">
    B.O.T.M. SALE IS LIVE | CODE: NESTBOTM10
    <a href="#" class="absolute right-4 top-1/2 -translate-y-1/2 text-white hover:underline flex items-center transition">
        <i class="fas fa-map-marker-alt mr-1"></i> OUR STORES
    </a>
</div>

<!-- Navbar -->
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

<!-- ORDERS LIST -->
<div class="min-h-screen flex flex-col items-center px-6 py-16 bg-gradient-to-br from-[#f5e8d1] via-white to-[#e8d9bf]">
    <h1 class="text-3xl sm:text-4xl font-bold mb-8 text-gray-800 text-center">My Orders</h1>

    <?php if(count($orders) > 0): ?>
        <div class="space-y-10 w-full max-w-6xl">
            <?php foreach($orders as $order): ?>
                <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
                    <!-- Order Header -->
                    <div class="bg-gray-50 px-8 py-6">
                        <h2 class="font-bold text-xl text-gray-800">Order ID: <?= htmlspecialchars($order['order_id']) ?></h2>
                        <p class="text-gray-600 mt-1 text-sm">Placed on: <?= htmlspecialchars($order['created_at']) ?></p>
                        <div class="mt-3 text-sm text-gray-600 space-y-1">
                            <p><span class="font-medium">Address:</span> <?= htmlspecialchars($order['address']) ?></p>
                            <p><span class="font-medium">Mobile:</span> <?= htmlspecialchars($order['mobile']) ?></p>
                        </div>
                    </div>

                    <!-- Items Table - Desktop View -->
                    <div class="hidden lg:block">
                        <table class="w-full text-base">
                            <thead class="bg-gray-100 border-b">
                                <tr>
                                    <th class="px-8 py-5 text-left font-medium text-gray-700 uppercase tracking-wider">Product</th>
                                    <th class="px-8 py-5 text-left font-medium text-gray-700 uppercase tracking-wider">Price</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php foreach($order['items'] as $item): ?>
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="px-8 py-5 flex items-center gap-6">
                                            <img src="Admin/uploads/<?= htmlspecialchars($item['image']) ?>" 
                                                 class="w-20 h-20 object-cover rounded-lg shadow-sm"
                                                 alt="<?= htmlspecialchars($item['product_name']) ?>">
                                            <span class="font-medium text-gray-800 text-lg"><?= htmlspecialchars($item['product_name']) ?></span>
                                        </td>
                                        <td class="px-8 py-5 text-gray-800 font-semibold text-lg">₹<?= number_format($item['price'],2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Items List - Mobile Card View -->
                    <div class="lg:hidden divide-y divide-gray-200">
                        <?php foreach($order['items'] as $item): ?>
                            <div class="p-6 flex gap-6">
                                <img src="Admin/uploads/<?= htmlspecialchars($item['image']) ?>" 
                                     class="w-28 h-28 object-cover rounded-lg shadow-sm"
                                     alt="<?= htmlspecialchars($item['product_name']) ?>">
                                <div class="flex-1">
                                    <h3 class="font-semibold text-gray-800 text-lg"><?= htmlspecialchars($item['product_name']) ?></h3>
                                    <p class="text-amber-600 font-bold mt-2 text-lg">₹<?= number_format($item['price'],2) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="text-gray-700 text-lg text-center mt-12">
            You have no orders yet. 
            <a href="index.php" 
               class="text-[#C7AA6A] underline hover:text-[#9f8854] transition-colors duration-200 font-medium">
                Shop now
            </a>.
        </p>
    <?php endif; ?>
</div>


<!-- FOOTER -->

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