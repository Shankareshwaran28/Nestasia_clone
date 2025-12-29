<?php
session_start();
require "config.php";

/* ================== FETCH ORDERS ================== */
$sql = "
    SELECT 
        o.id,
        o.order_id,
        o.user_id,
        o.product_id,
        o.price,
        o.address,
        o.mobile,
        o.created_at,
        p.product_name
    FROM orders o
    LEFT JOIN products p ON o.product_id = p.product_id
    ORDER BY o.user_id ASC, o.created_at DESC
";
$result = $conn->query($sql);

// Group orders by user
$ordersByUser = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $ordersByUser[$row['user_id']][] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Orders – Admin Panel</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-gray-100 flex text-gray-800">

<!-- ================= SIDEBAR ================= -->
<aside class="w-64 bg-gray-900 text-gray-100 flex flex-col fixed h-screen">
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
        <a href="subcategories.php" class="flex items-center gap-3 px-4 py-2 rounded hover:bg-gray-700">
            <i class="fas fa-list"></i> Subcategories
        </a>
        <a href="products.php" class="flex items-center gap-3 px-4 py-2 rounded hover:bg-gray-700">
            <i class="fas fa-box"></i> Products
        </a>
        <a href="orders.php" class="flex items-center gap-3 px-4 py-2 rounded bg-blue-600">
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

<!-- ================= MAIN CONTENT ================= -->
<main class="ml-64 p-8 w-full flex-1">

    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold flex items-center gap-2">
            <i class="fas fa-shopping-cart text-blue-600"></i> Orders Management
        </h1>
    </div>

    <div class="bg-white rounded-2xl shadow overflow-x-auto">
        <table class="w-full text-sm min-w-[900px]">
            <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                <tr>
                    <th class="p-4 text-left">#</th>
                    <th class="p-4 text-left">Order ID</th>
                    <th class="p-4 text-left">Product</th>
                    <th class="p-4 text-left">Price</th>
                    <th class="p-4 text-left">Mobile</th>
                    <th class="p-4 text-left">Address</th>
                    <th class="p-4 text-left">Date</th>
                    <th class="p-4 text-center">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if(!empty($ordersByUser)): ?>
                <?php foreach($ordersByUser as $userId => $orders): ?>
                    <!-- User Header -->
                    <tr class="bg-gray-100 font-bold">
                        <td colspan="8" class="p-4">User #<?= $userId ?> - <?= count($orders) ?> Order(s)</td>
                    </tr>
                    <?php foreach($orders as $row): ?>
                        <tr class="border-b hover:bg-gray-50">
                            <td class="p-4"><?= $row['id'] ?></td>
                            <td class="p-4 font-semibold text-indigo-600"><?= htmlspecialchars($row['order_id']) ?></td>
                            <td class="p-4">
                                <?= htmlspecialchars($row['product_name'] ?? 'Product Deleted') ?><br>
                                <span class="text-xs text-gray-400">PID: <?= $row['product_id'] ?></span>
                            </td>
                            <td class="p-4 font-semibold">₹<?= number_format($row['price'], 2) ?></td>
                            <td class="p-4"><?= htmlspecialchars($row['mobile']) ?></td>
                            <td class="p-4"><?= nl2br(htmlspecialchars($row['address'])) ?></td>
                            <td class="p-4"><?= date("d M Y, h:i A", strtotime($row['created_at'])) ?></td>
                            <td class="p-4 text-center">
                                <button onclick="deleteOrder(<?= $row['id'] ?>)"
                                        class="text-red-600 hover:underline font-medium flex items-center gap-1">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" class="p-6 text-center text-gray-500">No orders found</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</main>

<!-- ================= DELETE SCRIPT ================= -->
<script>
function deleteOrder(id){
    if(confirm("Are you sure you want to delete this order?")){
        fetch("delete_order.php", {
            method: "POST",
            headers: {"Content-Type": "application/x-www-form-urlencoded"},
            body: "id=" + id
        })
        .then(res => res.json())
        .then(data => {
            if(data.success){
                location.reload();
            } else {
                alert(data.error || "Delete failed");
            }
        })
        .catch(err => alert("Error: "+err));
    }
}
</script>

</body>
</html>
