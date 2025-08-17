<?php
require_once "../app/auth.php";
checkLogin();
require_once "../app/config.php";

$message = "";
$message_type = "";

// Fetch items and departments
try {
    $items = $pdo->query("SELECT id, name, current_stock FROM items ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    $departments = $pdo->query("SELECT id, name FROM departments ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching data: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reference = trim($_POST['reference']);
    $department_id = (int) $_POST['department_id'];
    $created_by = $_SESSION['user_id'];
    $item_ids = $_POST['item_id'] ?? [];
    $qtys = $_POST['qty'] ?? [];
    $errors = [];

    if (empty($reference)) {
        $errors[] = "Reference number is required.";
    }
    if (empty($department_id)) {
        $errors[] = "Department is required.";
    }
    if (count($item_ids) === 0) {
        $errors[] = "At least one item must be selected.";
    }

    // Check stock availability and reference
    $reference_check_passed = false;
    if ($reference !== '') {
        try {
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM stock_txn WHERE reference = ?");
            $stmtCheck->execute([$reference]);
            if ($stmtCheck->fetchColumn() > 0) {
                $errors[] = "Reference '$reference' already exists in the database. Please use a unique reference.";
            } else {
                $reference_check_passed = true;
            }
        } catch (PDOException $e) {
            $errors[] = "Database error checking reference: " . $e->getMessage();
        }
    }

    if ($reference_check_passed) {
        foreach ($item_ids as $i => $item_id_val) {
            $item_id = (int)$item_id_val;
            $qty = (int)$qtys[$i];

            if ($item_id <= 0 || $qty <= 0) {
                $errors[] = "Invalid item or quantity at row " . ($i + 1);
                continue;
            }
            
            try {
                $stmt = $pdo->prepare("SELECT current_stock, name FROM items WHERE id = ?");
                $stmt->execute([$item_id]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$row) {
                    $errors[] = "Item ID {$item_id} not found.";
                } elseif ($qty > $row['current_stock']) {
                    $errors[] = "Not enough stock for {$row['name']}. Available: {$row['current_stock']}, Requested: {$qty}.";
                }
            } catch (PDOException $e) {
                $errors[] = "Database error checking stock: " . $e->getMessage();
            }
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            for ($i = 0; $i < count($item_ids); $i++) {
                $item_id = (int)$item_ids[$i];
                $qty = (int)$qtys[$i];

                if ($item_id <= 0 || $qty <= 0) continue;

                // Insert into stock_txn
                $stmt = $pdo->prepare("
                    INSERT INTO stock_txn (item_id, department_id, qty, txn_type, reference, created_by)
                    VALUES (?, ?, ?, 'issue', ?, ?)
                ");
                $stmt->execute([$item_id, $department_id, $qty, $reference, $created_by]);

                // Update stock in items table
                $pdo->prepare("UPDATE items SET current_stock = current_stock - ? WHERE id = ?")
                    ->execute([$qty, $item_id]);
            }

            $pdo->commit();
            $message = "✅ Items issued successfully!";
            $message_type = "success";
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "❌ Error: " . $e->getMessage();
            $message_type = "error";
        }
    } else {
        $message = "❌ " . implode('<br>❌ ', $errors);
        $message_type = "error";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Issue Multiple Items</title>
<link rel="stylesheet" href="css/style.css">
<style>
    body {
        font-family: Arial, sans-serif;
        margin: 20px;
        background-color: #f4f4f4;
        color: #333;
    }
    .container {
        max-width: 800px;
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
    input[type="text"], input[type="number"], select {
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
        text-align: left;
    }
</style>
<script>
    function addRow() {
        let table = document.getElementById("issueTable").getElementsByTagName('tbody')[0];
        let newRow = table.rows[0].cloneNode(true);
        newRow.querySelectorAll("input, select").forEach(el => el.value = "");
        table.appendChild(newRow);
        updateDropdowns();
    }

    function deleteRow(btn) {
        let table = document.getElementById("issueTable").getElementsByTagName('tbody')[0];
        if (table.rows.length > 1) {
            btn.closest('tr').remove();
            updateDropdowns();
        } else {
            // A custom modal/message box would be used here instead of alert().
            // For now, the user cannot delete the last row.
        }
    }

    function updateDropdowns() {
        let selects = document.querySelectorAll('select[name="item_id[]"]');
        let selectedItems = Array.from(selects)
            .map(sel => sel.value)
            .filter(v => v);

        selects.forEach(select => {
            Array.from(select.options).forEach(option => {
                if (option.value && selectedItems.includes(option.value) && option.value !== select.value) {
                    option.disabled = true;
                } else {
                    option.disabled = false;
                }
            });
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateDropdowns();
    });
</script>

</head>
<body>
    <div class="container">
        <h2>Issue Multiple Items</h2>

        <?php if ($message): ?>
            <p class="message <?= htmlspecialchars($message_type) ?>">
                <?= $message ?>
            </p>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST">
                <label for="department_id">Department:</label>
                <select name="department_id" id="department_id" required>
                    <option value="">-- Select Department --</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= htmlspecialchars($dept['id']) ?>"><?= htmlspecialchars($dept['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <br>
                <label for="reference">Reference:</label>
                <input type="text" name="reference" id="reference" required value="<?= htmlspecialchars($_POST['reference'] ?? '') ?>">
                <br>

                <table id="issueTable">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Quantity</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <select name="item_id[]" onchange="updateDropdowns()" required>
                                    <option value="">-- Select Item --</option>
                                    <?php foreach ($items as $item): ?>
                                        <option value="<?= htmlspecialchars($item['id']) ?>"><?= htmlspecialchars($item['name']) ?> (Stock: <?= htmlspecialchars($item['current_stock']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="number" name="qty[]" min="1" required></td>
                            <td><button type="button" onclick="deleteRow(this)">Delete</button></td>
                        </tr>
                    </tbody>
                </table>
                <br>
                <button type="button" onclick="addRow()">+ Add Item</button>
                <br><br>
                <button type="submit">Issue All</button>
            </form>
        </div>
        <p style="text-align: center; margin-top: 20px;"><a href="dashboard.php">Back to Dashboard</a></p>
    </div>
</body>
</html>
