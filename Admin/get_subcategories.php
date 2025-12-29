<?php
include "config.php";

if (empty($_GET['category_id'])) exit;

$cid = $_GET['category_id'];

$stmt = $conn->prepare("
    SELECT subcategory_id, subcategory_name
    FROM subcategories
    WHERE category_id = ?
    ORDER BY subcategory_name
");
$stmt->bind_param("s", $cid);
$stmt->execute();
$res = $stmt->get_result();

echo '<option value="">-- Select Subcategory --</option>';
while ($row = $res->fetch_assoc()) {
    echo '<option value="'.htmlspecialchars($row['subcategory_id']).'">'
       . htmlspecialchars($row['subcategory_name']) .
       '</option>';
}
