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
    die("Database connection failed.");
}

// ---------- VALIDATE ID ----------
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid request.");
}

$id = (int) $_GET['id'];

// ---------- IMAGE PATH ----------
$uploadDir = __DIR__ . "/uploads/";

// ---------- FETCH IMAGE ----------
$stmt = $conn->prepare("SELECT image FROM subcategories WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    die("Subcategory not found.");
}

// ---------- DELETE IMAGE ----------
if (!empty($data['image'])) {
    $imagePath = $uploadDir . $data['image'];
    if (file_exists($imagePath)) {
        unlink($imagePath);
    }
}

// ---------- DELETE SUBCATEGORY ----------
$stmt = $conn->prepare("DELETE FROM subcategories WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    header("Location: subcategories.php?success=Subcategory deleted successfully");
    exit;
} else {
    die("Failed to delete subcategory.");
}
?>
