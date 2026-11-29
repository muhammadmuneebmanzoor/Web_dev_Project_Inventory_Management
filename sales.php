<?php
require_once 'includes/auth_check.php';
require_once 'config/db.php';

$pageTitle = "Sales - Select Product";

$productsRes = mysqli_query($conn, "SELECT * FROM products ORDER BY name ASC");

include 'includes/header.php';
?>

<div class="panel">
    <h2 class="panel-title">Choose a Product to Sell</h2>
    <div class="products-grid">
        <?php if (mysqli_num_rows($productsRes) > 0): ?>
            <?php while ($p = mysqli_fetch_assoc($productsRes)): ?>
                <?php $qty = (int)$p['quantity']; ?>
                <div class="product-card">
                    <div>
                        <div style="font-size:12px; color:#627c8a; font-weight:600;"><?php echo htmlspecialchars($p['sku']); ?></div>
                        <div style="font-size:17px; font-weight:700; color:#234b5e; margin:4px 0;"><?php echo htmlspecialchars($p['name']); ?></div>
                        <div style="font-size:15px; font-weight:700; color:#1f6b58; margin-top:6px;">Price: <?php echo number_format((float)$p['price'], 2); ?></div>
                        <div style="font-size:13px; color:#627c8a; margin-top:4px;">Available Stock: <?php echo $qty; ?></div>
                    </div>

                    <div>
                        <?php if ($qty > 0): ?>
                            <a href="sell_product.php?id=<?php echo (int)$p['id']; ?>" class="btn btn-sm" style="width:100%; text-align:center;">Select & Sell</a>
                        <?php else: ?>
                            <span class="badge badge-low" style="display:block; text-align:center;">Out of Stock</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No products available. Add products first on the Products page.</p>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>