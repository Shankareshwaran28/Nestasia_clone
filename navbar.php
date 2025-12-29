<?php
include "config.php";

// FETCH ALL CATEGORIES
$cat_sql = "SELECT * FROM categories ORDER BY category_name ASC";
$categories = $conn->query($cat_sql);

// FETCH SUBCATEGORIES GROUPED BY CATEGORY
$sub_sql = "SELECT * FROM subcategories ORDER BY subcategory_name ASC";
$subResult = $conn->query($sub_sql);

$subcategories = [];
while ($s = $subResult->fetch_assoc()) {
    $subcategories[$s['category_id']][] = $s;
}
?>
