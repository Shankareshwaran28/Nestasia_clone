<?php
/* ---------- CONFIG ---------- */
$configPaths = ["config.php","../config.php","../../config.php"];
foreach ($configPaths as $p) { if(file_exists($p)){ include $p; break; } }
if(!isset($conn)) die("DB error");

/* ---------- GET PRODUCT ---------- */
if(!isset($_GET['id'])) die("Product ID missing");
$id = (int)$_GET['id'];

$stmt = $conn->prepare("
    SELECT p.*, s.category_id
    FROM products p
    LEFT JOIN subcategories s ON p.subcategory_id=s.subcategory_id
    WHERE p.id=?
");
$stmt->bind_param("i",$id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
if(!$product) die("Product not found");

/* ---------- FETCH CATEGORIES ---------- */
$categories = $conn->query("SELECT category_id, category_name FROM categories ORDER BY category_name");

/* ---------- FETCH SUBCATEGORIES ---------- */
$subs = [];
if($product['category_id']){
    $stmt = $conn->prepare("SELECT * FROM subcategories WHERE category_id=?");
    $stmt->bind_param("s",$product['category_id']);
    $stmt->execute();
    $subs = $stmt->get_result();
}

/* ---------- UPDATE PRODUCT ---------- */
if($_SERVER['REQUEST_METHOD']==='POST'){
    $product_name = trim($_POST['product_name']);
    $category_id = $_POST['category_id'];
    $subcategory_id = $_POST['subcategory_id'];
    $price = $_POST['price'];

    $imageName = $product['image'];

    if(!empty($_FILES['image']['name'])){
        $imageName = time() . "_" . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], "uploads/".$imageName);

        // delete old image
        if(!empty($product['image']) && file_exists("uploads/".$product['image'])){
            unlink("uploads/".$product['image']);
        }
    }

    $stmt = $conn->prepare("
        UPDATE products SET
        product_name=?, subcategory_id=?, price=?, image=?
        WHERE id=?
    ");
    $stmt->bind_param("ssdsi", $product_name, $subcategory_id, $price, $imageName, $id);

    if($stmt->execute()){
        echo "<script>alert('Product updated successfully');window.location='products.php';</script>";
        exit;
    } else {
        $error = "Update failed!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Product – Admin</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-gray-100 flex">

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
        <a href="logout.php" class="flex items-center justify-center gap-2 bg-red-600 py-2 rounded hover:bg-red-700">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</aside>

<!-- MAIN -->
<main class="ml-64 w-full p-8 flex justify-center">
<div class="w-full max-w-xl">

<div class="flex justify-between items-center mb-6">
    <h1 class="text-3xl font-bold flex items-center gap-2">
        <i class="fas fa-edit text-blue-600"></i> Edit Product
    </h1>
    <a href="products.php" class="text-sm text-gray-600 hover:underline">← Back</a>
</div>

<?php if(isset($error)): ?>
<div class="bg-red-100 text-red-700 p-4 rounded mb-4"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" class="bg-white p-6 rounded-xl shadow space-y-4">

    <div>
        <label class="font-semibold">Product Name *</label>
        <input name="product_name" required
               value="<?= htmlspecialchars($product['product_name']) ?>"
               class="w-full p-3 border rounded">
    </div>

    <div>
        <label class="font-semibold">Category *</label>
        <select name="category_id" id="category" required
                class="w-full p-3 border rounded" onchange="loadSubcategories(this.value)">
            <option value="">-- Select Category --</option>
            <?php while($c=$categories->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($c['category_id']) ?>"
                <?= $c['category_id']==$product['category_id']?'selected':'' ?>>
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
            <?php if($subs): while($s=$subs->fetch_assoc()): ?>
            <option value="<?= $s['subcategory_id'] ?>"
                <?= $s['subcategory_id']==$product['subcategory_id']?'selected':'' ?>>
                <?= htmlspecialchars($s['subcategory_name']) ?>
            </option>
            <?php endwhile; endif; ?>
        </select>
    </div>

    <div>
        <label class="font-semibold">Price *</label>
        <input type="number" step="0.01" name="price" required
               value="<?= $product['price'] ?>" class="w-full p-3 border rounded">
    </div>

    <div>
        <label class="font-semibold">Current Image</label>
        <?php if($product['image']): ?>
            <img src="uploads/<?= $product['image'] ?>"
                 class="w-24 h-24 object-cover rounded border my-2">
        <?php else: ?>
            <p class="text-gray-400">No image</p>
        <?php endif; ?>
        <input type="file" name="image" class="w-full p-3 border rounded">
    </div>

    <button class="w-full bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 transition flex items-center justify-center gap-2">
        <i class="fas fa-save"></i> Update Product
    </button>

</form>
</div>
</main>

<script>
function loadSubcategories(catId){
    const sub = document.getElementById('subcategory');
    sub.innerHTML = '<option>Loading...</option>';
    if(!catId){
        sub.innerHTML = '<option value="">-- Select Subcategory --</option>';
        return;
    }
    fetch("get_subcategories.php?category_id=" + encodeURIComponent(catId))
        .then(res=>res.text())
        .then(html=>sub.innerHTML = html)
        .catch(()=>sub.innerHTML = '<option>Error loading</option>');
}
</script>
</body>
</html>
