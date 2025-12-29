<?php
include "config.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $subcategory_id   = $_POST['subcategory_id'];
    $category_id      = $_POST['category_id'];
    $subcategory_name = $_POST['subcategory_name'];

    // IMAGE UPLOAD
    $imageName = "";
    if (!empty($_FILES['image']['name'])) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $imageName = time() . "_" . rand(100,999) . "." . $ext;
        move_uploaded_file($_FILES['image']['tmp_name'], "uploads/" . $imageName);
    }

    // INSERT QUERY
    $stmt = $conn->prepare("
        INSERT INTO subcategories 
        (subcategory_id, category_id, subcategory_name, image)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("ssss", $subcategory_id, $category_id, $subcategory_name, $imageName);

    if ($stmt->execute()) {
        header("Location: subcategories.php?success=1");
        exit;
    } else {
        echo "Error: " . $stmt->error;
    }
}
?>
