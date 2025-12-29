<?php
session_start();
require_once "Admin/config.php";

$errors = [];
$success = "";

// ======================================================
// FUNCTION: AUTO GENERATE CUSTOMER ID (CUS001, CUS002...)
// ======================================================
function generateCustomerID($conn)
{
    $sql = "SELECT customer_id FROM users ORDER BY id DESC LIMIT 1";
    $result = mysqli_query($conn, $sql);

    if ($row = mysqli_fetch_assoc($result)) {
        $lastNumber = intval(substr($row['customer_id'], 3));
        $newNumber = $lastNumber + 1;
        return "CUS" . str_pad($newNumber, 3, "0", STR_PAD_LEFT);
    }
    return "CUS001";
}

// ======================================================
// HANDLE FORM SUBMISSION
// ======================================================
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    // VALIDATION
    if ($username === '' || $email === '' || $password === '' || $confirm === '') {
        $errors[] = "All fields are required.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
    }

    if ($password !== $confirm) {
        $errors[] = "Passwords do not match.";
    }

    // CHECK EMAIL ALREADY EXISTS
    if (empty($errors)) {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $errors[] = "Email already registered.";
        }
        $check->close();
    }

    // REGISTER NEW CUSTOMER
    if (empty($errors)) {
        $customer_id = generateCustomerID($conn);
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("
            INSERT INTO users (customer_id, username, email, password, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");

        $stmt->bind_param("ssss", $customer_id, $username, $email, $hashedPassword);

        if ($stmt->execute()) {
            $success = "🎉 Registration successful! Your Customer ID is <b>$customer_id</b>. You may now login.";
        } else {
            $errors[] = "Registration failed. Please try again later.";
        }

        $stmt->close();
    }
}

// Fetch categories + subcategories
$categories = [];
$catResult = $conn->query("SELECT * FROM categories ORDER BY id ASC");

if ($catResult && $catResult->num_rows > 0) {
    while ($cat = $catResult->fetch_assoc()) {
        $catIdSafe = mysqli_real_escape_string($conn, $cat['category_id']);
        $subResult = $conn->query("SELECT * FROM subcategories WHERE category_id='$catIdSafe' ORDER BY id ASC");
        $subcategories = ($subResult && $subResult->num_rows > 0)
            ? $subResult->fetch_all(MYSQLI_ASSOC)
            : [];

        $categories[] = [
            'category_id' => $cat['category_id'],
            'category_name' => $cat['category_name'],
            'subcategories' => $subcategories
        ];
    }
}

// Fetch wishlist + cart counts
$customer_id = $_SESSION['customer_id'] ?? null;
$wishlist_count = 0;
$cart_count = 0;

if ($customer_id && strpos($customer_id, 'GUEST-') !== 0) {
    $wishlist_count = $conn->query("SELECT COUNT(*) AS t FROM wishlist WHERE customer_id='$customer_id'")->fetch_assoc()['t'] ?? 0;
    $cart_count = $conn->query("SELECT SUM(quantity) AS t FROM cart WHERE customer_id='$customer_id'")->fetch_assoc()['t'] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Account</title>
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
<body class="bg-gray-100 min-h-screen flex flex-col">

<!-- HEADER -->
<div class="bg-[#b79c61] text-white text-center py-2 text-sm font-medium relative">
    B.O.T.M. SALE IS LIVE | CODE: NESTBOTM10
    <a href="#" class="absolute right-4 top-1/2 -translate-y-1/2 text-white hover:underline flex items-center transition">
        <i class="fas fa-map-marker-alt mr-1"></i> OUR STORES
    </a>
</div>

<!-- HEADER -->
<header class="bg-white shadow-md sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex items-center justify-between h-20">

            <!-- LOGO -->
            <a href="index.php" class="flex items-center">
                <img src="https://nestasia.in/cdn/shop/files/Nestasia_website_top_logo_x200.svg" 
                     alt="Nestasia Logo" 
                     class="h-14 w-auto object-contain">
            </a>

            <!-- DESKTOP MENU -->
            <nav class="hidden lg:flex items-center justify-center flex-1 space-x-8 text-amber-900 font-medium text-xs uppercase tracking-wider">
                <a href="newin.php" class="hover:text-amber-600 transition">New In</a>
                
                <a href="xmas.php" class="hover:text-amber-600 transition flex items-center">
                    Xmas <span class="ml-1 text-green-600">🎄</span>
                </a>

                <!-- DYNAMIC CATEGORIES WITH DROPDOWNS -->
                <?php if (!empty($categories)): ?>
                    <?php foreach ($categories as $category): ?>
                        <div class="relative group">
                            <button class="flex items-center hover:text-amber-600 transition focus:outline-none">
                                <?= htmlspecialchars($category['category_name']) ?>
                                <i class="fas fa-chevron-down ml-1 text-xs transition-transform group-hover:rotate-180"></i>
                            </button>

                            <div class="absolute left-1/2 -translate-x-1/2 top-full mt-2 w-56 bg-white shadow-lg border-t-4 border-amber-600 py-4 px-6 text-sm rounded-b-md opacity-0 scale-95 pointer-events-none group-hover:opacity-100 group-hover:scale-100 group-hover:pointer-events-auto transition-all duration-300 z-50">
                                <?php if (!empty($category['subcategories'])): ?>
                                    <?php foreach ($category['subcategories'] as $sub): ?>
                                        <a href="view_product.php?subcategory_id=<?= urlencode($sub['subcategory_id']) ?>"
                                           class="block py-2 hover:text-amber-600 transition">
                                            <?= htmlspecialchars($sub['subcategory_name']) ?>
                                        </a>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <a href="view_category.php?category_id=<?= urlencode($category['category_id']) ?>"
                                       class="block py-2 hover:text-amber-600 transition">
                                        View All <?= htmlspecialchars($category['category_name']) ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <!-- STATIC LINKS -->
                <a href="sale.php" class="text-red-600 hover:text-red-800 transition font-semibold">Sale</a>
                <a href="gifts.php" class="hover:text-amber-600 transition flex items-center">
                    Gifts <span class="ml-1">🎁</span>
                </a>
                <a href="kids.php" class="hover:text-amber-600 transition flex items-center">
                    Kids <span class="ml-1">🎈</span>
                </a>
            </nav>

            <!-- RIGHT ICONS (SEARCH, WISHLIST, ACCOUNT, CART) -->
            <div class="flex items-center space-x-6">
                <!-- Search Icon -->
                <button type="button" class="text-gray-600 hover:text-amber-900 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                </button>

                <!-- Wishlist Icon -->
                <a href="wishlist.php" class="text-gray-600 hover:text-amber-900 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                    </svg>
                </a>

                <!-- User/Account Icon -->
                <a href="login.php" class="text-gray-600 hover:text-amber-900 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Z" />
                    </svg>
                </a>

                <!-- Cart Icon -->
                <a href="cart.php" class="text-gray-600 hover:text-amber-900 transition relative">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.3 1.365m0 0-.613 2.795a5.25 5.25 0 0 0 4.904 6.004h9.15c2.768 0 5.006-2.24 5.006-5.006 0-2.766-2.238-5-5-5h-9.15M5.73 5.73l.613-2.795m0 0L4.5 1.5m.613 2.795L18.75 12m-13.02 0a5.25 5.25 0 0 0 5.006 5.006h9.15m-9.15 0a5.25 5.25 0 0 1-5.006-5.006m9.15 0v4.5m0-4.5v-4.5m0 9v-4.5" />
                    </svg>
                    <!-- Optional: Add cart item count badge here if needed -->
                </a>
            </div>
        </div>
    </div>
</header>

<!-- MAIN FORM AREA -->
<div class="min-h-screen flex items-center justify-center px-6 bg-gradient-to-br from-[#f5e8d1] via-white to-[#e8d9bf]">
    <div class="bg-white/95 backdrop-blur-lg w-full max-w-lg rounded-3xl shadow-2xl border border-gray-100 p-10">

        <h2 class="text-4xl font-extrabold text-center mb-2 text-gray-900">
            Create Account
        </h2>
        <p class="text-center text-gray-500 mb-10">
            Join us and start your journey ✨
        </p>

        <!-- SUCCESS MESSAGE -->
        <?php if ($success): ?>
            <div class="bg-green-50 border border-green-300 text-green-700 px-4 py-3 rounded-xl mb-6 text-center text-sm">
                <?= $success ?>
            </div>
        <?php endif; ?>

        <!-- ERROR MESSAGES -->
        <?php if (!empty($errors)): ?>
            <div class="bg-red-50 border border-red-300 text-red-700 px-4 py-3 rounded-xl mb-6 text-sm">
                <?php foreach ($errors as $e): ?>
                    <p><?= htmlspecialchars($e) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- FORM -->
        <form method="POST" class="space-y-7">

            <!-- Username -->
            <div class="relative">
                <input type="text" name="username" required
                       class="peer w-full border border-gray-300 rounded-xl px-4 pt-5 pb-3 focus:outline-none focus:ring-2 focus:ring-[#C7AA6A] text-gray-800"
                       placeholder=" " />
                <label class="absolute left-4 top-3 text-gray-500 text-sm transition-all
                              peer-placeholder-shown:top-4 peer-placeholder-shown:text-base
                              peer-placeholder-shown:text-gray-400
                              peer-focus:top-3 peer-focus:text-sm peer-focus:text-[#C7AA6A]">
                    Username
                </label>
            </div>

            <!-- Email -->
            <div class="relative">
                <input type="email" name="email" required
                       class="peer w-full border border-gray-300 rounded-xl px-4 pt-5 pb-3 focus:outline-none focus:ring-2 focus:ring-[#C7AA6A] text-gray-800"
                       placeholder=" " />
                <label class="absolute left-4 top-3 text-gray-500 text-sm transition-all
                              peer-placeholder-shown:top-4 peer-placeholder-shown:text-base
                              peer-placeholder-shown:text-gray-400
                              peer-focus:top-3 peer-focus:text-sm peer-focus:text-[#C7AA6A]">
                    Email Address
                </label>
            </div>

            <!-- Password -->
            <div class="relative">
                <input type="password" name="password" required
                       class="peer w-full border border-gray-300 rounded-xl px-4 pt-5 pb-3 focus:outline-none focus:ring-2 focus:ring-[#C7AA6A] text-gray-800"
                       placeholder=" " />
                <label class="absolute left-4 top-3 text-gray-500 text-sm transition-all
                              peer-placeholder-shown:top-4 peer-placeholder-shown:text-base
                              peer-placeholder-shown:text-gray-400
                              peer-focus:top-3 peer-focus:text-sm peer-focus:text-[#C7AA6A]">
                    Password
                </label>
            </div>

            <!-- Confirm Password -->
            <div class="relative">
                <input type="password" name="confirm" required
                       class="peer w-full border border-gray-300 rounded-xl px-4 pt-5 pb-3 focus:outline-none focus:ring-2 focus:ring-[#C7AA6A] text-gray-800"
                       placeholder=" " />
                <label class="absolute left-4 top-3 text-gray-500 text-sm transition-all
                              peer-placeholder-shown:top-4 peer-placeholder-shown:text-base
                              peer-placeholder-shown:text-gray-400
                              peer-focus:top-3 peer-focus:text-sm peer-focus:text-[#C7AA6A]">
                    Confirm Password
                </label>
            </div>

            <!-- Button -->
            <button type="submit"
                    class="w-full bg-gradient-to-r from-[#C7AA6A] to-[#b89a5b] text-white py-4 rounded-xl
                           hover:from-[#b89a5b] hover:to-[#a88545] transition-all duration-300
                           font-semibold text-lg shadow-lg">
                Create Account
            </button>

            <!-- Footer -->
            <p class="text-center text-sm text-gray-600 mt-8">
                Already have an account?
                <a href="login.php" class="text-[#C7AA6A] font-semibold hover:underline hover:text-[#b89a5b] transition-colors">
                    Login
                </a>
            </p>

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