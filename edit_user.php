<?php
session_start();
require_once "config.php";

// Only admin allowed
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo "<div style='padding:20px; font-family:sans-serif; color:red;'>Access Denied. Admins only.</div>";
    exit();
}

$id = $_GET['id'] ?? null;
$new_role = $_POST['role'] ?? null;
$success = $error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && $id) {
    $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
    $stmt->bind_param("si", $new_role, $id);
    if ($stmt->execute()) {
        $success = "Role updated successfully.";
    } else {
        $error = "Failed to update role.";
    }
    $stmt->close();
}

$stmt = $conn->prepare("SELECT id, username, role FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit User Role</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <div class="card p-4 shadow" style="max-width: 500px; margin:auto;">
        <h3 class="mb-3 text-center">Edit Role: <?= htmlspecialchars($user['username']) ?></h3>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php elseif ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label>Role</label>
                <select name="role" class="form-select" required>
                    <option value="viewer" <?= $user['role'] == 'viewer' ? 'selected' : '' ?>>Viewer</option>
                    <option value="editor" <?= $user['role'] == 'editor' ? 'selected' : '' ?>>Editor</option>
                    <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>
            <div class="text-center">
                <button class="btn btn-success w-50">Update Role</button>
            </div>
        </form>

        <div class="text-center mt-3">
            <a href="admin_users.php" class="btn btn-secondary">← Back to Users</a>
        </div>
    </div>
</div>
</body>
</html>
