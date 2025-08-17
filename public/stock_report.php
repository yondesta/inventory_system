<?php
require_once "../app/auth.php";
checkLogin();
require_once "../app/config.php";

// Initialize filter variables from POST data
$filter_item = $_POST['filter_item'] ?? '';
$filter_category = $_POST['filter_category'] ?? '';
$filter_txn_type = $_POST['filter_txn_type'] ?? '';
$filter_supplier = $_POST['filter_supplier'] ?? '';
$filter_department = $_POST['filter_department'] ?? '';
$filter_start_date = $_POST['filter_start_date'] ?? '';
$filter_end_date = $_POST['filter_end_date'] ?? '';

// Fetch all filter data for dropdowns
try {
    $items_list = $pdo->query("SELECT id, name FROM items ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    $categories = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    $suppliers = $pdo->query("SELECT id, name FROM suppliers ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    $departments = $pdo->query("SELECT id, name FROM departments ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching filter data: " . $e->getMessage());
}

// Build the dynamic SQL query with filters
$sql = "SELECT st.id,
               i.name AS item_name,
               c.name AS category_name,
               s.name AS supplier_name,
               st.qty,
               i.pieces_per_box,
               st.txn_type,
               st.unit_price,
               st.total_price,
               st.reference,
               st.created_at,
               u.name AS user_name,
               d.name AS department_name
        FROM stock_txn st
        JOIN items i ON st.item_id = i.id
        JOIN categories c ON i.category_id = c.id
        LEFT JOIN suppliers s ON st.supplier_id = s.id
        JOIN users u ON st.created_by = u.id
        LEFT JOIN departments d ON st.department_id = d.id
        WHERE 1=1"; // 1=1 is a trick to make adding AND clauses easier

$params = [];

if (!empty($filter_item)) {
    $sql .= " AND st.item_id = ?";
    $params[] = $filter_item;
}

if (!empty($filter_category)) {
    $sql .= " AND c.id = ?";
    $params[] = $filter_category;
}

if (!empty($filter_txn_type)) {
    $sql .= " AND st.txn_type = ?";
    $params[] = $filter_txn_type;
}

if (!empty($filter_supplier)) {
    $sql .= " AND st.supplier_id = ?";
    $params[] = $filter_supplier;
}

if (!empty($filter_department)) {
    $sql .= " AND st.department_id = ?";
    $params[] = $filter_department;
}

if (!empty($filter_start_date)) {
    $sql .= " AND DATE(st.created_at) >= ?";
    $params[] = $filter_start_date;
}

if (!empty($filter_end_date)) {
    $sql .= " AND DATE(st.created_at) <= ?";
    $params[] = $filter_end_date;
}

$sql .= " ORDER BY st.created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $stocks = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching data: " . $e->getMessage());
}

// Handle export request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['export_type'])) {
    if ($_POST['export_type'] === 'excel') {
        // Set headers for Excel download (CSV format)
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="stock_report_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // Output the column headers
        $headers = ['Date', 'Item', 'Category', 'Type', 'Quantity', 'Pieces/Box', 'Unit Price', 'Total Price', 'Supplier', 'Destination', 'Reference', 'By'];
        fputcsv($output, $headers);
        
        // Output the data rows
        foreach ($stocks as $row) {
            fputcsv($output, [
                $row['created_at'],
                $row['item_name'],
                $row['category_name'],
                ucfirst($row['txn_type']),
                $row['qty'],
                $row['pieces_per_box'],
                $row['unit_price'],
                $row['total_price'],
                $row['supplier_name'] ?? '-',
                $row['department_name'] ?? '-',
                $row['reference'],
                $row['user_name']
            ]);
        }
        
        fclose($output);
        exit();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Stock Movement Report</title>
<link rel="stylesheet" href="css/style.css">
<style>
    body {
        font-family: Arial, sans-serif;
        margin: 20px;
        background-color: #f4f4f4;
        color: #333;
    }
    .container {
        max-width: 95%; /* Wider container for more content */
        margin: 0 auto;
    }
    .report-container {
        background-color: #fff;
        padding: 30px;
        border-radius: 8px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        margin-bottom: 30px;
        overflow-x: auto; /* Keeps horizontal scrolling for very small screens */
    }
    .report-container h2 {
        margin-top: 0;
        color: #007bff;
        text-align: center;
    }
    .filter-form {
        background-color: #f2f2f2;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
    }
    .filter-form label {
        font-weight: bold;
        display: block;
        margin-bottom: 5px;
    }
    .filter-form input, .filter-form select {
        width: 100%;
        padding: 8px;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-sizing: border-box;
    }
    .button-group {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 20px;
    }
    .button-group button, .button-group a {
        background-color: #007bff;
        color: #fff;
        padding: 10px 20px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 1em;
        text-decoration: none;
        text-align: center;
        display: inline-block;
    }
    .button-group button:hover, .button-group a:hover {
        background-color: #0056b3;
    }
    .button-group button.secondary {
        background-color: #6c757d;
    }
    .button-group button.secondary:hover {
        background-color: #5a6268;
    }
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
        white-space: nowrap;
    }
    tr:nth-child(even) {
        background-color: #f9f9f9;
    }
    @media print {
        body {
            -webkit-print-color-adjust: exact;
            background-color: #fff;
        }
        .container {
            max-width: 100%;
        }
        .report-container {
            box-shadow: none;
            padding: 0;
            border-radius: 0;
        }
        .filter-form, .button-group, p {
            display: none;
        }
    }
