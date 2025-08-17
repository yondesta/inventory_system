<?php
// Secure session handling
require_once "../app/auth.php";
checkLogin();
require_once "../app/config.php";

// Initialize an empty error message
$error_message = '';

try {
    // Get the filter values from the URL
    $category_id = $_GET['category_id'] ?? '';
    $stock_status = $_GET['stock_status'] ?? '';

    // Start building the SQL query dynamically
    $sql = "
        SELECT i.name, c.name AS category, i.current_stock, i.reorder_level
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

    // Headers for Excel
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename=items_inventory_filtered.xls');
    header('Cache-Control: max-age=0');

    // Output column headers
    echo "Item Name\tCategory\tCurrent Stock\tReorder Level\n";

    // Output data rows
    foreach ($items as $item) {
        echo htmlspecialchars($item['name']) . "\t";
        echo htmlspecialchars($item['category']) . "\t";
        echo $item['current_stock'] . "\t";
        echo $item['reorder_level'] . "\n";
    }

} catch (PDOException $e) {
    // If a database error occurs, display an error message and exit
    $error_message = "Error exporting data: " . $e->getMessage();
    die($error_message);
}
