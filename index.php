<?php
require_once 'includes/auth_check.php';
require_once 'config/db.php';

$pageTitle = "Welcome, " . ($_SESSION['user_name'] ?? 'User') . "!";
$showThemeButton = true;

$prodRes = mysqli_query($conn, "SELECT COUNT(*) AS total FROM products");
$totalProducts = mysqli_fetch_assoc($prodRes)['total'] ?? 0;

$vendRes = mysqli_query($conn, "SELECT COUNT(*) AS total FROM vendors");
$totalVendors = mysqli_fetch_assoc($vendRes)['total'] ?? 0;

$stockRes = mysqli_query($conn, "SELECT COALESCE(SUM(quantity), 0) AS total FROM products");
$totalStock = mysqli_fetch_assoc($stockRes)['total'] ?? 0;

$todayRes = mysqli_query($conn, "SELECT COALESCE(SUM(total_amount), 0) AS total FROM sales WHERE DATE(sale_date) = CURDATE()");
$todaySales = mysqli_fetch_assoc($todayRes)['total'] ?? 0;

$lowRes = mysqli_query($conn, "SELECT id, name, sku, quantity, min_stock FROM products WHERE quantity <= min_stock ORDER BY quantity ASC");

include 'includes/header.php';
?>

<div class="panel">
    <h2 class="panel-title">Over View</h2>
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-value"><?php echo (int)$totalProducts; ?></div>
            <div class="stat-label">Total Products</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?php echo (int)$totalVendors; ?></div>
            <div class="stat-label">Total Vendors</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?php echo (int)$totalStock; ?></div>
            <div class="stat-label">Total Stock Units</div>
        </div>
        <div class="stat-card alert">
            <div class="stat-value"><?php echo number_format((float)$todaySales, 2); ?></div>
            <div class="stat-label">Today's Sales</div>
        </div>
    </div>
</div>

<div class="panel">
    <h2 class="panel-title">Low Stock Alerts</h2>
    <table>
        <thead>
            <tr>
                <th>SKU</th>
                <th>Product Name</th>
                <th>Current Stock</th>
                <th>Min Threshold</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($lowRes) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($lowRes)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['sku']); ?></td>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><?php echo (int)$row['quantity']; ?></td>
                        <td><?php echo (int)$row['min_stock']; ?></td>
                        <td>
                            <span class="badge badge-low">
                                <?php echo ((int)$row['quantity'] === 0) ? 'Out of Stock' : 'Low Stock'; ?>
                            </span>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5">All products are above minimum stock levels.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>