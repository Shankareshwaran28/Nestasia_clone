<?php
include("config.php");

// ===== SAFE COUNTER FUNCTION =====
function getCount($conn, $tableName) {
    $check = mysqli_query($conn, "SHOW TABLES LIKE '$tableName'");
    if (mysqli_num_rows($check) == 0) return 0;
    $result = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM $tableName"));
    return $result['total'];
}

$category_count     = getCount($conn, "categories");
$subcategory_count  = getCount($conn, "subcategories");
$product_count      = getCount($conn, "products");
$order_count        = getCount($conn, "orders");
$customer_count     = getCount($conn, "users");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>

<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com"></script>

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-gray-100 text-gray-800">

<div class="flex min-h-screen">

  <!-- SIDEBAR -->
  <aside class="w-64 bg-gray-900 text-gray-100 fixed h-screen flex flex-col">
    <div class="px-6 py-5 text-xl font-bold border-b border-gray-700 flex items-center gap-3">
      <i class="fas fa-chart-line text-blue-400"></i>
      Admin Panel
    </div>

    <nav class="flex-1 px-4 py-6 space-y-2 text-sm">
      <a href="index.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-blue-600 transition">
        <i class="fas fa-chart-line"></i> Dashboard
      </a>

      <a href="categories.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-700 transition">
        <i class="fas fa-layer-group"></i> Categories
      </a>

      <a href="subcategories.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-700 transition">
        <i class="fas fa-list"></i> Subcategories
      </a>

      <a href="products.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-700 transition">
        <i class="fas fa-box"></i> Products
      </a>

      <a href="orders.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-700 transition">
        <i class="fas fa-shopping-cart"></i> Orders
      </a>

      <a href="customers.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-700 transition">
        <i class="fas fa-users"></i> Customers
      </a>
    </nav>

    <div class="px-6 py-4 border-t border-gray-700">
      <a href="logout.php" class="flex items-center justify-center gap-2 bg-red-600 py-2 rounded-lg hover:bg-red-700 transition">
        <i class="fas fa-sign-out-alt"></i> Logout
      </a>
    </div>
  </aside>

  <!-- MAIN CONTENT -->
  <main class="flex-1 ml-64 p-8">

    <!-- TOP BAR -->
    <header class="bg-white shadow border-b mb-8 rounded-2xl">
      <div class="px-6 py-4 flex justify-between items-center">
        <h1 class="text-2xl font-bold">Dashboard</h1>
        <div class="flex items-center gap-4">
          <div class="text-right">
            <p class="text-sm text-gray-500">Welcome back</p>
            <p class="font-semibold">Admin</p>
          </div>
          <div class="w-11 h-11 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold">
            A
          </div>
        </div>
      </div>
    </header>

    <!-- STATS CARDS -->
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6 mb-10">
      <div class="bg-white rounded-2xl shadow p-6 flex flex-col items-center hover:scale-105 transition">
        <div class="w-14 h-14 rounded-full bg-yellow-100 text-yellow-600 flex items-center justify-center">
          <i class="fas fa-layer-group text-2xl"></i>
        </div>
        <h2 class="text-3xl font-bold mt-3"><?= $category_count ?></h2>
        <p class="text-gray-500 text-sm">Categories</p>
      </div>

      <div class="bg-white rounded-2xl shadow p-6 flex flex-col items-center hover:scale-105 transition">
        <div class="w-14 h-14 rounded-full bg-green-100 text-green-600 flex items-center justify-center">
          <i class="fas fa-list text-2xl"></i>
        </div>
        <h2 class="text-3xl font-bold mt-3"><?= $subcategory_count ?></h2>
        <p class="text-gray-500 text-sm">Subcategories</p>
      </div>

      <div class="bg-white rounded-2xl shadow p-6 flex flex-col items-center hover:scale-105 transition">
        <div class="w-14 h-14 rounded-full bg-purple-100 text-purple-600 flex items-center justify-center">
          <i class="fas fa-box text-2xl"></i>
        </div>
        <h2 class="text-3xl font-bold mt-3"><?= $product_count ?></h2>
        <p class="text-gray-500 text-sm">Products</p>
      </div>

      <div class="bg-white rounded-2xl shadow p-6 flex flex-col items-center hover:scale-105 transition">
        <div class="w-14 h-14 rounded-full bg-pink-100 text-pink-600 flex items-center justify-center">
          <i class="fas fa-shopping-cart text-2xl"></i>
        </div>
        <h2 class="text-3xl font-bold mt-3"><?= $order_count ?></h2>
        <p class="text-gray-500 text-sm">Orders</p>
      </div>

      <div class="bg-white rounded-2xl shadow p-6 flex flex-col items-center hover:scale-105 transition">
        <div class="w-14 h-14 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center">
          <i class="fas fa-users text-2xl"></i>
        </div>
        <h2 class="text-3xl font-bold mt-3"><?= $customer_count ?></h2>
        <p class="text-gray-500 text-sm">Customers</p>
      </div>
    </section>

    <!-- RECENT ORDERS TABLE -->
    <div class="bg-white rounded-2xl shadow overflow-x-auto">
      <div class="p-6 border-b">
        <h2 class="text-xl font-semibold">Recent Orders</h2>
      </div>
      <table class="w-full min-w-[600px]">
        <thead class="bg-gray-50">
          <tr class="text-left text-sm text-gray-500">
            <th class="px-6 py-3">Order ID</th>
            <th class="px-6 py-3">Customer</th>
            <th class="px-6 py-3">Amount</th>
            <th class="px-6 py-3">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr class="border-t">

          </tr>
          <tr class="border-t">
      
          </tr>
        </tbody>
      </table>
    </div>

  </main>
</div>

</body>
</html>
