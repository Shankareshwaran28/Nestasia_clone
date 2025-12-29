<?php
session_start();
include("Admin/config.php");

// CUSTOMER SESSION
$customer_id = $_SESSION['customer_id'] ?? "GUEST-" . rand(1000,9999);
$_SESSION['customer_id'] = $customer_id;

// Fetch categories & subcategories
$categories = [];
$catQuery = "SELECT * FROM categories ORDER BY id ASC";
$catResult = $conn->query($catQuery);

if($catResult && $catResult->num_rows > 0){
    while($cat = $catResult->fetch_assoc()){
        $catIdSafe = mysqli_real_escape_string($conn, $cat['category_id']);
        $subcategories = [];
        $subQuery = "SELECT * FROM subcategories WHERE category_id='$catIdSafe' ORDER BY id ASC";
        $subResult = $conn->query($subQuery);
        if($subResult && $subResult->num_rows > 0){
            while($sub = $subResult->fetch_assoc()){
                $subcategories[] = $sub;
            }
        }
        $categories[] = [
            'category_id' => $cat['category_id'],
            'category_name' => $cat['category_name'],
            'subcategories' => $subcategories
        ];
    }
}

// Fetch latest 8 products
$prodResult = $conn->query("SELECT * FROM products ORDER BY id DESC LIMIT 8");

// Fetch wishlist count
$wishlist_count = 0;
if ($customer_id && strpos($customer_id, 'GUEST-') !== 0) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM wishlist WHERE customer_id=?");
    $stmt->bind_param("s", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $wishlist_count = (int)($result['total'] ?? 0);
}

