<?php
require_once "../app/auth.php";
checkLogin();
require_once "../app/config.php";

$message = "";
$message_type = "";
$supplier_to_edit = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Determine if we're adding or updating
    $supplier_id = isset($_POST['supplier_id']) ? intval($_POST['supplier_id']) : 0;
    $name = trim($_POST['name']);
    $contact_person = trim($_POST['contact_person']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);

    if ($name) {
        try {
            if ($supplier_id > 0) {
                // UPDATE query
                $stmt = $pdo->prepare("UPDATE suppliers SET name = ?, contact_person = ?, phone = ?, email = ?, address = ? WHERE id = ?");
                $stmt->execute([$name, $contact_person, $phone, $email, $address, $supplier_id]);
                $message = "✅ Supplier updated successfully.";
                $message_type = "success";
            } else {
                // INSERT query
                $stmt = $pdo->prepare("INSERT INTO suppliers (name, contact_person, phone, email, address) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $contact_person, $phone, $email, $address]);
                $message = "✅ Supplier added successfully.";
                $message_type = "success";
            }
        } catch (PDOException $e) {
            $message = "❌ An error occurred: " . $e->getMessage();
            $message_type = "error";
        }
    } else {
        $message = "❌ Supplier name is required.";
        $message_type = "error";
    }
}

// Fetch supplier to edit if an ID is provided in the URL
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM suppliers WHERE id = ?");
        $stmt->execute([$id]);
        $supplier_to_edit = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$supplier_to_edit) {
            $message = "❌ Supplier not found.";
            $message_type = "error";
        }
    } catch (PDOException $e) {
        $message = "❌ Error fetching supplier details: " . $e->getMessage();
        $message_type = "error";
    }
}

// Delete Supplier
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM suppliers WHERE id = ?");
        $stmt->execute([$id]);
        $message = "✅ Supplier deleted successfully.";
        $message_type = "success";
    } catch (PDOException $e) {
        $message = "❌ An error occurred while deleting: " . $e->getMessage();
        $message_type = "error";
    }
}

// Fetch all suppliers
try {
    $suppliers = $pdo->query("SELECT * FROM suppliers ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching suppliers: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Suppliers</title>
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
    input[type="text"], input[type="email"], textarea {
        width: 100%;
        padding: 10px;
        margin-bottom: 15px;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-sizing: border-box;
    }
    button[type="submit"] {
        background-color: #007bff;
        color: #fff;
        padding: 12px 20px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 1em;
    }
    button[type="submit"]:hover {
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
        color: #007bff;
        text-decoration: none;
        margin-right: 10px;
    }
    .action-link:hover {
        text-decoration: underline;
    }
    .delete-link {
        color: #dc3545;
        text-decoration: none;
    }
    .delete-link:hover {
        text-decoration: underline;
    }
</style>
<script>
    function confirmDelete(name) {
        return confirm("Are you sure you want to delete the supplier '" + name + "'?");
    }
</script>
</head>
<body>
    <div class="container">
        <h2>Suppliers</h2>

        <?php if ($message): ?>
            <p class="message <?= htmlspecialchars($message_type) ?>">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>

        <div class="form-container">
            <h3><?= $supplier_to_edit ? 'Edit Supplier' : 'Add New Supplier' ?></h3>
            <form method="POST" action="suppliers.php">
                <?php if ($supplier_to_edit): ?>
                    <input type="hidden" name="supplier_id" value="<?= htmlspecialchars($supplier_to_edit['id']) ?>">
                <?php endif; ?>
                <label for="name">Name:</label>
                <input type="text" id="name" name="name" required value="<?= htmlspecialchars($supplier_to_edit['name'] ?? '') ?>"><br>
                <label for="contact_person">Contact Person:</label>
                <input type="text" id="contact_person" name="contact_person" value="<?= htmlspecialchars($supplier_to_edit['contact_person'] ?? '') ?>"><br>
                <label for="phone">Phone:</label>
                <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($supplier_to_edit['phone'] ?? '') ?>"><br>
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($supplier_to_edit['email'] ?? '') ?>"><br>
                <label for="address">Address:</label>
                <textarea id="address" name="address"><?= htmlspecialchars($supplier_to_edit['address'] ?? '') ?></textarea><br>
                <button type="submit"><?= $supplier_to_edit ? 'Update Supplier' : 'Add Supplier' ?></button>
                <?php if ($supplier_to_edit): ?>
                    <p style="text-align: center; margin-top: 10px;"><a href="suppliers.php">Cancel Edit</a></p>
                <?php endif; ?>
            </form>
        </div>

        <h3>Existing Suppliers</h3>
        <table border="1" cellpadding="5">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Contact</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Address</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($suppliers as $s): ?>
                <tr>
                    <td><?= htmlspecialchars($s['name']) ?></td>
                    <td><?= htmlspecialchars($s['contact_person']) ?></td>
                    <td><?= htmlspecialchars($s['phone']) ?></td>
                    <td><?= htmlspecialchars($s['email']) ?></td>
                    <td><?= htmlspecialchars($s['address']) ?></td>
                    <td>
                        <a href="?edit=<?= htmlspecialchars($s['id']) ?>" class="action-link">Edit</a>
                        <a href="?delete=<?= htmlspecialchars($s['id']) ?>"
                           onclick="return confirmDelete('<?= htmlspecialchars($s['name']) ?>')"
                           class="delete-link">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <p style="text-align: center; margin-top: 20px;"><a href="dashboard.php">Back to Dashboard</a></p>
    </div>
</body>
</html>
