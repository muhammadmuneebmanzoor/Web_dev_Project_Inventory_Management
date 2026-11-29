<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$userName = $_SESSION['user_name'] ?? 'User';
$userEmail = $_SESSION['user_email'] ?? '';
$initial = strtoupper(substr($userName, 0, 1));
?>
<aside class="sidebar">
    <div>
        <div class="brand-box">
            <div class="brand-title">M&K Inventory</div>
            <div class="brand-sub">Management System</div>
        </div>

        <div class="user-box">
            <div class="avatar-circle"><?php echo htmlspecialchars($initial); ?></div>
            <div class="user-name"><?php echo htmlspecialchars($userName); ?></div>
            <div class="user-email"><?php echo htmlspecialchars($userEmail); ?></div>
        </div>

        <ul class="nav-list">
            <li><a href="index.php" class="nav-link <?php echo ($currentPage == 'index.php') ? 'active' : ''; ?>">Dashboard</a></li>
            <li><a href="products.php" class="nav-link <?php echo ($currentPage == 'products.php') ? 'active' : ''; ?>">Products</a></li>
            <li><a href="vendors.php" class="nav-link <?php echo ($currentPage == 'vendors.php') ? 'active' : ''; ?>">Vendors</a></li>
            <li><a href="sales.php" class="nav-link <?php echo ($currentPage == 'sales.php' || $currentPage == 'sell_product.php') ? 'active' : ''; ?>">Sales</a></li>
            <li><a href="sales_report.php" class="nav-link <?php echo ($currentPage == 'sales_report.php' || $currentPage == 'receipt.php') ? 'active' : ''; ?>">Sales Report</a></li>
            <li><a href="transactions.php" class="nav-link <?php echo ($currentPage == 'transactions.php') ? 'active' : ''; ?>">Transactions</a></li>
            <li><a href="returns.php" class="nav-link <?php echo ($currentPage == 'returns.php') ? 'active' : ''; ?>">Manage Returns</a></li>
        </ul>
    </div>

    <a href="logout.php" class="logout-link">Logout</a>
</aside>