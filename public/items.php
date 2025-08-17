<?php
require_once "../app/auth.php";
checkLogin();
require_once "../app/config.php";

// Get the filter values from the URL
$category_id = $_GET['category_id'] ?? '';
$stock_status = $_GET['stock_status'] ?? '';

// Start building the SQL query dynamically
$sql = "
    SELECT i.*, c.name AS category_name
    FROM items i
    LEFT JOIN categories c ON i.category_id = c.id
";

// Use an array to hold WHERE clauses and parameters
$where_clauses = [];
$params = [];

// Add category filter if selected
if (!empty($category_id)) {
    $where_clauses[] = "i.category_id = ?";
    $params[] = $category_id;
}

// Add stock status filter if selected
if ($stock_status === 'low_stock') {
    $where_clauses[] = "i.current_stock <= i.reorder_level";
} else if ($stock_status === 'stocked') {
    $where_clauses[] = "i.current_stock > i.reorder_level";
}

// Append WHERE clauses to the query
if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}

// Add the final ordering
$sql .= " ORDER BY i.name";

// Prepare and execute the dynamic query
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all categories for the filter dropdowns
$sql_categories = "SELECT id, name FROM categories ORDER BY name";
$stmt_categories = $pdo->query($sql_categories);
$categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html>
<head>
<title>Items List</title>
<link rel="stylesheet" href="css/style.css">
<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    h2 { color: #333; }
    .action-buttons { margin-bottom: 20px; }
    .btn {
        padding: 8px 12px;
        text-decoration: none;
        color: #fff;
        background-color: #007bff;
        border-radius: 4px;
        display: inline-block;
        margin-right: 10px;
    }
    .btn:hover { background-color: #0056b3; }
    table {
        border-collapse: collapse;
        width: 100%;
        margin-top: 20px;
    }
    th, td {
        padding: 12px;
        border: 1px solid #ddd;
        text-align: left;
    }
    th {
        background-color: #f2f2f2;
        color: #555;
    }
    .low-stock {
        background-color: #ffcccc; /* light red for low stock */
    }
    .filter-section {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 20px;
    }
    .export-links {
        margin-top: 15px;
    }
</style>
</head>
<body>
<h2>Items List</h2>
<p><a href="dashboard.php">Back</a></p>

<!-- Filter Form -->
<form action="items.php" method="GET" class="filter-section">
    <div>
        <label for="category_id">Filter by Category:</label>
        <select name="category_id" id="category_id">
            <option value="">All Categories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= htmlspecialchars($category['id']) ?>"
                    <?= ($category_id == $category['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($category['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="stock_status">Filter by Stock Status:</label>
        <select name="stock_status" id="stock_status">
            <option value="" <?= ($stock_status == '') ? 'selected' : '' ?>>All Items</option>
            <option value="low_stock" <?= ($stock_status == 'low_stock') ? 'selected' : '' ?>>Low Stock</option>
            <option value="stocked" <?= ($stock_status == 'stocked') ? 'selected' : '' ?>>Stocked Items</option>
        </select>
    </div>
    <button type="submit" class="btn">Apply Filter</button>
</form>

<table border="1" cellpadding="5">
<tr>
    <th>Item</th>
    <th>Category</th>
    <th>Stock</th>
    <th>Reorder Level</th>
    <th>Pieces/Box</th>
</tr>
<?php foreach ($items as $item): ?>
<tr class="<?= ($item['current_stock'] <= $item['reorder_level']) ? 'low-stock' : '' ?>">
    <td><?= htmlspecialchars($item['name']) ?></td>
    <td><?= htmlspecialchars($item['category_name']) ?></td>
    <td><?= $item['current_stock'] ?></td>
    <td><?= $item['reorder_level'] ?></td>
    <td><?= $item['pieces_per_box'] ?></td>
</tr>
<?php endforeach; ?>
</table>

<!-- Dynamic Export Links -->
<div class="export-links">
    <?php
    $export_params = http_build_query(['category_id' => $category_id, 'stock_status' => $stock_status]);
    ?>
    <a href="export_items_excel.php?<?= htmlspecialchars($export_params) ?>" class="btn">Export to Excel</a>
    <a href="export_items_pdf.php?<?= htmlspecialchars($export_params) ?>" class="btn">Export to PDF</a>
</div>

</body>
</html>
