<?php
session_start();
require_once "config.php";

// ✅ Allow only logged-in admin or editor
if (!isset($_SESSION['id']) || !in_array($_SESSION['role'], ['admin', 'editor'])) {
    header("Location: login.php");
    exit();
}

$post_id = $_GET['id'] ?? null;
if (!$post_id) {
    header("Location: dashboard.php");
    exit();
}

$title = $content = "";
$errors = [];

// ✅ Fetch post (no ownership check now)
$stmt = $conn->prepare("SELECT title, content FROM posts WHERE id = ?");
$stmt->bind_param("i", $post_id);
$stmt->execute();
$stmt->bind_result($title, $content);

if (!$stmt->fetch()) {
    $stmt->close();
    header("Location: dashboard.php");
    exit();
}
$stmt->close();

// ✅ Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = trim($_POST["title"]);
    $content = trim($_POST["content"]);

    if (empty($title) || empty($content)) {
        $errors[] = "Both title and content are required.";
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE posts SET title = ?, content = ? WHERE id = ?");
        $stmt->bind_param("ssi", $title, $content, $post_id);

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: dashboard.php");
            exit();
        } else {
            $errors[] = "Update failed.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Post</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container mt-5">
    <h2>Edit Post</h2>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $e) echo "<p>$e</p>"; ?>
        </div>
    <?php endif; ?>

    <form method="post">
        <div class="mb-3">
            <label>Title</label>
            <input type="text" name="title" class="form-control" required value="<?= htmlspecialchars($title) ?>">
        </div>
        <div class="mb-3">
            <label>Content</label>
            <textarea name="content" class="form-control" rows="6" required><?= htmlspecialchars($content) ?></textarea>
        </div>
        <button type="submit" class="btn btn-success">✅ Update</button>
        <a href="dashboard.php" class="btn btn-secondary">← Back</a>
    </form>
</div>
</body>
</html>
