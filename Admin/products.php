<?php
/* ---------------------------------------------------------
   SMART CONFIG LOADER
--------------------------------------------------------- */
$configPaths = ["config.php", "../config.php", "../../config.php", "../../../config.php"];
foreach ($configPaths as $path) {
    if (file_exists($path)) {
        include $path;
        break;
    }
}
if (!isset($conn)) die("DB Connection Error");

/* ---------------------------------------------------------
   IMAGE PATH CONFIG
--------------------------------------------------------- */
$uploadDir = __DIR__ . "/uploads/";
$uploadURL = "uploads/";

/* ---------------------------------------------------------
   FILTER INPUTS
--------------------------------------------------------- */
$category_id    = $_GET['category_id'] ?? '';
$subcategory_id = $_GET['subcategory_id'] ?? '';
$search         = trim($_GET['search'] ?? '');

/* ---------------------------------------------------------
   FETCH CATEGORIES
--------------------------------------------------------- */
$categories = $conn->query("SELECT category_id, category_name FROM categories ORDER BY category_name");

/* ---------------------------------------------------------
   FETCH SUBCATEGORIES
--------------------------------------------------------- */
$subcategories = [];
if ($category_id) {
    $stmt = $conn->prepare("SELECT subcategory_id, subcategory_name FROM subcategories WHERE category_id=?");
    $stmt->bind_param("s", $category_id);
    $stmt->execute();
    $subcategories = $stmt->get_result();
}

/* ---------------------------------------------------------
   BUILD PRODUCT QUERY
--------------------------------------------------------- */
$sql = "SELECT p.*, s.subcategory_name, c.category_name
        FROM products p
        LEFT JOIN subcategories s ON p.subcategory_id = s.subcategory_id
        LEFT JOIN categories c ON s.category_id = c.category_id
        WHERE 1";

$params = [];
$types  = "";

if ($category_id) {
    $sql .= " AND c.category_id=?";
    $params[] = $category_id;
    $types .= "s";
}

if ($subcategory_id) {
    $sql .= " AND p.subcategory_id=?";
    $params[] = $subcategory_id;
    $types .= "s";
}

if ($search) {
    $sql .= " AND (p.product_name LIKE ? OR p.product_id LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ss";
}

$sql .= " ORDER BY p.id DESC";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Products</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="https://cdn.tailwindcss.com"></script>

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>

<body class="bg-gray-100 text-gray-800">

<div class="flex min-h-screen">

<!-- SIDEBAR -->
<aside class="w-64 bg-gray-900 text-gray-100 fixed h-screen flex flex-col">
    <div class="px-6 py-5 text-2xl font-bold border-b border-gray-700">
        <i class="fas fa-chart-line text-blue-400"></i> Admin Panel
    </div>

    <nav class="flex-1 px-4 py-6 space-y-2 text-sm">

        <a href="dashboard.php" class="flex items-center gap-3 px-4 py-2 rounded hover:bg-gray-700">
            <i class="fa-solid fa-chart-line"></i> Dashboard
        </a>

        <a href="categories.php" class="flex items-center gap-3 px-4 py-2 rounded hover:bg-gray-700">
            <i class="fa-solid fa-layer-group"></i> Categories
        </a>

        <a href="subcategories.php" class="flex items-center gap-3 px-4 py-2 rounded hover:bg-gray-700">
            <i class="fa-solid fa-list"></i> Subcategories
        </a>

        <a href="products.php" class="flex items-center gap-3 px-4 py-2 rounded bg-blue-600">
            <i class="fa-solid fa-box"></i> Products
        </a>

        <a href="orders.php" class="flex items-center gap-3 px-4 py-2 rounded hover:bg-gray-700">
            <i class="fa-solid fa-cart-shopping"></i> Orders
        </a>

        <a href="customers.php" class="flex items-center gap-3 px-4 py-2 rounded hover:bg-gray-700">
            <i class="fa-solid fa-users"></i> Customers
        </a>
    </nav>

    <div class="px-6 py-4 border-t border-gray-700">
        <a href="logout.php"
           class="flex items-center justify-center gap-2 bg-red-600 py-2 rounded hover:bg-red-700">
            <i class="fa-solid fa-right-from-bracket"></i> Logout
        </a>
    </div>
</aside>

<!-- MAIN -->
<main class="ml-64 p-8 w-full">