</style>
<script>
    function printReport() {
        window.print();
    }
</script>
</head>
<body>
    <div class="container">
        <h2>Stock Movement Report</h2>

        <div class="report-container">
            <h3>Filter Report</h3>
            <form method="POST" class="filter-form">
                <div>
                    <label for="filter_item">Item:</label>
                    <select id="filter_item" name="filter_item">
                        <option value="">All Items</option>
                        <?php foreach ($items_list as $item): ?>
                            <option value="<?= htmlspecialchars($item['id']) ?>" <?= ($filter_item == $item['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($item['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="filter_category">Category:</label>
                    <select id="filter_category" name="filter_category">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat['id']) ?>" <?= ($filter_category == $cat['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="filter_txn_type">Transaction Type:</label>
                    <select id="filter_txn_type" name="filter_txn_type">
                        <option value="">All Types</option>
                        <option value="receive" <?= ($filter_txn_type == 'receive') ? 'selected' : '' ?>>Receive</option>
                        <option value="issue" <?= ($filter_txn_type == 'issue') ? 'selected' : '' ?>>Issue</option>
                    </select>
                </div>
                <div>
                    <label for="filter_supplier">Supplier:</label>
                    <select id="filter_supplier" name="filter_supplier">
                        <option value="">All Suppliers</option>
                        <?php foreach ($suppliers as $sup): ?>
                            <option value="<?= htmlspecialchars($sup['id']) ?>" <?= ($filter_supplier == $sup['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($sup['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="filter_department">Department:</label>
                    <select id="filter_department" name="filter_department">
                        <option value="">All Departments</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?= htmlspecialchars($dept['id']) ?>" <?= ($filter_department == $dept['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dept['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="filter_start_date">Start Date:</label>
                    <input type="date" id="filter_start_date" name="filter_start_date" value="<?= htmlspecialchars($filter_start_date) ?>">
                </div>
                <div>
                    <label for="filter_end_date">End Date:</label>
                    <input type="date" id="filter_end_date" name="filter_end_date" value="<?= htmlspecialchars($filter_end_date) ?>">
                </div>
                <div class="button-group">
                    <button type="submit">Filter</button>
                    <a href="stock_report.php" class="button secondary">Reset</a>
                </div>
            </form>

            <div class="button-group">
                <form method="POST" style="display: flex; gap: 10px;">
                    <input type="hidden" name="filter_item" value="<?= htmlspecialchars($filter_item) ?>">
                    <input type="hidden" name="filter_category" value="<?= htmlspecialchars($filter_category) ?>">
                    <input type="hidden" name="filter_txn_type" value="<?= htmlspecialchars($filter_txn_type) ?>">
                    <input type="hidden" name="filter_supplier" value="<?= htmlspecialchars($filter_supplier) ?>">
                    <input type="hidden" name="filter_department" value="<?= htmlspecialchars($filter_department) ?>">
                    <input type="hidden" name="filter_start_date" value="<?= htmlspecialchars($filter_start_date) ?>">
                    <input type="hidden" name="filter_end_date" value="<?= htmlspecialchars($filter_end_date) ?>">
                    <button type="submit" name="export_type" value="excel">Export to Excel</button>
                </form>
                <button type="button" onclick="printReport()">Export to PDF</button>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Item</th>
                        <th>Category</th>
                        <th>Type</th>
                        <th>Quantity</th>
                        <th>Pieces/Box</th>
                        <th>Unit Price</th>
                        <th>Total Price</th>
                        <th>Supplier</th>
                        <th>Destination</th>
                        <th>Reference</th>
                        <th>By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($stocks) > 0): ?>
                        <?php foreach ($stocks as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['created_at']) ?></td>
                                <td><?= htmlspecialchars($r['item_name']) ?></td>
                                <td><?= htmlspecialchars($r['category_name']) ?></td>
                                <td><?= htmlspecialchars(ucfirst($r['txn_type'])) ?></td>
                                <td><?= htmlspecialchars($r['qty']) ?></td>
                                <td><?= htmlspecialchars($r['pieces_per_box']) ?></td>
                                <td><?= htmlspecialchars($r['unit_price']) ?></td>
                                <td><?= htmlspecialchars($r['total_price']) ?></td>
                                <td><?= htmlspecialchars($r['supplier_name'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($r['department_name'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($r['reference']) ?></td>
                                <td><?= htmlspecialchars($r['user_name']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="12" style="text-align: center;">No stock movement records found with the current filters.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <p style="text-align: center; margin-top: 20px;"><a href="dashboard.php">Back to Dashboard</a></p>
    </div>
</body>
</html>
