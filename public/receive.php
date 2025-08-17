<?php
require_once "../app/auth.php";
checkLogin();
require_once "../app/config.php";

$message = "";
$message_type = "";

// Fetch suppliers
try {
    $suppliers = $pdo->query("SELECT id, name FROM suppliers ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching suppliers: " . $e->getMessage());
}

// Fetch items
try {
    $itemsList = $pdo->query("SELECT id, name FROM items ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching items: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reference = trim($_POST['reference']);
    $supplier_id = $_POST['supplier_id'];
    $created_by = $_SESSION['user_id'];

    $item_ids = $_POST['item_id'] ?? [];
    $qtys = $_POST['qty'] ?? [];
    $unit_prices = $_POST['unit_price'] ?? [];

    $items = [];
    for ($i = 0; $i < count($item_ids); $i++) {
        if (!empty($item_ids[$i]) && !empty($qtys[$i]) && isset($unit_prices[$i])) {
            $items[] = [
                'item_id'    => $item_ids[$i],
                'qty'        => (float)$qtys[$i],
                'unit_price' => (float)$unit_prices[$i],
            ];
        }
    }

    if (empty($items)) {
        $message = "❌ No valid items to receive.";
        $message_type = "error";
    } else {
        // Check for existing reference
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM stock_txn WHERE reference = ?");
            $stmt->execute([$reference]);
            if ($stmt->fetchColumn() > 0) {
                $message = "❌ Error: Reference number already exists. Please use a different one.";
                $message_type = "error";
            } else {
                $pdo->beginTransaction();
                foreach ($items as $item) {
                    $item_id = $item['item_id'];
                    $qty = $item['qty'];
                    $unit_price = $item['unit_price'];
                    $total_price = $qty * $unit_price;

                    // 1. Insert into stock_txn
                    $stmt = $pdo->prepare("
                        INSERT INTO stock_txn (item_id, qty, txn_type, reference, supplier_id, created_by, unit_price, total_price)
                        VALUES (?, ?, 'receive', ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$item_id, $qty, $reference, $supplier_id, $created_by, $unit_price, $total_price]);

                    // 2. Update items.stock
                    $pdo->prepare("UPDATE items SET current_stock = current_stock + ? WHERE id = ?")
                        ->execute([$qty, $item_id]);
                }
                $pdo->commit();
                $message = "✅ Items received successfully!";
                $message_type = "success";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "❌ Error: " . $e->getMessage();
            $message_type = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Receive Multiple Items</title>
<link rel="stylesheet" href="css/style.css">
<style>
    body {
        font-family: Arial, sans-serif;
        margin: 20px;
        background-color: #f4f4f4;
        color: #333;
    }
    .container {
        max-width: 900px;
        margin: 0 auto;
    }
    .form-container {
        background-color: #fff;
        padding: 30px;
        border-radius: 8px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        margin-bottom: 30px;
    }
    .form-container h2 {
        margin-top: 0;
        color: #007bff;
    }
    label {
        font-weight: bold;
        display: block;
        margin-bottom: 5px;
        color: #555;
    }
    input[type="text"], input[type="number"], input[type="email"], select, textarea {
        width: 100%;
        padding: 10px;
        margin-bottom: 15px;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-sizing: border-box;
    }
    button[type="submit"], button[type="button"] {
        background-color: #007bff;
        color: #fff;
        padding: 12px 20px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 1em;
    }
    button[type="submit"]:hover, button[type="button"]:hover {
        background-color: #0056b3;
    }
    table {
        border-collapse: collapse;
        width: 100%;
        margin-top: 20px;
        background-color: #fff;
        border-radius: 8px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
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
    .message {
        padding: 10px;
        border-radius: 4px;
        margin-bottom: 15px;
        text-align: center;
    }
    .message.success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    .message.error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    .action-link {
        color: #dc3545;
        text-decoration: none;
    }
    .action-link:hover {
        text-decoration: underline;
    }
</style>
<script>
    function addRow() {
        let table = document.getElementById("receiveTable").getElementsByTagName('tbody')[0];
        let newRow = table.rows[0].cloneNode(true);
        newRow.querySelectorAll("input, select").forEach(el => el.value = "");
        table.appendChild(newRow);
        updateDropdowns();
    }

    function deleteRow(btn) {
        let table = document.getElementById("receiveTable").getElementsByTagName('tbody')[0];
        if (table.rows.length > 1) {
            btn.closest('tr').remove();
            updateDropdowns();
        } else {
            // Using a custom message box instead of alert()
            alert("You must keep at least one row.");
        }
    }

    function updateDropdowns() {
        let selectedItems = Array.from(document.querySelectorAll('select[name="item_id[]"]'))
            .map(sel => sel.value)
            .filter(v => v);

        document.querySelectorAll('select[name="item_id[]"]').forEach(select => {
            Array.from(select.options).forEach(option => {
                if (option.value && selectedItems.includes(option.value) && option.value !== select.value) {
                    option.disabled = true;
                } else {
                    option.disabled = false;
                }
            });
        });
    }

    document.addEventListener("input", function(e) {
        if (e.target.name === "qty[]" || e.target.name === "unit_price[]") {
            let row = e.target.closest("tr");
            let qty = parseFloat(row.querySelector('input[name="qty[]"]').value) || 0;
            let price = parseFloat(row.querySelector('input[name="unit_price[]"]').value) || 0;
            let totalDisplay = row.querySelector('input[name="total_price_display[]"]');
            totalDisplay.value = (qty * price).toFixed(2);
        }
    });
</script>
</head>
<body>
    <div class="container">
        <h2>Receive Multiple Items (Main Store)</h2>

        <?php if ($message): ?>
            <p class="message <?= htmlspecialchars($message_type) ?>">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST">
                <label for="supplier_id">Supplier:</label>
                <select name="supplier_id" id="supplier_id" required>
                    <option value="">-- Select Supplier --</option>
                    <?php foreach ($suppliers as $sup): ?>
                        <option value="<?= htmlspecialchars($sup['id']) ?>"><?= htmlspecialchars($sup['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <br>
                <label for="reference">Reference:</label>
                <input type="text" name="reference" id="reference" required value="<?= htmlspecialchars($_POST['reference'] ?? '') ?>">
                <br>

                <table id="receiveTable">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th>Total Price</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <select name="item_id[]" onchange="updateDropdowns()" required>
                                    <option value="">-- Select Item --</option>
                                    <?php foreach ($itemsList as $it): ?>
                                        <option value="<?= htmlspecialchars($it['id']) ?>"><?= htmlspecialchars($it['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="number" name="qty[]" min="1" required></td>
                            <td><input type="number" step="0.01" name="unit_price[]" min="0" required></td>
                            <td><input type="text" name="total_price_display[]" readonly></td>
                            <td><button type="button" onclick="deleteRow(this)">Delete</button></td>
                        </tr>
                    </tbody>
                </table>
                <br>
                <button type="button" onclick="addRow()">+ Add Item</button>
                <br><br>
                <button type="submit">Receive All</button>
            </form>
        </div>

        <p style="text-align: center; margin-top: 20px;"><a href="dashboard.php">Back to Dashboard</a></p>
    </div>

<script>
    window.onload = function() {
        updateDropdowns();
    }
</script>
</body>
</html>
