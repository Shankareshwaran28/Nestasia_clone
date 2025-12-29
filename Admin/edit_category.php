<?php 
include "config.php";

// Securely get the category ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: categories.php?error=Invalid+category+ID");
    exit;
}

$id = (int)$_GET['id'];

// Fetch category details
$stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: categories.php?error=Category+not+found");
    exit;
}
$row = $result->fetch_assoc();
$stmt->close();

// Update logic
if (isset($_POST['submit'])) {
    $name = trim($_POST['category_name']);

    if (empty($name)) {
        $error = "Category name is required.";
    } else {
        $update = $conn->prepare("UPDATE categories SET category_name=? WHERE id=?");
        $update->bind_param("si", $name, $id);

        if ($update->execute()) {
            header("Location: categories.php?success=Category+updated+successfully");
            exit;
        } else {
            $error = "Update failed. Try again.";
        }
        $update->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Category – Admin</title>

<!-- Tailwind -->
<script src="https://cdn.tailwindcss.com"></script>

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>

<body class="bg-gray-100">

<div class="flex min-h-screen">

<!-- ================= SIDEBAR ================= -->
<aside class="w-64 bg-gray-900 text-gray-100 fixed h-screen flex flex-col">

    <div class="px-6 py-5 text-2xl font-bold border-b border-gray-700 flex items-center gap-2">
        <i class="fas fa-chart-line text-blue-400"></i> Admin Panel
    </div>

    <nav class="flex-1 px-4 py-6 space-y-1">
        <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-700">
            <i class="fas fa-chart-line"></i> Dashboard
        </a>
        <a href="categories.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-blue-600">
            <i class="fas fa-layer-group"></i> Categories
        </a>
        <a href="subcategories.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-700">
            <i class="fas fa-list"></i> Subcategories
        </a>
        <a href="products.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-700">
            <i class="fas fa-box"></i> Products
        </a>
        <a href="orders.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-700">
            <i class="fas fa-shopping-cart"></i> Orders
        </a>
        <a href="customers.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-gray-700">
            <i class="fas fa-users"></i> Customers
        </a>
    </nav>

    <div class="px-6 py-4 border-t border-gray-700">
        <a href="logout.php" class="flex items-center justify-center gap-2 bg-red-600 py-2 rounded-lg hover:bg-red-700">
            <i class="fas fa-right-from-bracket"></i> Logout
        </a>
    </div>
</aside>

<!-- ================= MAIN CONTENT ================= -->
<main class="ml-64 p-8 w-full">

    <!-- Header -->
    <div class="flex justify-between items-center mb-8">
        <h1 class="text-3xl font-bold flex items-center gap-3">
            <i class="fas fa-pen-to-square text-blue-600"></i> Edit Category
        </h1>
        <a href="categories.php" class="flex items-center gap-2 bg-gray-600 text-white px-5 py-2 rounded-lg hover:bg-gray-700">
            <i class="fas fa-arrow-left"></i> Back
        </a>
    </div>

    <!-- Form Card -->
    <div class="bg-white rounded-2xl shadow-lg max-w-2xl p-8">

        <?php if (isset($error)): ?>
            <div class="mb-6 p-4 bg-red-100 text-red-700 rounded-lg flex items-center gap-2">
                <i class="fas fa-circle-exclamation"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-6">

            <!-- Category ID -->
            <div>
                <label class="block text-sm font-semibold mb-2">Category ID</label>
                <div class="relative">
                    <i class="fas fa-hashtag absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text"
                           value="<?= htmlspecialchars($row['category_id']) ?>"
                           disabled
                           class="w-full pl-10 px-4 py-3 bg-gray-100 border rounded-lg">
                </div>
            </div>

            <!-- Category Name -->
            <div>
                <label class="block text-sm font-semibold mb-2">
                    Category Name <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <i class="fas fa-tag absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text"
                           name="category_name"
                           value="<?= htmlspecialchars($row['category_name']) ?>"
                           required
                           class="w-full pl-10 px-4 py-3 border rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <!-- Buttons -->
            <div class="flex gap-4">
                <button type="submit"
                        name="submit"
                        class="flex items-center gap-2 px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <i class="fas fa-save"></i> Update
                </button>
                <a href="categories.php"
                   class="flex items-center gap-2 px-6 py-3 bg-gray-500 text-white rounded-lg hover:bg-gray-600">
                    <i class="fas fa-xmark"></i> Cancel
                </a>
            </div>

        </form>
    </div>
</main>
</div>

</body>
</html>
