<?php
require_once 'includes/auth_check.php';
require_once 'config/db.php';

$pageTitle = "Sell Product";
$error = "";

$productId = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['product_id'] ?? 0);

if ($productId <= 0) {
    header("Location: sales.php");
    exit();
}

$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $productId);
mysqli_stmt_execute($stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$product) {
    header("Location: sales.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $customerName = trim($_POST['customer_name'] ?? '');
    $customerPhone = trim($_POST['customer_phone'] ?? '');
    $sellQty = (int)($_POST['quantity'] ?? 0);
    $unitPrice = (float)$product['price'];
    $availableStock = (int)$product['quantity'];

    if ($customerName === "" || $customerPhone === "" || $sellQty <= 0) {
        $error = "Customer name, phone number, and a valid quantity are required.";
    } elseif ($sellQty > $availableStock) {
        $error = "Requested quantity exceeds available stock.";
    } else {
        $totalAmount = round($unitPrice * $sellQty, 2);

        mysqli_begin_transaction($conn);

        try {
            $updateStock = mysqli_prepare($conn, "UPDATE products SET quantity = quantity - ? WHERE id = ? AND quantity >= ?");
            mysqli_stmt_bind_param($updateStock, "iii", $sellQty, $productId, $sellQty);
            mysqli_stmt_execute($updateStock);

            if (mysqli_stmt_affected_rows($updateStock) === 0) {
                throw new Exception("Stock update failed.");
            }
            mysqli_stmt_close($updateStock);

            $insertSale = mysqli_prepare($conn, "INSERT INTO sales (product_id, customer_name, customer_phone, quantity_sold, unit_price, total_amount) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($insertSale, "issidd", $productId, $customerName, $customerPhone, $sellQty, $unitPrice, $totalAmount);
            mysqli_stmt_execute($insertSale);
            $saleId = mysqli_insert_id($conn);
            mysqli_stmt_close($insertSale);

            $txType = "sale";
            $insertTx = mysqli_prepare($conn, "INSERT INTO transactions (sale_id, customer_name, customer_phone, amount, type) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($insertTx, "issds", $saleId, $customerName, $customerPhone, $totalAmount, $txType);
            mysqli_stmt_execute($insertTx);
            mysqli_stmt_close($insertTx);

            mysqli_commit($conn);

            header("Location: receipt.php?sale_id=" . $saleId);
            exit();
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = "Could not complete sale. Please try again.";
        }
    }
}

include 'includes/header.php';
?>

<?php if ($error !== ""): ?>
    <div class="msg-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="panel">
    <h2 class="panel-title">Checkout: <?php echo htmlspecialchars($product['name']); ?></h2>
    <p style="font-size:14px; color:#627c8a; margin-bottom:16px;">
        SKU: <strong><?php echo htmlspecialchars($product['sku']); ?></strong> |
        Available Stock: <strong><?php echo (int)$product['quantity']; ?></strong>
    </p>

    <form method="POST" action="sell_product.php?id=<?php echo (int)$product['id']; ?>" class="form-grid">
        <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
        <input type="hidden" id="maxStock" value="<?php echo (int)$product['quantity']; ?>">

        <div class="form-group">
            <label for="customer_name">Customer Name</label>
            <input type="text" id="customer_name" name="customer_name" required>
        </div>

        <div class="form-group">
            <label for="customer_phone">Customer Phone</label>
            <input type="text" id="customer_phone" name="customer_phone" required>
        </div>

        <div class="form-group">
            <label for="unitPrice">Unit Price</label>
            <input type="text" id="unitPrice" value="<?php echo number_format((float)$product['price'], 2, '.', ''); ?>" readonly>
        </div>

        <div class="form-group">
            <label for="sellQty">Quantity to Sell</label>
            <input type="number" id="sellQty" name="quantity" min="1" max="<?php echo (int)$product['quantity']; ?>" required>
        </div>

        <div class="form-group">
            <label for="totalAmount">Total Amount</label>
            <input type="text" id="totalAmount" value="0.00" readonly>
        </div>

        <div class="form-group">
            <button type="submit" class="btn">Complete Sale</button>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>