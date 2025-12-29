<?php
// === CONFIGURATION ===
include(__DIR__ . "/Admin/config.php"); // Database connection
session_start();

// === CHECK LOGIN ===
if(!isset($_SESSION['customer_id'])){
    header("Location: login.php"); // Redirect to login
    exit;
}

$customer_id = $_SESSION['customer_id'];

// === FETCH CART ITEMS ===
$cartQuery = "SELECT c.id as cart_id, c.quantity, p.product_id, p.product_name, p.price, p.image
              FROM cart c
              JOIN products p ON c.product_id = p.product_id
              WHERE c.customer_id = ?";
$stmt = $conn->prepare($cartQuery);
$stmt->bind_param("s", $customer_id);
$stmt->execute();
$cartResult = $stmt->get_result();

// === CALCULATE TOTAL AND CART QUANTITY ===
$total = 0;
$cartQtyCount = 0; // for header badge
$cartItems = [];
while($row = $cartResult->fetch_assoc()){
    $row['subtotal'] = $row['price'] * $row['quantity'];
    $total += $row['subtotal'];
    $cartQtyCount += $row['quantity'];
    $cartItems[] = $row;
}

// === FETCH CATEGORIES FOR NAVBAR ===
$categories = [];
$catQuery = "SELECT * FROM categories ORDER BY category_id ASC";
$catResult = $conn->query($catQuery);
if($catResult->num_rows > 0){
    while($cat = $catResult->fetch_assoc()){
        $catId = $cat['category_id'];
        $subcategories = [];
        $subQuery = "SELECT * FROM subcategories WHERE category_id = ? ORDER BY subcategory_id ASC";
        $stmtSub = $conn->prepare($subQuery);
        $stmtSub->bind_param("s", $catId);
        $stmtSub->execute();
        $subResult = $stmtSub->get_result();
        while($sub = $subResult->fetch_assoc()){
            $subcategories[] = $sub;
        }
        $cat['subcategories'] = $subcategories;
        $categories[] = $cat;
    }
}

