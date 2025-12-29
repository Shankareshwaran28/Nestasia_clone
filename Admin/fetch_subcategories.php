<?php
include "config.php";

if(!isset($_GET['category_id'])) exit;

$stmt = $conn->prepare("SELECT subcategory_id, subcategory_name FROM subcategories WHERE category_id=?");
$stmt->bind_param("s",$_GET['category_id']);
$stmt->execute();
$res = $stmt->get_result();

echo '<option value="">Select Subcategory</option>';
while($row=$res->fetch_assoc()){
    echo '<option value="'.$row['subcategory_id'].'">'.$row['subcategory_name'].'</option>';
}
