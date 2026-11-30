<?php
require_once 'includes/auth_check.php';
require_once 'config/db.php';

$pageTitle = "Manage Returns";
$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['process_return'])) {
    $saleId = (int)($_POST['sale_id'] ?? 0);
    $returnQty = (int)($_POST['return_qty'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');

    if ($saleId <= 0 || $returnQty <= 0) {$error = "Please select a valid sale and enter a return quantity.";
    } else {
        $saleStmt = mysqli_prepare($conn, "SELECT * FROM sales WHERE id = ?");
        mysqli_stmt_bind_param($saleStmt, "i", $saleId);
        mysqli_stmt_execute($saleStmt);
        $sale = mysqli_fetch_assoc(mysqli_stmt_get_result($saleStmt));
        mysqli_stmt_close($saleStmt);

        if (!$sale) {$error = "Sale record not found.";
        } else {
            $retSumStmt = mysqli_prepare($conn, "SELECT COALESCE(SUM(returned_qty), 0) AS total_ret FROM returns_log WHERE sale_id = ?");
            mysqli_stmt_bind_param($retSumStmt, "i", $saleId);
            mysqli_stmt_execute($retSumStmt);
            $alreadyReturned = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($retSumStmt))['total_ret'] ?? 0);
            mysqli_stmt_close($retSumStmt);

            $maxReturnable = max(0, (int)$sale['quantity_sold'] -$alreadyReturned);

            if ($returnQty > $maxReturnable) {$error = "Cannot return more than remaining sold quantity (" . $maxReturnable . ").";
            } else {
                $refundAmount = round((float)$sale['unit_price'] *$returnQty, 2);
                $productId = (int)$sale['product_id'];

                mysqli_begin_transaction($conn);

                try {
                    if ($productId > 0) {
                        $addStock = mysqli_prepare($conn, "UPDATE products SET quantity = quantity + ? WHERE id = ?");
                        mysqli_stmt_bind_param($addStock, "ii", $returnQty,$productId);
                        mysqli_stmt_execute($addStock);
                        mysqli_stmt_close($addStock);
                    }

                    $insRet = mysqli_prepare($conn, "INSERT INTO returns_log (sale_id, product_id, returned_qty, refund_amount, reason) VALUES (?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($insRet, "iiids", $saleId, $productId,$returnQty, $refundAmount,$reason);
                    mysqli_stmt_execute($insRet);
                    mysqli_stmt_close($insRet);

                    $txType = "return";
                    $insTx = mysqli_prepare($conn, "INSERT INTO transactions (sale_id, customer_name, customer_phone, amount, type) VALUES (?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($insTx, "issds", $saleId, $sale['customer_name'],$sale['customer_phone'], $refundAmount,$txType);
                    mysqli_stmt_execute($insTx);
                    mysqli_stmt_close($insTx);

                    mysqli_commit($conn);$success = "Return processed (" . $returnQty . " returned, Refund: " . number_format($refundAmount, 2) . "). Stock restored and refund logged.";
                } catch (Exception $e) {
                    mysqli_rollback($conn);$error = "Failed to process return.";
                }
            }
        }
    }
}

$salesOptions = mysqli_query($conn, "
    SELECT s.id, s.customer_name, s.customer_phone, s.quantity_sold, p.name AS product_name,
           COALESCE(r.total_returned, 0) AS total_returned
    FROM sales s
    LEFT JOIN products p ON s.product_id = p.id
    LEFT JOIN (
        SELECT sale_id, SUM(returned_qty) AS total_returned
        FROM returns_log
        GROUP BY sale_id
    ) r ON r.sale_id = s.id
    ORDER BY s.id DESC
");

$returnsList = mysqli_query($conn, "
    SELECT r.*, p.name AS product_name, s.customer_name, s.customer_phone
    FROM returns_log r
    LEFT JOIN products p ON r.product_id = p.id
    LEFT JOIN sales s ON r.sale_id = s.id
    ORDER BY r.return_date DESC
");

include 'includes/header.php';
?>

<?php if ($error !== ""): ?>
    <div class="msg-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success !== ""): ?>
    <div class="msg-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<div class="panel">
    <h2 class="panel-title">Process Product Return</h2>
    <form method="POST" action="returns.php" class="form-grid">
        <div class="form-group">
            <label for="sale_id">Select Sale</label>
            <select id="sale_id" name="sale_id" required>
                <option value="">Choose Sale</option>
                <?php while ($so = mysqli_fetch_assoc($salesOptions)): ?>
                    <?php $remainingQty = max(0, (int)$so['quantity_sold'] - (int)$so['total_returned']); ?>
                    <option value="<?php echo (int)$so['id']; ?>">
                        #<?php echo (int)$so['id']; ?> - <?php echo htmlspecialchars($so['product_name'] ?? 'Item'); ?> (<?php echo htmlspecialchars($so['customer_name']); ?>, Sold: <?php echo (int)$so['quantity_sold']; ?>, Returnable: <?php echo$remainingQty; ?>)
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="return_qty">Return Quantity</label>
            <input type="number" id="return_qty" name="return_qty" min="1" required>
        </div>

        <div class="form-group">
            <label for="reason">Reason</label>
            <input type="text" id="reason" name="reason">
        </div>

        <div class="form-group">
            <button type="submit" name="process_return" class="btn">Submit Return</button>
        </div>
    </form>
</div>

<div class="panel">
    <h2 class="panel-title">Returns History</h2>
    <table>
        <thead>
            <tr>
                <th>Return ID</th>
                <th>Sale ID</th>
                <th>Product</th>
                <th>Customer</th>
                <th>Returned Qty</th>
                <th>Refund Amount</th>
                <th>Reason</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($returnsList) > 0): ?>
                <?php while ($rt = mysqli_fetch_assoc($returnsList)): ?>
                    <tr>
                        <td>#<?php echo (int)$rt['id']; ?></td>
                        <td>#<?php echo (int)$rt['sale_id']; ?></td>
                        <td><?php echo htmlspecialchars($rt['product_name'] ?? 'Item'); ?></td>
                        <td><?php echo htmlspecialchars($rt['customer_name'] ?? 'N/A'); ?></td>
                        <td><?php echo (int)$rt['returned_qty']; ?></td>
                        <td><?php echo number_format((float)$rt['refund_amount'], 2); ?></td>
                        <td><?php echo htmlspecialchars($rt['reason']); ?></td>
                        <td><?php echo htmlspecialchars($rt['return_date']); ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8">No returns recorded yet.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>