<?php
// ---------- SAFE CONFIG LOADING ----------
$configPaths = ["config.php", "../config.php", "../../config.php"];
foreach ($configPaths as $path) { if (file_exists($path)) { include $path; break; } }

if (!isset($conn)) die("<h2 style='color:red; margin:20px;'>ERROR: Database connection failed.</h2>");

// ---------- IMAGE PATH CONFIG ----------
$uploadDir = __DIR__ . "/uploads/";
$uploadURL = "uploads/";

// ---------- VALIDATE ID ----------
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) die("Invalid subcategory ID");

// ---------- FETCH SUBCATEGORY ----------
$stmt = $conn->prepare("SELECT * FROM subcategories WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
if (!$data) die("Subcategory not found");

// ---------- FETCH CATEGORIES ----------
$categories = $conn->query("SELECT category_id, category_name FROM categories");

// ---------- UPDATE ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $subcategory_id   = trim($_POST['subcategory_id']);
    $subcategory_name = trim($_POST['subcategory_name']);
    $category_id      = trim($_POST['category_id']);
    $oldImage         = $data['image'];
    $newImage         = $oldImage;

    if (!empty($_FILES['image']['name'])) {
        $newImage = time() . "_" . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $newImage);

        if (!empty($oldImage) && file_exists($uploadDir . $oldImage)) {
            unlink($uploadDir . $oldImage);
        }
    }

    $update = $conn->prepare("
        UPDATE subcategories 
        SET subcategory_id = ?, subcategory_name = ?, category_id = ?, image = ?
        WHERE id = ?
    ");
    $update->bind_param("ssssi", $subcategory_id, $subcategory_name, $category_id, $newImage, $id);

    if ($update->execute()) {
        header("Location: subcategories.php?success=Subcategory updated successfully");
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
<title>Edit Subcategory – Admin</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>

<body class="bg-gray-100 flex">

<!-- SIDEBAR -->
<aside class="w-64 bg-gray-900 text-gray-100 fixed h-screen flex flex-col">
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
        <a href="subcategories.php" class="flex items-center gap-3 px-4 py-2 rounded bg-blue-600">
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

<!-- MAIN CONTENT -->
<main class="ml-64 p-8 w-full">

    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold flex items-center gap-2">
            <i class="fas fa-pen-to-square text-blue-600"></i> Edit Subcategory
        </h1>
        <a href="subcategories.php" class="bg-gray-600 text-white px-5 py-2 rounded hover:bg-gray-700 flex items-center gap-2">
            <i class="fas fa-arrow-left"></i> Back
        </a>
    </div>

    <?php if (!empty($error)): ?>
        <div class="mb-4 p-4 bg-red-100 text-red-700 rounded"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data"
          class="bg-white rounded-2xl shadow-lg p-8 max-w-xl space-y-5">

        <div>
            <label class="font-semibold">Subcategory ID</label>
            <input type="text" name="subcategory_id"
                   value="<?= htmlspecialchars($data['subcategory_id']) ?>"
                   class="w-full p-3 border rounded">
        </div>

        <div>
            <label class="font-semibold">Subcategory Name</label>
            <input type="text" name="subcategory_name"
                   value="<?= htmlspecialchars($data['subcategory_name']) ?>"
                   class="w-full p-3 border rounded" required>
        </div>

        <div>
            <label class="font-semibold">Category</label>
            <select name="category_id" class="w-full p-3 border rounded" required>
                <?php while ($cat = $categories->fetch_assoc()): ?>
                    <option value="<?= $cat['category_id'] ?>"
                        <?= $cat['category_id'] == $data['category_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['category_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div>
            <label class="font-semibold">Image</label>
            <?php if (!empty($data['image']) && file_exists($uploadDir . $data['image'])): ?>
                <img src="<?= $uploadURL . htmlspecialchars($data['image']) ?>"
                     class="w-24 h-24 rounded object-cover mb-3 border">
            <?php endif; ?>
            <input type="file" name="image" class="w-full p-3 border rounded">
        </div>

        <div class="flex gap-4 pt-4">
            <button class="bg-blue-600 text-white px-6 py-3 rounded hover:bg-blue-700 flex items-center gap-2">
                <i class="fas fa-save"></i> Update
            </button>
            <a href="subcategories.php"
               class="bg-gray-500 text-white px-6 py-3 rounded hover:bg-gray-600 flex items-center gap-2">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>

    </form>

</main>
</div>
</body>
</html>
