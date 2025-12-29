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
    die("<h2 style='color:red; margin:20px;'>ERROR: DB Connection not created</h2>");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Manage Categories – Admin Panel</title>

<!-- Tailwind -->
<script src="https://cdn.tailwindcss.com"></script>

<!-- Font Awesome Icons -->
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
        <a href="categories.php" class="flex items-center gap-3 px-4 py-2 rounded bg-blue-600">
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
        <a href="customers.php" class="flex items-center gap-3 px-4 py-2 rounded hover:bg-gray-700">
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
<main class="ml-64 p-8 w-full">

    <!-- Header -->
    <div class="flex justify-between items-center mb-8">
        <h1 class="text-3xl font-bold flex items-center gap-2">
            <i class="fas fa-layer-group text-blue-600"></i> Manage Categories
        </h1>

        <a href="add_category.php"
           class="bg-blue-600 text-white px-5 py-3 rounded-lg hover:bg-blue-700 transition font-medium shadow flex items-center gap-2">
            <i class="fas fa-plus"></i> Add Category
        </a>
    </div>

    <!-- Success Message -->
    <?php if (isset($_GET['success'])): ?>
        <div class="mb-6 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg flex items-center gap-2">
            <i class="fas fa-circle-check"></i>
            <?= htmlspecialchars($_GET['success']) ?>
        </div>
    <?php endif; ?>

    <!-- Category Table -->
    <div class="bg-white rounded-2xl shadow overflow-x-auto">
        <table class="w-full min-w-[600px] text-left border-collapse">
            <thead class="bg-gray-50">
                <tr class="text-sm text-gray-500 uppercase tracking-wider border-b">
                    <th class="px-6 py-4">#</th>
                    <th class="px-6 py-4">Category ID</th>
                    <th class="px-6 py-4">Category Name</th>
                    <th class="px-6 py-4 text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT * FROM categories ORDER BY id DESC";
                $result = $conn->query($sql);
                $sn = 1;
                if ($result && $result->num_rows > 0):
                    while ($row = $result->fetch_assoc()):
                ?>
                <tr class="border-b hover:bg-gray-50 transition">
                    <td class="px-6 py-4"><?= $sn++; ?></td>
                    <td class="px-6 py-4 font-mono"><?= htmlspecialchars($row['category_id']); ?></td>
                    <td class="px-6 py-4 font-medium"><?= htmlspecialchars($row['category_name']); ?></td>
                    <td class="px-6 py-4 flex justify-center gap-3">

                        <a href="edit_category.php?id=<?= $row['id']; ?>"
                           class="w-10 h-10 flex items-center justify-center col text-blue-600"
                           title="Edit">
                            <i class="fas fa-pen"></i>
                        </a>

                        <a href="delete_category.php?id=<?= $row['id']; ?>"
                           onclick="return confirm('Are you sure you want to delete this category?')"
                           class="w-10 h-10 flex items-center justify-center col text-red-600"
                           title="Delete">
                            <i class="fas fa-trash"></i>
                        </a>

                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr>
                    <td colspan="4" class="px-6 py-10 text-center text-gray-500">
                        <i class="fas fa-folder-open text-3xl mb-2"></i>
                        <p>No categories found.</p>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</main>

</body>
</html>
