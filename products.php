<?php
require_once 'includes/auth_check.php';
require_once 'config/db.php';

$pageTitle = "Products";
$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_product'])) {
    $name = trim($_POST['name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $vendorId = (int)($_POST['vendor_id'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);
    $reorderLevel = (int)($_POST['reorder_level'] ?? 5);

    if ($name === "" || $price < 0 || $quantity < 0) {
        $error = "Please provide a valid product name, price, and quantity.";
    } else {
        $vendorParam = $vendorId > 0 ? $vendorId : null;
        $stmt = mysqli_prepare($conn, "INSERT INTO products (name, sku, vendor_id, price, quantity, reorder_level) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssidii", $name, $sku, $vendorParam, $price, $quantity, $reorderLevel);

        if (mysqli_stmt_execute($stmt)) {
            $success = "Product added successfully.";
        } else {
            $error = "Failed to add product.";
        }
        mysqli_stmt_close($stmt);
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_product'])) {
    $productId = (int)($_POST['product_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $vendorId = (int)($_POST['vendor_id'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);
    $reorderLevel = (int)($_POST['reorder_level'] ?? 5);

    if ($productId <= 0 || $name === "" || $price < 0 || $quantity < 0) {
        $error = "Invalid product details provided for update.";
    } else {
        $vendorParam = $vendorId > 0 ? $vendorId : null;
        $stmt = mysqli_prepare($conn, "UPDATE products SET name = ?, sku = ?, vendor_id = ?, price = ?, quantity = ?, reorder_level = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssidiii", $name, $sku, $vendorParam, $price, $quantity, $reorderLevel, $productId);

        if (mysqli_stmt_execute($stmt)) {
            $success = "Product updated successfully.";
        } else {
            $error = "Failed to update product.";
        }
        mysqli_stmt_close($stmt);
    }
}

if (isset($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    if ($deleteId > 0) {
        $stmt = mysqli_prepare($conn, "DELETE FROM products WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $deleteId);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Product deleted.";
        } else {
            $error = "Could not delete product (it may be referenced in sales or returns).";
        }
        mysqli_stmt_close($stmt);
    }
}

$vendors = [];
$vendorMap = [];
$vendorRes = mysqli_query($conn, "SELECT * FROM vendors ORDER BY id DESC");
if ($vendorRes) {
    while ($v = mysqli_fetch_assoc($vendorRes)) {
        $label = $v['company'] ?? $v['name'] ?? $v['vendor_name'] ?? ('Vendor #' . $v['id']);
        $v['display_name'] = $label;
        $vendors[] = $v;
        $vendorMap[(int)$v['id']] = $label;
    }
}

$products = [];
$prodRes = mysqli_query($conn, "SELECT * FROM products ORDER BY id DESC");
if ($prodRes) {
    while ($p = mysqli_fetch_assoc($prodRes)) {
        $vId = (int)($p['vendor_id'] ?? 0);
        $p['vendor_name'] = $vendorMap[$vId] ?? '-';
        $products[] = $p;
    }
}

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editProduct = null;
if ($editId > 0) {
    foreach ($products as $prod) {
        if ((int)$prod['id'] === $editId) {
            $editProduct = $prod;
            break;
        }
    }
}

include 'includes/header.php';
?>

<?php if ($error !== ""): ?>
    <div class="msg-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success !== ""): ?>
    <div class="msg-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<?php if ($editProduct): ?>
    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Edit Product #<?php echo (int)$editProduct['id']; ?></h2>
            <a href="products.php" class="btn btn-sm btn-outline">Cancel</a>
        </div>
        <form method="POST" action="products.php" class="form-grid">
            <input type="hidden" name="product_id" value="<?php echo (int)$editProduct['id']; ?>">

            <div class="form-group">
                <label for="edit_name">Product Name</label>
                <input type="text" id="edit_name" name="name" value="<?php echo htmlspecialchars($editProduct['name']); ?>" required>
            </div>

            <div class="form-group">
                <label for="edit_sku">SKU</label>
                <input type="text" id="edit_sku" name="sku" value="<?php echo htmlspecialchars($editProduct['sku'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="edit_vendor_id">Vendor</label>
                <select id="edit_vendor_id" name="vendor_id">
                    <option value="">Select Vendor</option>
                    <?php foreach ($vendors as $v): ?>
                        <option value="<?php echo (int)$v['id']; ?>" <?php echo ((int)$editProduct['vendor_id'] === (int)$v['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($v['display_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="edit_price">Unit Price</label>
                <input type="number" step="0.01" min="0" id="edit_price" name="price" value="<?php echo htmlspecialchars((string)$editProduct['price']); ?>" required>
            </div>

            <div class="form-group">
                <label for="edit_quantity">Quantity</label>
                <input type="number" min="0" id="edit_quantity" name="quantity" value="<?php echo (int)$editProduct['quantity']; ?>" required>
            </div>

            <div class="form-group">
                <label for="edit_reorder_level">Low Stock Alert At</label>
                <input type="number" min="0" id="edit_reorder_level" name="reorder_level" value="<?php echo (int)($editProduct['reorder_level'] ?? 5); ?>" required>
            </div>

            <div class="form-group">
                <button type="submit" name="update_product" class="btn btn-success">Update Product</button>
            </div>
        </form>
    </div>
<?php else: ?>
    <div class="panel">
        <h2 class="panel-title">Add New Product</h2>
        <form method="POST" action="products.php" class="form-grid">
            <div class="form-group">
                <label for="name">Product Name</label>
                <input type="text" id="name" name="name" required>
            </div>

            <div class="form-group">
                <label for="sku">SKU</label>
                <input type="text" id="sku" name="sku">
            </div>

            <div class="form-group">
                <label for="vendor_id">Vendor</label>
                <select id="vendor_id" name="vendor_id">
                    <option value="">Select Vendor</option>
                    <?php foreach ($vendors as $v): ?>
                        <option value="<?php echo (int)$v['id']; ?>"><?php echo htmlspecialchars($v['display_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="price">Unit Price</label>
                <input type="number" step="0.01" min="0" id="price" name="price" required>
            </div>

            <div class="form-group">
                <label for="quantity">Quantity</label>
                <input type="number" min="0" id="quantity" name="quantity" required>
            </div>

            <div class="form-group">
                <label for="reorder_level">Low Stock Alert At</label>
                <input type="number" min="0" id="reorder_level" name="reorder_level" value="5" required>
            </div>

            <div class="form-group">
                <button type="submit" name="add_product" class="btn">Add Product</button>
            </div>
        </form>
    </div>

    <div class="panel">
        <h2 class="panel-title">Products List</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>SKU</th>
                    <th>Product</th>
                    <th>Vendor</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($products) > 0): ?>
                    <?php foreach ($products as $p): ?>
                        <?php
                        $qty = (int)$p['quantity'];
                        $threshold = (int)($p['reorder_level'] ?? 5);
                        $isLow = $qty <= $threshold;
                        ?>
                        <tr>
                            <td>#<?php echo (int)$p['id']; ?></td>
                            <td><?php echo htmlspecialchars($p['sku'] ?: '-'); ?></td>
                            <td><?php echo htmlspecialchars($p['name']); ?></td>
                            <td><?php echo htmlspecialchars($p['vendor_name']); ?></td>
                            <td><?php echo number_format((float)$p['price'], 2); ?></td>
                            <td><?php echo $qty; ?></td>
                            <td>
                                <?php if ($isLow): ?>
                                    <span class="badge badge-low">Low Stock</span>
                                <?php else: ?>
                                    <span class="badge badge-ok">In Stock</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <a href="products.php?edit=<?php echo (int)$p['id']; ?>" class="btn btn-sm btn-outline" title="Edit Product" aria-label="Edit Product">
                                        &#9998;
                                    </a>
                                    <a href="products.php?delete=<?php echo (int)$p['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this product?');" title="Delete Product">
                                        Delete
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8">No products added yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>