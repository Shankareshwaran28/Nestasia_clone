<?php
/* ---------- CONFIG ---------- */
$configPaths = ["config.php", "../config.php", "../../config.php"];
foreach ($configPaths as $p) {
    if (file_exists($p)) { include $p; break; }
}
if (!isset($conn)) die("DB error");

/* ---------- PRODUCT ID ---------- */
$q = $conn->query("SELECT product_id FROM products ORDER BY id DESC LIMIT 1");
if ($q && $q->num_rows) {
    $last = $q->fetch_assoc()['product_id'];
    $num = (int)substr($last,3) + 1;
    $product_id = "PRD" . str_pad($num, 3, "0", STR_PAD_LEFT);
} else {
    $product_id = "PRD001";
}

/* ---------- CATEGORIES ---------- */
$categories = $conn->query("
    SELECT category_id, category_name 
    FROM categories 
    ORDER BY category_name
");

/* ---------- SUBMIT ---------- */
if (isset($_POST['add'])) {

    $pid   = $product_id;
    $cid   = $_POST['category_id'] ?? '';
    $sid   = $_POST['subcategory_id'] ?? '';
    $name  = trim($_POST['product_name']);
    $price = (float)$_POST['price'];

    if ($cid === '' || $sid === '' || $name === '' || $price <= 0) {
        $error = "All fields are required";
    }

    $image = null;
    if (!isset($error) && !empty($_FILES['image']['name'])) {

        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','webp'];

        if (!in_array($ext, $allowed)) {
            $error = "Invalid image type";
        } else {
            if (!is_dir("uploads")) mkdir("uploads", 0777, true);
            $image = time() . "_" . uniqid() . "." . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], "uploads/" . $image);
        }
    }

    if (!isset($error)) {
        $stmt = $conn->prepare("
            INSERT INTO products
            (product_id, category_id, subcategory_id, product_name, price, image)
            VALUES (?,?,?,?,?,?)
        ");
        $stmt->bind_param("ssssds", $pid, $cid, $sid, $name, $price, $image);

        if ($stmt->execute()) {
            header("Location: products.php?success=Product added");
            exit;
        } else {
            $error = "Insert failed";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Product – Admin</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="https://cdn.tailwindcss.com"></script>

<!-- FONT AWESOME -->
<link rel="stylesheet"
 href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>

<body class="bg-gray-100 text-gray-800">

<div class="flex min-h-screen">

<!-- SIDEBAR -->
<aside class="w-64 bg-gray-900 text-gray-100 fixed h-screen flex flex-col">
    <div class="px-6 py-5 text-2xl font-bold border-b border-gray-700 flex items-center gap-3">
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

        <a href="products.php" class="flex items-center gap-3 px-4 py-2 rounded bg-blue-600">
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
        <a href="logout.php"
           class="flex items-center justify-center gap-2 bg-red-600 py-2 rounded hover:bg-red-700">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</aside>

<!-- MAIN -->
<main class="ml-64 w-full p-8 flex justify-center">

<div class="w-full max-w-xl">

    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold flex items-center gap-2">
            <i class="fas fa-plus-circle text-blue-600"></i> Add Product
        </h1>
        <a href="products.php" class="text-sm text-gray-600 hover:underline">
            ← Back
        </a>
    </div>

    <?php if(isset($error)): ?>
        <div class="bg-red-100 text-red-700 p-4 rounded mb-4">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data"
          class="bg-white p-6 rounded-xl shadow space-y-4">

        <div>
            <label class="font-semibold">Product ID</label>
            <input value="<?= $product_id ?>" readonly
                   class="w-full p-3 bg-gray-100 border rounded">
        </div>

        <div>
            <label class="font-semibold">Category *</label>
            <select name="category_id" id="category" required
                    class="w-full p-3 border rounded">
                <option value="">-- Select Category --</option>
                <?php while($c = $categories->fetch_assoc()): ?>
                    <option value="<?= htmlspecialchars($c['category_id']) ?>">
                        <?= htmlspecialchars($c['category_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div>
            <label class="font-semibold">Subcategory *</label>
            <select name="subcategory_id" id="subcategory" required
                    class="w-full p-3 border rounded">
                <option value="">-- Select Subcategory --</option>
            </select>
        </div>

        <div>
            <label class="font-semibold">Product Name *</label>
            <input name="product_name" required
                   class="w-full p-3 border rounded">
        </div>

        <div>
            <label class="font-semibold">Price *</label>
            <input type="number" name="price" step="0.01" min="0" required
                   class="w-full p-3 border rounded">
        </div>

        <div>
            <label class="font-semibold">Product Image</label>
            <input type="file" name="image" accept="image/*"
                   class="w-full p-3 border rounded">
        </div>

        <button name="add"
                class="w-full bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 transition flex items-center justify-center gap-2">
            <i class="fas fa-save"></i> Save Product
        </button>

    </form>
</div>
</main>
</div>

<script>
document.getElementById("category").addEventListener("change", function () {
    const categoryId = this.value;
    const sub = document.getElementById("subcategory");

    sub.innerHTML = '<option>Loading...</option>';

    if (!categoryId) {
        sub.innerHTML = '<option value="">-- Select Subcategory --</option>';
        return;
    }

    fetch("get_subcategories.php?category_id=" + encodeURIComponent(categoryId))
        .then(res => res.text())
        .then(html => sub.innerHTML = html)
        .catch(() => sub.innerHTML = '<option>Error loading</option>');
});
</script>

</body>
</html>
