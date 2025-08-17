<?php
require_once "../app/auth.php";
checkLogin();
require_once "../app/config.php";

// Fetch some quick stats to display on the dashboard
try {
    // Get the total number of items
    $stmt = $pdo->query("SELECT COUNT(*) FROM items");
    $total_items = $stmt->fetchColumn();

    // Get the total number of low-stock items
    $stmt = $pdo->query("SELECT COUNT(*) FROM items WHERE current_stock <= reorder_level");
    $low_stock_count = $stmt->fetchColumn();

    // Fetch the 5 most recently added items
    // Assuming 'id' is a sequential primary key, we can order by it in descending order.
    $stmt = $pdo->query("SELECT name FROM items ORDER BY id DESC LIMIT 5");
    $recently_added = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Handle database errors gracefully
    $total_items = "N/A";
    $low_stock_count = "N/A";
    $recently_added = [];
    error_log("Dashboard fetch error: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html>
<head>
<title>Dashboard</title>
<link rel="stylesheet" href="css/style.css">
<style>
    body {
        font-family: Arial, sans-serif;
        margin: 0;
        background-color: #f4f4f4;
        color: #333;
    }
    .header {
        background-color: #007bff;
        color: #fff;
        padding: 20px;
        text-align: center;
    }
    .header h1 {
        margin: 0;
        font-size: 2em;
    }
    .main-content {
        padding: 20px;
        max-width: 1200px;
        margin: 0 auto;
    }
    .dashboard-metrics {
        display: flex;
        justify-content: space-around;
        gap: 20px;
        flex-wrap: wrap;
        margin-bottom: 30px;
    }
    .metric-card {
        background-color: #fff;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        text-align: center;
        flex: 1;
        min-width: 200px;
    }
    .metric-card h3 {
        color: #555;
        margin-top: 0;
    }
    .metric-card p {
        font-size: 2.5em;
        font-weight: bold;
        color: #007bff;
        margin: 0;
    }
    nav {
        background-color: #fff;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        padding: 10px 20px;
        display: flex;
        justify-content: center;
        gap: 15px;
        flex-wrap: wrap;
    }
    nav a {
        text-decoration: none;
        color: #333;
        padding: 10px 15px;
        border-radius: 5px;
        transition: background-color 0.3s;
    }
    nav a:hover {
        background-color: #f0f0f0;
    }
    .metric-card .recent-list {
        list-style-type: none;
        padding: 0;
        margin: 0;
        text-align: left;
    }
    .metric-card .recent-list li {
        padding: 5px 0;
        border-bottom: 1px solid #eee;
    }
    .metric-card .recent-list li:last-child {
        border-bottom: none;
    }
    .metric-card .recent-list li a {
        color: #007bff;
        text-decoration: none;
    }
</style>
</head>
<body>

<header class="header">
    <h1>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h1>
</header>

<nav>
    <a href="add_item.php">➕ Add Item</a>
    <a href="items.php">Manage Items</a>
    <a href="suppliers.php">Suppliers</a>
    <a href="departments.php">Departments</a>
    <a href="receive.php">Receive Stock</a>
    <a href="issue.php">Issue Stock</a>
    <a href="stock_report.php">Reports</a>
    <a href="logout.php">Logout</a>
</nav>

<div class="main-content">
    <h2>Key Metrics</h2>
    <div class="dashboard-metrics">
        <div class="metric-card">
            <h3>Total Items</h3>
            <p><?php echo $total_items; ?></p>
        </div>
        <div class="metric-card">
            <h3>Low Stock</h3>
            <p><?php echo $low_stock_count; ?></p>
        </div>
        <div class="metric-card">
            <h3>Recently Added</h3>
            <?php if (!empty($recently_added)): ?>
                <ul class="recent-list">
                    <?php foreach ($recently_added as $item): ?>
                        <li><?php echo htmlspecialchars($item['name']); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No recent items found.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
