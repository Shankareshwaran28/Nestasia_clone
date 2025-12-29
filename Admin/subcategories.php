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
    die("<h2 style='color:red;margin:20px;'>DB Connection Failed</h2>");
}

// ---------- IMAGE PATH ----------
$uploadDir = __DIR__ . "/uploads/";
$uploadURL = "uploads/";

// ---------- FETCH SUBCATEGORIES ----------
$sql = "SELECT s.*, c.category_name
        FROM subcategories s
        LEFT JOIN categories c ON s.category_id = c.category_id
        ORDER BY s.id DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Subcategories</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<!-- Tailwind -->
<script src="https://cdn.tailwindcss.com"></script>

<!-- Font Awesome Icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>

<body class="bg-gray-100 text-gray-800">

<div class="flex min-h-screen">

<!-- SIDEBAR -->
<aside class="w-64 bg-gray-900 text-gray-100 fixed h-screen flex flex-col">
    <div class="px-6 py-5 text-2xl font-bold border-b border-gray-700 flex items-center gap-2">
        <i class="fas fa-chart-line text-blue-400"></i> Admin Panel
    </div>

    <nav class="flex-1 px-4 py-6 space-y-2 text-sm">

        <a href="dashboard.php" class="flex items-center gap-3 px-4 py-2 rounded-lg hover:bg-gray-700">
            <i class="fa-solid fa-chart-line"></i> Dashboard
        </a>

        <a href="categories.php" class="flex items-center gap-3 px-4 py-2 rounded-lg hover:bg-gray-700">
            <i class="fa-solid fa-layer-group"></i> Categories
        </a>

        <a href="subcategories.php" class="flex items-center gap-3 px-4 py-2 rounded-lg bg-blue-600 font-medium">
            <i class="fa-solid fa-list"></i> Subcategories
        </a>

        <a href="products.php" class="flex items-center gap-3 px-4 py-2 rounded-lg hover:bg-gray-700">
            <i class="fa-solid fa-box"></i> Products
        </a>

        <a href="orders.php" class="flex items-center gap-3 px-4 py-2 rounded-lg hover:bg-gray-700">
            <i class="fa-solid fa-cart-shopping"></i> Orders
        </a>

        <a href="customers.php" class="flex items-center gap-3 px-4 py-2 rounded-lg hover:bg-gray-700">
            <i class="fa-solid fa-users"></i> Customers
        </a>
    </nav>

    <div class="px-6 py-4 border-t border-gray-700">
        <a href="logout.php" class="flex items-center justify-center gap-2 bg-red-600 py-2 rounded-lg hover:bg-red-700">
            <i class="fa-solid fa-right-from-bracket"></i> Logout
        </a>
    </div>
</aside>

<!-- MAIN CONTENT -->
<main class="ml-64 p-8 w-full">

    <!-- HEADER -->
    <div class="flex justify-between items-center mb-8">
        <h1 class="text-3xl font-bold flex items-center gap-2">
            <i class="fa-solid fa-list text-blue-600"></i> Manage Subcategories
        </h1>
        <a href="add_subcategory.php"
           class="bg-blue-600 text-white px-5 py-3 rounded-lg hover:bg-blue-700 shadow flex items-center gap-2">
            <i class="fa-solid fa-plus"></i> Add Subcategory
        </a>
    </div>

    <!-- SUCCESS MESSAGE -->
    <?php if (isset($_GET['success'])): ?>
        <div class="mb-6 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
            <?= htmlspecialchars($_GET['success']) ?>
        </div>
    <?php endif; ?>

    <!-- TABLE -->
 <div class="bg-white rounded-2xl shadow overflow-x-auto">
    <table class="w-full min-w-[700px] text-left border-collapse">
        <thead class="bg-gray-50">
            <tr class="text-sm text-gray-500 uppercase tracking-wider border-b">
                <th class="px-6 py-4">#</th>
                <th class="px-6 py-4">Sub ID</th>
                <th class="px-6 py-4">Subcategory Name</th>
                <th class="px-6 py-4">Category</th>
                <th class="px-6 py-4">Image</th>
                <th class="px-6 py-4 text-center">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sl = 1;
            if ($result && $result->num_rows > 0):
                while ($row = $result->fetch_assoc()):
            ?>
            <tr class="border-b hover:bg-gray-50 transition">
                <td class="px-6 py-4"><?= $sl++ ?></td>
                <td class="px-6 py-4 font-mono"><?= htmlspecialchars($row['subcategory_id']) ?></td>
                <td class="px-6 py-4 font-medium"><?= htmlspecialchars($row['subcategory_name']) ?></td>
                <td class="px-6 py-4"><?= htmlspecialchars($row['category_name'] ?? '—') ?></td>
                <td class="px-6 py-4">
                    <?php if (!empty($row['image']) && file_exists($uploadDir.$row['image'])): ?>
                        <img src="<?= $uploadURL.htmlspecialchars($row['image']) ?>"
                             class="w-16 h-16 rounded object-cover border shadow">
                    <?php else: ?>
                        <div class="w-16 h-16 bg-gray-200 rounded flex items-center justify-center text-xs text-gray-400">
                            No Image
                        </div>
                    <?php endif; ?>
                </td>
                <td class="px-6 py-4 flex justify-center gap-3">

                    <!-- Edit Icon -->
                    <a href="edit_subcategories.php?id=<?= $row['id'] ?>"
                       class="w-10 h-10 flex items-center justify-center text-blue-600 rounded hover:bg-blue-50"
                       title="Edit">
                        <i class="fas fa-pen"></i>
                    </a>

                    <!-- Delete Icon -->
                    <a href="delete_subcategories.php?id=<?= $row['id'] ?>"
                       onclick="return confirm('Delete this subcategory?')"
                       class="w-10 h-10 flex items-center justify-center text-red-600 rounded hover:bg-red-50"
                       title="Delete">
                        <i class="fas fa-trash"></i>
                    </a>

                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr>
                <td colspan="6" class="px-6 py-10 text-center text-gray-500">
                    <i class="fas fa-folder-open text-3xl mb-2"></i>
                    <p>No subcategories found.</p>
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>


</main>
</div>

</body>
</html>
