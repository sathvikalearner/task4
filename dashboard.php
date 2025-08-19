<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['id']) || !isset($_SESSION['role'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];
$role = $_SESSION['role'];

// Pagination
$limit = 5;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$start = ($page - 1) * $limit;

// Search
$search = $_GET['search'] ?? "";
$searchSql = $search ? "WHERE title LIKE ? OR content LIKE ?" : "";

// Query posts
$stmt = $conn->prepare($search ?
    "SELECT posts.*, users.username FROM posts 
     JOIN users ON posts.user_id = users.id 
     WHERE title LIKE ? OR content LIKE ? 
     ORDER BY posts.created_at DESC LIMIT ?, ?" :
    "SELECT posts.*, users.username FROM posts 
     JOIN users ON posts.user_id = users.id 
     ORDER BY posts.created_at DESC LIMIT ?, ?");

if ($search) {
    $searchTerm = "%$search%";
    $stmt->bind_param("ssii", $searchTerm, $searchTerm, $start, $limit);
} else {
    $stmt->bind_param("ii", $start, $limit);
}
$stmt->execute();
$result = $stmt->get_result();

// Total for pagination
$countQuery = $search ?
    "SELECT COUNT(*) FROM posts WHERE title LIKE ? OR content LIKE ?" :
    "SELECT COUNT(*) FROM posts";
$countStmt = $conn->prepare($countQuery);
if ($search) {
    $countStmt->bind_param("ss", $searchTerm, $searchTerm);
}
$countStmt->execute();
$countStmt->bind_result($total);
$countStmt->fetch();
$countStmt->close();
$totalPages = ceil($total / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Dashboard</title>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <style>
        body {
            background-color: #f5f6f8;
        }

        .dashboard-wrapper {
            max-width: 850px;
            margin: auto;
            padding-top: 30px;
        }

        /* Dark mode styles */
        body.dark-mode {
            background-color: #121212;
            color: #e0e0e0;
        }

        .dark-mode .card {
            background-color: #1e1e1e;
            border-color: #444;
            color: #e0e0e0;
        }

        .dark-mode h1,
        .dark-mode h2,
        .dark-mode h3,
        .dark-mode h4,
        .dark-mode h5,
        .dark-mode h6,
        .dark-mode p,
        .dark-mode .card-text,
        .dark-mode .text-muted,
        .dark-mode .page-link {
            color: #e0e0e0 !important;
        }

        .dark-mode .text-muted {
            color: #bbbbbb !important;
        }

        .dark-mode .form-control {
            background-color: #1e1e1e;
            color: #e0e0e0;
            border-color: #555;
        }

        .dark-mode .form-control::placeholder {
            color: #aaa;
        }

        .dark-mode .btn,
        .dark-mode .page-link {
            background-color: #333;
            color: #fff;
            border-color: #666;
        }

        .dark-mode .btn:hover,
        .dark-mode .page-link:hover {
            background-color: #444;
        }

        .mode-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 999;
        }
    </style>
</head>
<body>
<!-- 🌙 Dark Mode Toggle -->
<button class="btn btn-sm btn-dark mode-toggle" onclick="toggleMode()">🌙 Dark</button>

<div class="dashboard-wrapper">
    <div class="container">

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2>Welcome, <?= htmlspecialchars($username) ?> (<?= htmlspecialchars($role) ?>)</h2>
            <a href="logout.php" class="btn btn-danger">Logout</a>
        </div>

        <!-- Search -->
        <form method="get" class="input-group mb-3">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control" placeholder="Search posts...">
            <button class="btn btn-secondary" type="submit">Search</button>
        </form>

        <!-- Admin action -->
        <?php if ($role === 'admin'): ?>
            <a href="admin_users.php" class="btn btn-outline-dark mb-3">👥 Manage Users</a>
        <?php endif; ?>

        <!-- Create Post -->
        <?php if ($role === 'admin' || $role === 'editor'): ?>
            <a href="create.php" class="btn btn-success mb-3">➕ Create Post</a>
        <?php endif; ?>

        <!-- Posts -->
        <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="card mb-3 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title"><?= htmlspecialchars($row['title']) ?></h5>
                        <p class="card-text"><?= nl2br(htmlspecialchars($row['content'])) ?></p>
                        <small class="text-muted">By <?= htmlspecialchars($row['username']) ?> on <?= $row['created_at'] ?></small>
                        <div class="mt-2">
                            <a href="view.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-info">View</a>
                            <?php if ($role === 'admin' || $role === 'editor'): ?>
                                <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <?php endif; ?>
                            <?php if ($role === 'admin'): ?>
                                <a href="delete.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this post?')">Delete</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="alert alert-info">No posts found.</div>
        <?php endif; ?>

        <!-- Pagination -->
        <nav>
            <ul class="pagination justify-content-center mt-4">
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">← Prev</a>
                    </li>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $page == $i ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">Next →</a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>

    </div>
</div>

<!-- JS for dark mode -->
<script>
function toggleMode() {
    const body = document.body;
    const isDark = body.classList.toggle("dark-mode");
    localStorage.setItem("dark-mode", isDark ? "enabled" : "disabled");
    document.querySelector(".mode-toggle").innerText = isDark ? "☀️ Light" : "🌙 Dark";
}

window.onload = () => {
    const saved = localStorage.getItem("dark-mode");
    if (saved === "enabled") {
        document.body.classList.add("dark-mode");
        document.querySelector(".mode-toggle").innerText = "☀️ Light";
    }
};
</script>
</body>
</html>
