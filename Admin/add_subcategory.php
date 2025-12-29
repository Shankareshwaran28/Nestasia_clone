<?php
// ---------- SAFE CONFIG LOADING ----------
$configPaths = ["config.php", "../config.php", "../../config.php"];
foreach ($configPaths as $path) {
    if (file_exists($path)) {
        include $path;
        break;
    }
}

if (!isset($conn)) {
    die("<h2 style='color:red'>Database connection failed</h2>");
}

// Fetch categories
$cat_result = $conn->query("SELECT category_id, category_name FROM categories ORDER BY category_name ASC");

// Generate next Subcategory ID
$getID = $conn->query("SELECT MAX(id) AS max_id FROM subcategories");
$row = $getID->fetch_assoc();
$nextID = "SCAT" . str_pad(($row['max_id'] ?? 0) + 1, 3, "0", STR_PAD_LEFT);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Subcategory – Admin Panel</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<!-- Tailwind -->
<script src="https://cdn.tailwindcss.com"></script>

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>

<body class="bg-gray-100 text-gray-800">

<div class="flex min-h-screen">

<!-- SIDEBAR -->
<aside class="w-64 bg-gray-900 text-gray-100 fixed h-screen flex flex-col">
    
    <div class="px-6 py-5 text-2xl font-bold border-b border-gray-700 flex items-center gap-3">
        <i class="fas fa-chart-line text-blue-400"></i> Admin Panel
    </div>

    <nav class="flex-1 px-4 py-6 space-y-1">

        <a href="dashboard.php" class="flex items-center gap-3 px-4 py-2 rounded-lg hover:bg-gray-700">
            <i class="fas fa-chart-line w-5"></i> Dashboard
        </a>

        <a href="categories.php" class="flex items-center gap-3 px-4 py-2 rounded-lg hover:bg-gray-700">
            <i class="fas fa-layer-group w-5"></i> Categories
        </a>

        <a href="subcategories.php" class="flex items-center gap-3 px-4 py-2 rounded-lg bg-blue-600 font-medium">
            <i class="fas fa-list w-5"></i> Subcategories
        </a>

        <a href="products.php" class="flex items-center gap-3 px-4 py-2 rounded-lg hover:bg-gray-700">
            <i class="fas fa-box w-5"></i> Products
        </a>

        <a href="orders.php" class="flex items-center gap-3 px-4 py-2 rounded-lg hover:bg-gray-700">
            <i class="fas fa-shopping-cart w-5"></i> Orders
        </a>

        <a href="customers.php" class="flex items-center gap-3 px-4 py-2 rounded-lg hover:bg-gray-700">
            <i class="fas fa-users w-5"></i> Customers
        </a>
    </nav>

    <div class="px-6 py-4 border-t border-gray-700">
        <a href="logout.php"
           class="flex items-center justify-center gap-2 bg-red-600 py-2 rounded-lg hover:bg-red-700 font-medium">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</aside>

<!-- MAIN CONTENT -->
<main class="ml-64 p-10 w-full">

    <!-- HEADER -->
    <div class="flex justify-between items-center mb-8">
        <h1 class="text-3xl font-bold flex items-center gap-3">
            <i class="fas fa-plus-circle text-blue-600"></i> Add New Subcategory
        </h1>
        <a href="subcategories.php"
           class="bg-gray-600 text-white px-5 py-2 rounded-lg hover:bg-gray-700 transition">
            ← Back
        </a>
    </div>

    <!-- FORM CARD -->
    <div class="bg-white p-8 rounded-2xl shadow-lg max-w-2xl">

        <form action="insert_subcategory.php" method="POST" enctype="multipart/form-data" class="space-y-6">

            <!-- SUBCATEGORY ID -->
            <input type="hidden" name="subcategory_id" value="<?= htmlspecialchars($nextID) ?>">

            <div>
                <label class="block font-semibold mb-2">Subcategory ID</label>
                <input type="text" value="<?= htmlspecialchars($nextID) ?>" readonly
                       class="w-full px-4 py-3 bg-gray-100 border rounded-lg">
            </div>

            <!-- CATEGORY -->
            <div>
                <label class="block font-semibold mb-2">
                    Parent Category <span class="text-red-500">*</span>
                </label>
                <select name="category_id" required
                        class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Select Category --</option>
                    <?php while ($c = $cat_result->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($c['category_id']) ?>">
                            <?= htmlspecialchars($c['category_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <!-- SUBCATEGORY NAME -->
            <div>
                <label class="block font-semibold mb-2">
                    Subcategory Name <span class="text-red-500">*</span>
                </label>
                <input type="text" name="subcategory_name" required
                       placeholder="e.g. Mobile Accessories"
                       class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>

            <!-- IMAGE -->
            <div>
                <label class="block font-semibold mb-2">Subcategory Image</label>
                <input type="file" name="image" accept="image/*"
                       class="w-full border p-3 rounded-lg">
            </div>

            <!-- ACTION BUTTONS -->
            <div class="flex gap-4 pt-4">
                <button type="submit"
                        class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition font-medium">
                    <i class="fas fa-save mr-2"></i> Save Subcategory
                </button>
                <a href="subcategories.php"
                   class="bg-gray-500 text-white px-6 py-3 rounded-lg hover:bg-gray-600 transition">
                    Cancel
                </a>
            </div>

        </form>

    </div>
</main>

</div>

</body>
</html>
