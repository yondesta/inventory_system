<?php
require_once "../app/auth.php";
checkLogin();
require_once "../app/config.php";

$message = "";
$message_type = "";
$department_to_edit = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $department_id = isset($_POST['department_id']) ? intval($_POST['department_id']) : 0;
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);

    if ($name !== '') {
        try {
            if ($department_id > 0) {
                // UPDATE query
                $stmt = $pdo->prepare("UPDATE departments SET name = ?, description = ? WHERE id = ?");
                $stmt->execute([$name, $description, $department_id]);
                $message = "✅ Department updated successfully.";
                $message_type = "success";
            } else {
                // INSERT query
                $stmt = $pdo->prepare("INSERT INTO departments (name, description) VALUES (?, ?)");
                $stmt->execute([$name, $description]);
                $message = "✅ Department added successfully.";
                $message_type = "success";
            }
        } catch (PDOException $e) {
            $message = "❌ An error occurred: " . $e->getMessage();
            $message_type = "error";
        }
    } else {
        $message = "❌ Department name cannot be empty.";
        $message_type = "error";
    }
}

// Fetch department to edit if an ID is provided in the URL
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM departments WHERE id = ?");
        $stmt->execute([$id]);
        $department_to_edit = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$department_to_edit) {
            $message = "❌ Department not found.";
            $message_type = "error";
        }
    } catch (PDOException $e) {
        $message = "❌ Error fetching department details: " . $e->getMessage();
        $message_type = "error";
    }
}

// Delete Department
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
        $stmt->execute([$id]);
        $message = "✅ Department deleted successfully.";
        $message_type = "success";
    } catch (PDOException $e) {
        $message = "❌ An error occurred while deleting: " . $e->getMessage();
        $message_type = "error";
    }
}

// Fetch all departments
try {
    $departments = $pdo->query("SELECT * FROM departments ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching departments: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Departments</title>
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
        input[type="text"], textarea {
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
            return confirm("Are you sure you want to delete the department '" + name + "'?");
        }
    </script>
</head>
<body>
    <div class="container">
        <h2>Departments</h2>

        <?php if ($message): ?>
            <p class="message <?= htmlspecialchars($message_type) ?>">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>

        <div class="form-container">
            <h3><?= $department_to_edit ? 'Edit Department' : 'Add New Department' ?></h3>
            <form method="POST" action="departments.php">
                <?php if ($department_to_edit): ?>
                    <input type="hidden" name="department_id" value="<?= htmlspecialchars($department_to_edit['id']) ?>">
                <?php endif; ?>
                <label for="name">Name:</label>
                <input type="text" id="name" name="name" required value="<?= htmlspecialchars($department_to_edit['name'] ?? '') ?>"><br>
                <label for="description">Description:</label>
                <textarea id="description" name="description"><?= htmlspecialchars($department_to_edit['description'] ?? '') ?></textarea><br>
                <button type="submit"><?= $department_to_edit ? 'Update Department' : 'Add Department' ?></button>
                <?php if ($department_to_edit): ?>
                    <p style="text-align: center; margin-top: 10px;"><a href="departments.php">Cancel Edit</a></p>
                <?php endif; ?>
            </form>
        </div>

        <h3>Existing Departments</h3>
        <table border="1" cellpadding="5">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($departments as $d): ?>
                <tr>
                    <td><?= htmlspecialchars($d['name']) ?></td>
                    <td><?= htmlspecialchars($d['description']) ?></td>
                    <td>
                        <a href="?edit=<?= htmlspecialchars($d['id']) ?>" class="action-link">Edit</a>
                        <a href="?delete=<?= htmlspecialchars($d['id']) ?>"
                           onclick="return confirmDelete('<?= htmlspecialchars($d['name']) ?>')"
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