<!-- HEADER -->
<div class="flex justify-between items-center mb-6">
    <h1 class="text-3xl font-bold flex items-center gap-2">
        <i class="fa-solid fa-box"></i> Manage Products
    </h1>

    <a href="add_products.php"
       class="bg-blue-600 text-white px-5 py-3 rounded-lg hover:bg-blue-700 flex items-center gap-2 shadow">
        <i class="fa-solid fa-plus"></i> Add Product
    </a>
</div>

<!-- FILTERS -->
<form method="GET" class="bg-white p-4 rounded-xl shadow mb-6 grid grid-cols-1 md:grid-cols-4 gap-4">

    <select name="category_id" onchange="this.form.submit()" class="border p-3 rounded">
        <option value="">All Categories</option>
        <?php while ($cat = $categories->fetch_assoc()): ?>
            <option value="<?= $cat['category_id'] ?>" <?= $category_id == $cat['category_id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat['category_name']) ?>
            </option>
        <?php endwhile; ?>
    </select>

    <select name="subcategory_id" onchange="this.form.submit()" class="border p-3 rounded">
        <option value="">All Subcategories</option>
        <?php if ($subcategories): while ($sub = $subcategories->fetch_assoc()): ?>
            <option value="<?= $sub['subcategory_id'] ?>" <?= $subcategory_id == $sub['subcategory_id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($sub['subcategory_name']) ?>
            </option>
        <?php endwhile; endif; ?>
    </select>

    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
           placeholder="Search Product"
           class="border p-3 rounded">

    <button class="bg-blue-600 text-white rounded px-4 flex items-center justify-center gap-2">
        <i class="fa-solid fa-magnifying-glass"></i> Search
    </button>
</form>

<!-- TABLE -->
<div class="bg-white rounded-2xl shadow overflow-x-auto">
    <table class="w-full min-w-[800px] text-left border-collapse">
        <thead class="bg-gray-50">
            <tr class="text-sm text-gray-500 uppercase tracking-wider border-b">
                <th class="px-6 py-4">#</th>
                <th class="px-6 py-4">Product</th>
                <th class="px-6 py-4">Category</th>
                <th class="px-6 py-4">Subcategory</th>
                <th class="px-6 py-4">Price</th>
                <th class="px-6 py-4">Image</th>
                <th class="px-6 py-4 text-center">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php $sl = 1; if($result && $result->num_rows > 0): while($row = $result->fetch_assoc()): ?>
            <tr class="border-b hover:bg-gray-50 transition">
                <td class="px-6 py-4"><?= $sl++ ?></td>

                <td class="px-6 py-4">
                    <div class="font-medium"><?= htmlspecialchars($row['product_name']) ?></div>
                    <div class="text-xs text-gray-400 font-mono"><?= htmlspecialchars($row['product_id']) ?></div>
                </td>

                <td class="px-6 py-4"><?= htmlspecialchars($row['category_name'] ?? '—') ?></td>
                <td class="px-6 py-4"><?= htmlspecialchars($row['subcategory_name'] ?? '—') ?></td>

                <td class="px-6 py-4 font-semibold">₹<?= number_format($row['price'], 2) ?></td>

                <td class="px-6 py-4">
                    <?php if(!empty($row['image']) && file_exists($uploadDir.$row['image'])): ?>
                        <img src="<?= $uploadURL.$row['image'] ?>" class="w-16 h-16 rounded object-cover border shadow">
                    <?php else: ?>
                        <div class="w-16 h-16 bg-gray-200 rounded flex items-center justify-center text-xs text-gray-400">
                            No Image
                        </div>
                    <?php endif; ?>
                </td>

                <td class="px-6 py-4 flex justify-center gap-3">
                    <!-- Edit Icon -->
                    <a href="edit_product.php?id=<?= $row['id'] ?>"
                       class="w-10 h-10 flex items-center justify-center text-blue-600 rounded hover:bg-blue-50"
                       title="Edit">
                        <i class="fas fa-pen"></i>
                    </a>

                    <!-- Delete Icon -->
                    <a href="delete_product.php?id=<?= $row['id'] ?>"
                       onclick="return confirm('Delete this product?')"
                       class="w-10 h-10 flex items-center justify-center text-red-600 rounded hover:bg-red-50"
                       title="Delete">
                        <i class="fas fa-trash"></i>
                    </a>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr>
                <td colspan="7" class="px-6 py-10 text-center text-gray-500">
                    <i class="fas fa-box-open text-3xl mb-2"></i>
                    <p>No products found.</p>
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