// Fetch cart count
$cart_count = 0;
if ($customer_id && strpos($customer_id, 'GUEST-') !== 0) {
    $stmt = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE customer_id=?");
    $stmt->bind_param("s", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $cart_count = (int)($result['total'] ?? 0);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>nestasia</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
  <!-- <style>
    .font-playfair { font-family: 'Playfair Display', serif; }
    .font-inter { font-family: 'Inter', sans-serif; }
  </style> -->
 <style>
    .bg-gold { background-color: #C7AA6A; }
    .hover\:bg-gold-dark:hover { background-color: #b3945a; } /* Slightly darker for hover */
    .text-gold { color: #C7AA6A; }
    .hover\:text-gold-dark:hover { color: #b3945a; }
    .border-gold { border-color: #C7AA6A; }
</style>
</head>
<body class="bg-white">



<!-- HEADER -->




<div class="bg-[#b79c61] text-white text-center py-2 text-sm font-medium relative">
    B.O.T.M. SALE IS LIVE | CODE: NESTBOTM10
    <a href="#" class="absolute right-4 top-1/2 -translate-y-1/2 text-white hover:underline flex items-center transition">
        <svg class="w-5 h-5 mr-1" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
        </svg>
        OUR STORES
    </a>
</div>

    <!-- Navbar -->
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



<!-- DROPDOWN SCRIPT -->
<script>
    function toggleDropdown(id) {
        document.querySelectorAll('[id^="cat"], #profileMenu').forEach(el => {
            if (el.id !== id) el.classList.add('hidden');
        });

        document.getElementById(id).classList.toggle('hidden');
    }
</script>


<section class="max-w-[1500px] mx-auto mt-10">
  <div class="rounded-3xl overflow-hidden relative">

    <!-- FULL WIDTH IMAGE -->
    <img
      src="HP_Banner_Desktop_-_3.webp"
      class="w-full h-[400px] sm:h-[500px] md:h-[600px] object-cover rounded-3xl"
      alt="Banner Image"
    />

  </div>
</section><br><br>









    <div class="max-w-7xl mx-auto px-4">
        <!-- Single row grid with 8 columns -->
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-6 lg:gap-8">
            
            <!-- PLATTER -->
            <a href="#" class="flex flex-col items-center text-center group">
                <img src="Sale.svg" 
                     alt="Platter" 
                     class="w-20 h-20 sm:w-24 sm:h-24 lg:w-28 lg:h-28 object-contain transition-transform group-hover:scale-110">
                <span class="mt-4 text-xs sm:text-sm uppercase tracking-wider text-gray-600">Sale</span>
            </a>

            <!-- DECOR -->
            <a href="#" class="flex flex-col items-center text-center group">
                <img src="New_in.svg" 
                     alt="Decor" 
                     class="w-20 h-20 sm:w-24 sm:h-24 lg:w-28 lg:h-28 object-contain transition-transform group-hover:scale-110">
                <span class="mt-4 text-xs sm:text-sm uppercase tracking-wider text-gray-600">New in</span>
            </a>

            <!-- DINNERSET -->
            <a href="#" class="flex flex-col items-center text-center group">
                <img src="Glassware_4884aa21-6043-48c8-849e-db8f2e36ea3c.svg" 
                     alt="Dinnerset" 
                     class="w-20 h-20 sm:w-24 sm:h-24 lg:w-28 lg:h-28 object-contain transition-transform group-hover:scale-110">
                <span class="mt-4 text-xs sm:text-sm uppercase tracking-wider text-gray-600">Glassware</span>
            </a>

            <!-- DRINKWARE -->
            <a href="#" class="flex flex-col items-center text-center group">
                <img src="Drinkware_87ad774d-efe6-4414-81c8-b33a2fff9b4d.svg" 
                     alt="Drinkware" 
                     class="w-20 h-20 sm:w-24 sm:h-24 lg:w-28 lg:h-28 object-contain transition-transform group-hover:scale-110">
                <span class="mt-4 text-xs sm:text-sm uppercase tracking-wider text-gray-600">Bowl</span>
            </a>

            <!-- SUSTAINABLE -->
            <a href="#" class="flex flex-col items-center text-center group">
                <img src="Sustainable.svg" 
                     alt="Sustainable" 
                     class="w-20 h-20 sm:w-24 sm:h-24 lg:w-28 lg:h-28 object-contain transition-transform group-hover:scale-110">
                <span class="mt-4 text-xs sm:text-sm uppercase tracking-wider text-gray-600">Platter</span>
            </a>

            <!-- BATH -->
            <a href="#" class="flex flex-col items-center text-center group">
                <img src="Bath_d32fafc0-4eec-4828-a701-20c6276ba9b9.svg" 
                     alt="Bath" 
                     class="w-20 h-20 sm:w-24 sm:h-24 lg:w-28 lg:h-28 object-contain transition-transform group-hover:scale-110">
                <span class="mt-4 text-xs sm:text-sm uppercase tracking-wider text-gray-600">Decor</span>
            </a>

            <!-- FURNISHINGS -->
            <a href="#" class="flex flex-col items-center text-center group">
                <img src="Dinner_Set_d7092709-be20-4a75-83eb-904272fdbf74.svg" 
                     alt="Furnishings" 
                     class="w-20 h-20 sm:w-24 sm:h-24 lg:w-28 lg:h-28 object-contain transition-transform group-hover:scale-110">
                <span class="mt-4 text-xs sm:text-sm uppercase tracking-wider text-gray-600">DinnerSet</span>
            </a>

            <!-- SHOP ALL -->
            <a href="#" class="flex flex-col items-center text-center group">
                <img src="Drinkware_87ad774d-efe6-4414-81c8-b33a2fff9b4d.svg" 
                     alt="Shop All" 
                     class="w-20 h-20 sm:w-24 sm:h-24 lg:w-28 lg:h-28 object-contain transition-transform group-hover:scale-110">
                <span class="mt-4 text-xs sm:text-sm uppercase tracking-wider text-gray-600">DrinkWare</span>
            </a>
        </div>
    </div><br> <br>
   

    <div class="max-w-7xl mx-auto px-4">
        <!-- Section Title -->
        <h2 class="text-3xl md:text-4xl font-bold text-center mb-10 text-[#C7AA6A]">
    Top Deals
</h2>

        <!-- 4 Card Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            
            <!-- Deal 1: Everything Under 799 -->
            <a href="#" class="group relative overflow-hidden rounded-lg shadow-lg hover:shadow-2xl transition-shadow">
                <img src="14_580x.webp" alt="Festive Christmas Background" class="w-full h-96 object-cover">
              
            </a>

            <!-- Deal 2: Best Sellers on Discount -->
            <a href="#" class="group relative overflow-hidden rounded-lg shadow-lg hover:shadow-2xl transition-shadow">
                <img src="11_6485efaf-8804-4ef1-bd41-2273a3477075_580x.webp" alt="Frosty Christmas Pine Branches" class="w-full h-96 object-cover">
              
            </a>

            <!-- Deal 3: Everything Under 999 -->
            <a href="#" class="group relative overflow-hidden rounded-lg shadow-lg hover:shadow-2xl transition-shadow">
                <img src="13_580x.webp" alt="Festive Pine Branches Border" class="w-full h-96 object-cover">
               
            </a>

            <!-- Deal 4: First Time on Discount -->
            <a href="#" class="group relative overflow-hidden rounded-lg shadow-lg hover:shadow-2xl transition-shadow">
                <img src="10_7b41cd2c-dc5d-4d07-8266-202383e149cf_580x.webp" alt="Christmas Pine Branches Background" class="w-full h-96 object-cover">
               
            </a>
        </div>
    </div><br>


    <!-- Single section with 1 row and 4 images -->
 <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mt-10 px-6 lg:px-16">
  <!-- Storage Boxes -->
  <div class="relative group overflow-hidden shadow-lg hover:shadow-xl transition-shadow">
    <img src="Decor_60ca74c5-b0c2-4def-b75f-0a0597a7ead3_580x.webp" alt="Storage Boxes" class="w-full h-96 object-cover">
    <div class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
      <h2 class="text-2xl font-semibold text-white text-center">Storage Boxes</h2>
    </div>
  </div>

  <!-- Table Linen -->
  <div class="relative group overflow-hidden shadow-lg hover:shadow-xl transition-shadow">
    <img src="Decor_2_d55340dd-774c-40f2-951f-ac7aa01ece0d_580x.webp" alt="Table Linen" class="w-full h-96 object-cover">
    <div class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
      <h2 class="text-2xl font-semibold text-white text-center">Table Linen</h2>
    </div>
  </div>

  <!-- Cookware -->
  <div class="relative group overflow-hidden shadow-lg hover:shadow-xl transition-shadow">
    <img src="Decor_5_2cbdf8b4-3be3-4fd7-9de9-3ad8c32baf3b_580x.webp" alt="Cookware" class="w-full h-96 object-cover">
    <div class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
      <h2 class="text-2xl font-semibold text-white text-center">Cookware</h2>
    </div>
  </div>

  <!-- Jars & Containers -->
  <div class="relative group overflow-hidden shadow-lg hover:shadow-xl transition-shadow">
    <img src="Decor_4_424deaef-7b1a-461c-8698-7853b020e539_580x.webp" alt="Jars & Containers" class="w-full h-96 object-cover">
    <div class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
      <h2 class="text-2xl font-semibold text-white text-center">Jars &amp; Containers</h2>
    </div>
  </div>
</section><br>

<section class="max-w-[1400px] mx-auto mt-10">
  <div class="overflow-hidden">
    <img
      src="Flash_sale_christmas.webp"
      class="w-full h-[300px] sm:h-[500px] md:h-[600px] object-cover"
      alt="Deal Image"
    />
  </div>
</section><br>


 <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mt-10 px-6 lg:px-16">
  <!-- Storage Boxes -->
  <div class="relative group overflow-hidden shadow-lg hover:shadow-xl transition-shadow">
    <img src="Decor_49b84686-8490-4eb3-91a6-5d249cb0aff0_580x.webp" alt="Storage Boxes" class="w-full h-96 object-cover">
    <div class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
      <h2 class="text-2xl font-semibold text-white text-center">Coastal</h2>
    </div>
  </div>

  <!-- Table Linen -->
  <div class="relative group overflow-hidden shadow-lg hover:shadow-xl transition-shadow">
    <img src="Decor_2_dec0a5ca-8487-494a-a9c0-3b87410835b2_580x.webp" alt="Table Linen" class="w-full h-96 object-cover">
    <div class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
      <h2 class="text-2xl font-semibold text-white text-center">Celeste</h2>
    </div>
  </div>

  <!-- Cookware -->
  <div class="relative group overflow-hidden shadow-lg hover:shadow-xl transition-shadow">
    <img src="Decor_3_a72c626b-79e7-4dc7-819b-e05de9829b00_580x.webp" alt="Cookware" class="w-full h-96 object-cover">
    <div class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
      <h2 class="text-2xl font-semibold text-white text-center">Butterflies </h2>
    </div>
  </div>

  <!-- Jars & Containers -->
  <div class="relative group overflow-hidden shadow-lg hover:shadow-xl transition-shadow">
    <img src="Decor_4_98e18d33-6947-499d-8d05-a3a2d3692b3b_580x.webp" alt="Jars & Containers" class="w-full h-96 object-cover">
    <div class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
      <h2 class="text-2xl font-semibold text-white text-center">Bloom </h2>
    </div>
  </div>
</section>
  </div><br><br>
  <section class="py-12 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-3xl md:text-4xl font-bold text-center text-[#C7AA6A] mb-10">
    Shop By Video
</h2>

        <!-- Horizontal Scrollable Carousel -->
        <div class="relative">
            <div class="flex overflow-x-auto snap-x snap-mandatory scrollbar-hide gap-6 pb-6">
                <!-- Video Card 1 -->
                 <div class="snap-center flex-shrink-0 w-72 md:w-80 rounded-2xl overflow-hidden shadow-lg relative group">
                    <video class="w-full h-96 md:h-[32rem] object-cover" autoplay loop muted playsinline>
                        <source src="quinn_e02cq60xqj2cxf115a5kadpm.mp4" type="video/mp4">
                    </video>
                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                    <div class="absolute bottom-6 left-6 right-6 text-white opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                        <p class="text-lg font-semibold text-left">meal planning.</p>
                    </div>
                    <a href="#" class="absolute inset-0 z-10"></a>
                </div>
                <!-- Video Card 2 -->
                <div class="snap-center flex-shrink-0 w-72 md:w-80 rounded-2xl overflow-hidden shadow-lg relative group">
                    <video class="w-full h-96 md:h-[32rem] object-cover" autoplay loop muted playsinline>
                        <source src="quinn_zvj4jtdejhfxspn9hk1o8gpl.mp4" type="video/mp4">
                    </video>
                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                    <a href="#" class="absolute inset-0 z-10"></a>
                </div>

                <!-- Video Card 3 -->
                <div class="snap-center flex-shrink-0 w-72 md:w-80 rounded-2xl overflow-hidden shadow-lg relative group">
                    <video class="w-full h-96 md:h-[32rem] object-cover" autoplay loop muted playsinline>
                        <source src="quinn_zvku49lv4g0con1eg3cxfejb.mp4" type="video/mp4">
                    </video>
                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                    <a href="#" class="absolute inset-0 z-10"></a>
                </div>

                <!-- Video Card 4 -->
                <div class="snap-center flex-shrink-0 w-72 md:w-80 rounded-2xl overflow-hidden shadow-lg relative group">
                    <video class="w-full h-96 md:h-[32rem] object-cover" autoplay loop muted playsinline>
                        <source src="quinn_m3s2ggc2yfx6v7j46ywp4xh3.mp4" type="video/mp4">
                    </video>
                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                    <a href="#" class="absolute inset-0 z-10"></a>
                </div>

                <!-- Video Card 5 -->
                <div class="snap-center flex-shrink-0 w-72 md:w-80 rounded-2xl overflow-hidden shadow-lg relative group">
                    <video class="w-full h-96 md:h-[32rem] object-cover" autoplay loop muted playsinline>
                        <source src="quinn_e02cq60xqj2cxf115a5kadpm.mp4" type="video/mp4">
                    </video>
                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                    <div class="absolute bottom-6 left-6 right-6 text-white opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                        <p class="text-lg font-semibold text-left">meal planning.</p>
                    </div>
                    <a href="#" class="absolute inset-0 z-10"></a>
                </div>

                <!-- Video Card 6 -->
                

                <!-- Add more cards as needed -->
            </div>

            <!-- Navigation Arrows -->
            <!-- <button class="absolute left-4 top-1/2 -translate-y-1/2 bg-white/90 rounded-full p-4 shadow-xl hover:bg-white hover:scale-110 transition-all z-20 hidden md:flex items-center justify-center">
                <svg class="w-7 h-7 text-[#C7AA6A]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </button>
            <button class="absolute right-4 top-1/2 -translate-y-1/2 bg-white/90 rounded-full p-4 shadow-xl hover:bg-white hover:scale-110 transition-all z-20 hidden md:flex items-center justify-center">
                <svg class="w-7 h-7 text-[#C7AA6A]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button> -->
        </div>
    </div>
</section>

<!-- Hide scrollbar -->
<style>
    .scrollbar-hide {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }
    .scrollbar-hide::-webkit-scrollbar {
        display: none;
    }
</style>

<section class="max-w-[1400px] mx-auto mt-10">
  <div class="overflow-hidden">
    <img
      src="BFS_Dealpage_Mobile_copy.webp"
      class="w-full h-auto"
      alt="Deal Image"
    />
  </div>
</section>





<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4">

        <!-- SECTION TITLE -->
        <h2 class="text-3xl font-serif text-center mb-12">
            Blog
        </h2>

        <!-- BLOG GRID -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">

            <!-- BLOG CARD 1 -->
            <div class="group">
                <div class="overflow-hidden rounded-lg">
                    <img src="Blog_Banners_1080x1080_-_1_8.webp"
                         alt="Wedding Gifts"
                         class="w-full h-[420px] object-cover
                                group-hover:scale-105 transition duration-500">
                </div>

                <p class="text-center text-sm text-gray-500 mt-4 tracking-wide">
                    DECEMBER 11, 2025
                </p>

                <h3 class="text-center text-lg mt-2 font-medium">
                    Unique Wedding Gift Ideas For Every Budget
                </h3>
            </div>

            <!-- BLOG CARD 2 -->
            <div class="group">
                <div class="overflow-hidden rounded-lg">
                    <img src="Blog_Banners_1080x1080_-_1_2_1_f23e3f96-dd7b-4fb8-8b61-bcb7444d8fe7.webp"
                         alt="Engagement Lunch"
                         class="w-full h-[420px] object-cover
                                group-hover:scale-105 transition duration-500">
                </div>

                <p class="text-center text-sm text-gray-500 mt-4 tracking-wide">
                    DECEMBER 11, 2025
                </p>

                <h3 class="text-center text-lg mt-2 font-medium">
                    How To Host An Intimate Engagement Lunch At Home
                </h3>
            </div>

            <!-- BLOG CARD 3 -->
            <div class="group">
                <div class="overflow-hidden rounded-lg">
                    <img src="Blog_Banners_1080x1080_-_1_11.webp"
                         alt="Brass Cookware"
                         class="w-full h-[420px] object-cover
                                group-hover:scale-105 transition duration-500">
                </div>

                <p class="text-center text-sm text-gray-500 mt-4 tracking-wide">
                    DECEMBER 11, 2025
                </p>

                <h3 class="text-center text-lg mt-2 font-medium">
                    Common Mistakes To Avoid With Brass Cookware
                </h3>
            </div>

        </div>
    </div>
</section>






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
