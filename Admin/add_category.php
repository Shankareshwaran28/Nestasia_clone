<?php 
include "config.php";
require_once __DIR__ . "/generate_id.php";

$catID = generateCategoryID($conn);

if (isset($_POST['submit'])) {
    $name = trim($_POST['category_name']);

    if (!empty($name)) {
        $stmt = $conn->prepare(
            "INSERT INTO categories (category_id, category_name) VALUES (?, ?)"
        );
        $stmt->bind_param("ss", $catID, $name);

        if ($stmt->execute()) {
            header("Location: categories.php?success=Category+added+successfully");
            exit;
        } else {
            $error = "Failed to add category. Please try again.";
        }
        $stmt->close();
    } else {
        $error = "Category name is required.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Category – Admin Panel</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Tailwind -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome Icons -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>

<body class="bg-gray-100 text-gray-800">

<div class="flex min-h-screen">

    <!-- ================= SIDEBAR ================= -->
    <aside class="w-64 bg-gray-900 text-gray-100 fixed h-screen flex flex-col">

        <div class="px-6 py-5 text-xl font-bold border-b border-gray-700 flex items-center gap-2">
            <i class="fas fa-chart-line text-blue-400"></i> Admin Panel
        </div>

        <nav class="flex-1 px-4 py-6 space-y-2 text-sm">

            <a href="dashboard.php"
               class="flex items-center gap-3 px-4 py-2 rounded-lg hover:bg-gray-700 transition">
                <i class="fas fa-chart-line"></i> Dashboard
            </a>

            <a href="categories.php"
               class="flex items-center gap-3 px-4 py-2 rounded-lg bg-blue-600 font-medium">
                <i class="fas fa-layer-group"></i> Categories
            </a>

            <a href="subcategories.php"
               class="flex items-center gap-3 px-4 py-2 rounded-lg hover:bg-gray-700">
                <i class="fas fa-list"></i> Subcategories
            </a>

            <a href="products.php"
               class="flex items-center gap-3 px-4 py-2 rounded-lg hover:bg-gray-700">
                <i class="fas fa-box"></i> Products
            </a>

            <a href="orders.php"
               class="flex items-center gap-3 px-4 py-2 rounded-lg hover:bg-gray-700">
                <i class="fas fa-shopping-cart"></i> Orders
            </a>

            <a href="customers.php"
               class="flex items-center gap-3 px-4 py-2 rounded-lg hover:bg-gray-700">
                <i class="fas fa-users"></i> Customers
            </a>

        </nav>

        <div class="px-6 py-4 border-t border-gray-700">
            <a href="logout.php"
               class="flex items-center justify-center gap-2 bg-red-600 py-2 rounded-lg hover:bg-red-700 transition">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>

    </aside>

    <!-- ================= MAIN CONTENT ================= -->
    <main class="ml-64 w-full p-8">

        <!-- Header -->
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold flex items-center gap-2">
                <i class="fas fa-plus-circle text-blue-600"></i> Add New Category
            </h1>

            <a href="categories.php"
               class="flex items-center gap-2 bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>

        <!-- Form Card -->
        <div class="bg-white rounded-2xl shadow-lg max-w-2xl p-8">

            <?php if (isset($error)): ?>
                <div class="mb-6 p-4 bg-red-100 text-red-700 rounded-lg">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">

                <!-- Category ID -->
                <div>
                    <label class="block font-semibold mb-2">
                        Category ID
                    </label>
                    <input type="text"
                           value="<?= htmlspecialchars($catID); ?>"
                           disabled
                           class="w-full px-4 py-3 bg-gray-100 border rounded-lg">
                </div>

                <!-- Category Name -->
                <div>
                    <label class="block font-semibold mb-2">
                        Category Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           name="category_name"
                           required
                           placeholder="Enter category name"
                           class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <!-- Buttons -->
                <div class="flex gap-4">
                    <button type="submit"
                            name="submit"
                            class="flex items-center gap-2 px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-save"></i> Save Category
                    </button>

                    <a href="categories.php"
                       class="flex items-center gap-2 px-6 py-3 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>

            </form>

        </div>

    </main>
</div>

</body>
</html>
