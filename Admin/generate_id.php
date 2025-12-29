<?php
function generateCategoryID($conn) {
    $sql = "SELECT category_id FROM categories ORDER BY id DESC LIMIT 1";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $lastId = intval(substr($row['category_id'], 3));
        $nextId = $lastId + 1;

        return "CAT" . str_pad($nextId, 3, "0", STR_PAD_LEFT);
    } else {
        return "CAT001";
    }
}
?>
