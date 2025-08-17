<?php
require_once "../app/auth.php";
checkLogin();
require_once "../app/config.php";

// Fetch categories
try {
    $cat_stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
    $categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching categories: " . $e->getMessage());
}

$message = "";
$message_type = ""; // To distinguish between success and error messages

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $category_id = intval($_POST['category_id']);
    $unit = trim($_POST['unit']);
    $pbx = intval($_POST['pieces_per_box']);
    $reorder_level = intval($_POST['reorder_level']);

    if ($name !== "" && $category_id > 0) {
        try {
            $stmt = $pdo->prepare("INSERT INTO items (name, category_id, unit, reorder_level, pieces_per_box) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $category_id, $unit, $pbx, $reorder_level]);
            $message = "✅ Item added successfully.";
            $message_type = "success";
        } catch (PDOException $e) {
            $message = "❌ An error occurred: " . $e->getMessage();
            $message_type = "error";
        }
    } else {
        $message = "❌ Please fill all required fields.";
        $message_type = "error";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add Item</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f4f4f4;
            color: #333;
        }
        .form-container {
            background-color: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            max-width: 500px;
            margin: 0 auto;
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
            box-sizing: border-box; /* Ensures padding doesn't affect total width */
        }
        input[type="number"] {
            -moz-appearance: textfield; /* Firefox */
        }
        input::-webkit-outer-spin-button,
        input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        button[type="submit"] {
            background-color: #007bff;
            color: #fff;
            padding: 12px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            width: 100%;
            font-size: 1em;
        }
        button[type="submit"]:hover {
            background-color: #0056b3;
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
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Add New Item</h2>
        <?php if ($message): ?>
            <p class="message <?= $message_type ?>">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>
        <form method="POST">
            <label for="name">Item Name:</label>
            <input type="text" id="name" name="name" required><br>

            <label for="category_id">Category:</label>
            <select id="category_id" name="category_id" required>
                <option value="">-- Select Category --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat['id']) ?>">
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select><br>

            <label for="unit">Unit of Measure:</label>
            <input type="text" id="unit" name="unit" placeholder="pcs, box, kg, etc."><br>

            <label for="pieces_per_box">Pieces per Box:</label>
            <input type="number" id="pieces_per_box" name="pieces_per_box" value="1" min="1"><br>

            <label for="reorder_level">Reorder Level:</label>
            <input type="number" id="reorder_level" name="reorder_level" value="0"><br>

            <button type="submit">Add Item</button>
        </form>
        <p style="text-align: center; margin-top: 20px;"><a href="dashboard.php">Back to Dashboard</a></p>
    </div>
</body>
</html>
