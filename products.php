<?php
require_once 'includes/auth_check.php';
require_once 'config/db.php';

$pageTitle = "Products";
$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_product'])) {
    $name = trim($_POST['name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $vendorId = !empty($_POST['vendor_id']) ? (int)$_POST['vendor_id'] : null;
    $price = (float)($_POST['price'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);
    $minStock = (int)($_POST['min_stock'] ?? 5);

    if ($name === "" || $sku === "" || $price <= 0 || $quantity < 0) {
        $error = "Please enter valid product name, SKU, price, and quantity.";
    } else {
        $check = mysqli_prepare($conn, "SELECT id FROM products WHERE sku = ?");
        mysqli_stmt_bind_param($check, "s", $sku);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) > 0) {
            $error = "A product with this SKU already exists.";
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO products (vendor_id, name, sku, price, quantity, min_stock) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "issdii", $vendorId, $name, $sku, $price, $quantity, $minStock);

            if (mysqli_stmt_execute($stmt)) {
                $success = "Product added successfully.";
            } else {
                $error = "Failed to add product.";
            }
            mysqli_stmt_close($stmt);
        }
        mysqli_stmt_close($check);
    }
}

if (isset($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    if ($deleteId > 0) {
        $del = mysqli_prepare($conn, "DELETE FROM products WHERE id = ?");
        mysqli_stmt_bind_param($del, "i", $deleteId);
        if (mysqli_stmt_execute($del)) {
            $success = "Product deleted.";
        } else {
            $error = "Unable to delete product.";
        }
        mysqli_stmt_close($del);
    }
}

$vendorsList = mysqli_query($conn, "SELECT id, vendor_name, company FROM vendors ORDER BY vendor_name ASC");

$productsQuery = "
    SELECT p.*, v.vendor_name, v.company
    FROM products p
    LEFT JOIN vendors v ON p.vendor_id = v.id
    ORDER BY p.id DESC
";
$productsRes = mysqli_query($conn, $productsQuery);

include 'includes/header.php';
?>

<?php if ($error !== ""): ?>
    <div class="msg-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success !== ""): ?>
    <div class="msg-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<div class="panel">
    <h2 class="panel-title">Add Product</h2>
    <form method="POST" action="products.php" class="form-grid">
        <div class="form-group">
            <label for="name">Product Name</label>
            <input type="text" id="name" name="name" required>
        </div>
        <div class="form-group">
            <label for="sku">SKU / Code</label>
            <input type="text" id="sku" name="sku" required>
        </div>
        <div class="form-group">
            <label for="vendor_id">Vendor</label>
            <select id="vendor_id" name="vendor_id">
                <option value="">Select Vendor</option>
                <?php while ($v = mysqli_fetch_assoc($vendorsList)): ?>
                    <option value="<?php echo (int)$v['id']; ?>">
                        <?php echo htmlspecialchars($v['vendor_name'] . " (" . $v['company'] . ")"); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="price">Unit Price</label>
            <input type="number" step="0.01" min="0.01" id="price" name="price" required>
        </div>
        <div class="form-group">
            <label for="quantity">Quantity</label>
            <input type="number" min="0" id="quantity" name="quantity" required>
        </div>
        <div class="form-group">
            <label for="min_stock">Low Stock Alert At</label>
            <input type="number" min="0" id="min_stock" name="min_stock" value="5" required>
        </div>
        <div class="form-group">
            <button type="submit" name="add_product" class="btn">Add Product</button>
        </div>
    </form>
</div>

<div class="panel">
    <h2 class="panel-title">Product List</h2>
    <table>
        <thead>
            <tr>
                <th>SKU</th>
                <th>Product Name</th>
                <th>Vendor</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($productsRes) > 0): ?>
                <?php while ($p = mysqli_fetch_assoc($productsRes)): ?>
                    <?php $isLow = ((int)$p['quantity'] <= (int)$p['min_stock']); ?>
                    <tr>
                        <td><?php echo htmlspecialchars($p['sku']); ?></td>
                        <td><?php echo htmlspecialchars($p['name']); ?></td>
                        <td><?php echo htmlspecialchars($p['vendor_name'] ?? 'N/A'); ?></td>
                        <td><?php echo number_format((float)$p['price'], 2); ?></td>
                        <td><?php echo (int)$p['quantity']; ?></td>
                        <td>
                            <?php if ((int)$p['quantity'] === 0): ?>
                                <span class="badge badge-low">Out of Stock</span>
                            <?php elseif ($isLow): ?>
                                <span class="badge badge-low">Low Stock</span>
                            <?php else: ?>
                                <span class="badge badge-ok">In Stock</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="products.php?delete=<?php echo (int)$p['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirmDelete('Delete this product?');">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7">No products added yet.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>