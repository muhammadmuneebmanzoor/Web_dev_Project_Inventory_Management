<?php
$pageTitle =$pageTitle ?? "Dashboard";
$showThemeButton =$showThemeButton ?? false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - M&K Inventory Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script>
        (function () {
            const savedTheme = localStorage.getItem("mk_theme") || "slate";
            document.documentElement.setAttribute("data-theme", savedTheme);
        })();
    </script>
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-area">
        <div class="topbar">
            <h1 class="page-heading"><?php echo htmlspecialchars($pageTitle); ?></h1>
            <div class="topbar-actions">
                <input type="text" id="globalSearch" class="search-box" placeholder="Search...">
                <?php if ($showThemeButton): ?>
                    <button type="button" id="themeToggleBtn" class="btn btn-sm btn-outline">Change Theme</button>
                <?php endif; ?>
            </div>
        </div>