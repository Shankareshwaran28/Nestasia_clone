<?php
session_start();
require_once "config.php";

// Fetch all customers (non-admin users)
$customers = [];

$query = "
    SELECT customer_id, username, email, password, created_at 
    FROM users 
    WHERE is_admin = 0
    ORDER BY id DESC
";

$result = mysqli_query($conn, $query);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $customers[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Customers – Admin Panel</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-gray-100 text-gray-800 flex">

<!-- ================= SIDEBAR ================= -->
<aside class="w-64 bg-gray-900 text-gray-100 flex flex-col fixed h-screen">
    <div class="px-6 py-5 text-2xl font-bold border-b border-gray-700 flex items-center gap-2">
        <i class="fas fa-chart-line text-blue-400"></i> Admin Panel
    </div>

    <nav class="flex-1 px-4 py-6 space-y-2 text-sm">
        <a href="dashboard.php" class="flex items-center gap-3 px-4 py-2 rounded hover:bg-gray-700">
            <i class="fas fa-chart-line"></i> Dashboard
        </a>
        <a href="categories.php" class="flex items-center gap-3 px-4 py-2 rounded hover:bg-gray-700">
            <i class="fas fa-layer-group"></i> Categories
        </a>
        <a href="subcategories.php" class="flex items-center gap-3 px-4 py-2 rounded hover:bg-gray-700">
            <i class="fas fa-list"></i> Subcategories
        </a>
        <a href="products.php" class="flex items-center gap-3 px-4 py-2 rounded hover:bg-gray-700">
            <i class="fas fa-box"></i> Products
        </a>
        <a href="orders.php" class="flex items-center gap-3 px-4 py-2 rounded hover:bg-gray-700">
            <i class="fas fa-shopping-cart"></i> Orders
        </a>
        <a href="customers.php" class="flex items-center gap-3 px-4 py-2 rounded bg-blue-600">
            <i class="fas fa-users"></i> Customers
        </a>
    </nav>

    <div class="px-6 py-4 border-t border-gray-700">
        <a href="logout.php" class="flex items-center justify-center gap-2 bg-red-600 py-2 rounded hover:bg-red-700">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</aside>

<!-- ================= MAIN CONTENT ================= -->
<main class="ml-64 p-8 w-full flex-1">

    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold flex items-center gap-2">
            <i class="fas fa-users text-blue-600"></i> Customers
        </h1>
    </div>

    <!-- FILTERS -->
    <div class="bg-white p-4 rounded-xl shadow mb-6 flex flex-wrap gap-4">
        <input type="text" placeholder="Search customer name or email" class="border px-4 py-2 rounded-lg flex-1" />
        <select class="border px-4 py-2 rounded-lg">
            <option>All Status</option>
            <option>Active</option>
            <option>Blocked</option>
        </select>
        <select class="border px-4 py-2 rounded-lg">
            <option>Sort By</option>
            <option>Latest</option>
            <option>Oldest</option>
            <option>Most Orders</option>
        </select>
    </div>

    <!-- CUSTOMERS TABLE -->
    <div class="overflow-x-auto">
        <div class="bg-white rounded-2xl shadow-xl p-6">
            <h3 class="text-2xl font-bold text-gray-800 mb-6">All Registered Customers</h3>

            <table class="w-full text-left border-collapse min-w-[800px]">
                <thead>
                    <tr class="border-b border-gray-300 bg-gray-50">
                        <th class="py-3 px-4 text-gray-700 font-semibold">#</th>
                        <th class="py-3 px-4 text-gray-700 font-semibold">Customer ID</th>
                        <th class="py-3 px-4 text-gray-700 font-semibold">Username</th>
                        <th class="py-3 px-4 text-gray-700 font-semibold">Password</th>
                        <th class="py-3 px-4 text-gray-700 font-semibold">Created At</th>
                        
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($customers) > 0): ?>
                        <?php foreach($customers as $cust): ?>
                            <tr class="hover:bg-gray-50 transition border-b">
                                <td class="py-3 px-4"><?= $cust['customer_id'] ?></td>
                                <td class="py-3 px-4"><?= htmlspecialchars($cust['username']) ?></td>
                                <td class="py-3 px-4"><?= htmlspecialchars($cust['email']) ?></td>
                                <td class="py-3 px-4 font-mono text-gray-500">********</td>
                                <td class="py-3 px-4"><?= $cust['created_at'] ?></td>
                               
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-gray-500">No customers found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

        </div>
    </div>

</main>
</body>
</html>
