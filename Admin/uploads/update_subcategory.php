<?php
include "config.php";

$id = (int)$_POST['id'];
$category_id = $_POST['category_id'];
$subcategory_name = $_POST['subcategory_name'];

// Existing image
$old = $conn->query("SELECT image FROM subcategories WHERE id=$id")->fetch_assoc();
$imageName = $old['image'];

if (!empty($_FILES['image']['name'])) {
    $imageName = time()."_".$_FILES['image']['name'];
    move_uploaded_file($_FILES['image']['tmp_name'], "uploads/".$imageName);
}

$stmt = $conn->prepare("
UPDATE subcategories 
SET category_id=?, subcategory_name=?, image=? 
WHERE id=?
");
$stmt->bind_param("sssi", $category_id, $subcategory_name, $imageName, $id);

$stmt->execute();

header("Location: subcategories.php?updated=1");
exit;