// === FETCH WISHLIST COUNT ===
$wishlist_count = 0;
$wishlist_stmt = $conn->prepare("SELECT COUNT(*) as total FROM wishlist WHERE customer_id=?");
$wishlist_stmt->bind_param("s", $customer_id);
$wishlist_stmt->execute();
$wishlist_result = $wishlist_stmt->get_result()->fetch_assoc();
$wishlist_count = (int)($wishlist_result['total'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Cart - Silver Store</title>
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
<!-- Top Banner -->
<div class="bg-[#b79c61] text-white text-center py-2 text-sm font-medium relative">
    B.O.T.M. SALE IS LIVE | CODE: NESTBOTM10
    <a href="#" class="absolute right-4 top-1/2 -translate-y-1/2 text-white hover:underline flex items-center transition">
        <i class="fas fa-map-marker-alt mr-1"></i> OUR STORES
    </a>
</div>

<!-- Header / Navbar -->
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


<!-- CART CONTENT -->
<div class="min-h-screen flex flex-col items-center px-6 py-16 bg-gradient-to-br from-[#f5e8d1] via-white to-[#e8d9bf]">
    <h1 class="text-3xl sm:text-4xl font-bold mb-8 text-gray-800">My Cart</h1>

    <?php if(count($cartItems) > 0): ?>
        <!-- Mobile Card View + Desktop Table View -->
        <div class="space-y-8 lg:space-y-0 w-full max-w-6xl">

            <!-- Desktop Table -->
            <div class="hidden lg:block bg-white shadow-xl rounded-2xl overflow-hidden">
                <table class="w-full table-auto text-lg">
                    <thead class="bg-gray-100">
                        <tr class="text-left text-gray-700 uppercase text-sm tracking-wider">
                            <th class="px-8 py-5">Product</th>
                            <th class="px-8 py-5">Price</th>
                            <th class="px-8 py-5">Quantity</th>
                            <th class="px-8 py-5">Subtotal</th>
                            <th class="px-8 py-5">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cartItems as $item): ?>
                            <tr class="border-b hover:bg-gray-50 transition">
                                <td class="px-8 py-5 flex items-center gap-6">
                                    <img src="Admin/uploads/<?= htmlspecialchars($item['image']) ?>"
                                         onerror="this.src='Admin/uploads/no-image.png'"
                                         class="h-20 w-20 object-cover rounded-lg"
                                         alt="<?= htmlspecialchars($item['product_name']) ?>">
                                    <span class="font-medium text-gray-800"><?= htmlspecialchars($item['product_name']) ?></span>
                                </td>
                                <td class="px-8 py-5">₹<?= number_format($item['price'],2) ?></td>
                                <td class="px-8 py-5">
                                    <form method="post" action="update_cart.php" class="flex items-center space-x-3">
                                        <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                        <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" class="w-24 border rounded px-3 py-2 text-base">
                                        <button type="submit" 
                                                class="bg-[#C7AA6A] text-white px-5 py-2 rounded-lg hover:bg-[#b3945a] transition text-sm font-medium">
                                            Update
                                        </button>
                                    </form>
                                </td>
                                <td class="px-8 py-5 font-semibold">₹<?= number_format($item['subtotal'],2) ?></td>
                                <td class="px-8 py-5">
                                    <a href="remove_cart.php?cart_id=<?= $item['cart_id'] ?>" class="text-red-500 hover:text-red-700 transition font-medium">Remove</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View -->
            <div class="lg:hidden space-y-8">
                <?php foreach ($cartItems as $item): ?>
                    <div class="bg-white rounded-2xl shadow-xl p-6">
                        <div class="flex gap-6 mb-6">
                            <img src="Admin/uploads/<?= htmlspecialchars($item['image']) ?>"
                                 onerror="this.src='Admin/uploads/no-image.png'"
                                 class="h-28 w-28 object-cover rounded-lg"
                                 alt="<?= htmlspecialchars($item['product_name']) ?>">
                            <div class="flex-1">
                                <h3 class="font-semibold text-gray-800 text-lg"><?= htmlspecialchars($item['product_name']) ?></h3>
                                <p class="text-amber-600 font-bold text-lg mt-2">₹<?= number_format($item['price'],2) ?></p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between mb-6">
                            <span class="text-gray-700 text-base">Quantity:</span>
                            <form method="post" action="update_cart.php" class="flex items-center space-x-3">
                                <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" class="w-24 border rounded px-3 py-2 text-base">
                                <button type="submit" class="bg-amber-500 text-white px-5 py-2 rounded-lg hover:bg-amber-600 transition text-sm font-medium">Update</button>
                            </form>
                        </div>

                        <div class="flex justify-between items-center text-lg">
                            <span class="font-semibold">Subtotal: ₹<?= number_format($item['subtotal'],2) ?></span>
                            <a href="remove_cart.php?cart_id=<?= $item['cart_id'] ?>" class="text-red-500 hover:text-red-700 transition font-medium">Remove</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div><br>

            <!-- Total & Checkout -->
            <div class="bg-white shadow-xl rounded-2xl p-8 mt-8 w-full">
                <div class="flex flex-col sm:flex-row justify-between items-center gap-6">
                    <span class="text-2xl sm:text-3xl font-bold text-gray-800">Total: ₹<?= number_format($total,2) ?></span>
                    <a href="place_order.php" 
                       class="w-full sm:w-auto text-center bg-[#C7AA6A] text-white px-10 py-4 rounded-xl hover:bg-[#b3945a] transition font-medium text-lg">
                        Proceed to Checkout
                    </a>
                </div>
            </div>

        </div>
    <?php else: ?>
        <p class="text-gray-700 text-lg text-center mt-12">Your cart is empty. <a href="index.php" class="text-amber-500 underline hover:text-amber-600">Shop now</a>.</p>
    <?php endif; ?>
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