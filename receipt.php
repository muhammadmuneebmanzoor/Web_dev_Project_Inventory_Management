<?php
require_once 'includes/auth_check.php';
require_once 'config/db.php';

$pageTitle = "Sale Receipt";
$saleId = isset($_GET['sale_id']) ? (int)$_GET['sale_id'] : 0;

if ($saleId <= 0) {
    header("Location: sales_report.php");
    exit();
}

$stmt = mysqli_prepare($conn, "
    SELECT s.*, p.name AS product_name, p.sku
    FROM sales s
    LEFT JOIN products p ON s.product_id = p.id
    WHERE s.id = ?
");
mysqli_stmt_bind_param($stmt, "i", $saleId);
mysqli_stmt_execute($stmt);
$sale = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$sale) {
    header("Location: sales_report.php");
    exit();
}

include 'includes/header.php';
?>

<div class="panel">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
        <div>
            <h2 class="panel-title" style="margin-bottom:4px;">M&K Inventory Management System</h2>
            <div style="font-size:13px; color:#627c8a;">Sale Receipt #<?php echo (int)$sale['id']; ?> | Date: <?php echo htmlspecialchars($sale['sale_date']); ?></div>
        </div>
        <button type="button" class="btn no-print" onclick="window.print();">Print Receipt</button>
    </div>

    <p style="font-size:14px; margin-bottom:14px;">
        <strong>Customer Name:</strong> <?php echo htmlspecialchars($sale['customer_name']); ?> &nbsp;|&nbsp;
        <strong>Phone:</strong> <?php echo htmlspecialchars($sale['customer_phone']); ?>
    </p>

    <table>
        <thead>
            <tr>
                <th>SKU</th>
                <th>Product</th>
                <th>Qty Sold</th>
                <th>Unit Price</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><?php echo htmlspecialchars($sale['sku'] ?? 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($sale['product_name'] ?? 'Deleted Product'); ?></td>
                <td><?php echo (int)$sale['quantity_sold']; ?></td>
                <td><?php echo number_format((float)$sale['unit_price'], 2); ?></td>
                <td><strong><?php echo number_format((float)$sale['total_amount'], 2); ?></strong></td>
            </tr>
        </tbody>
    </table>

    <div class="no-print" style="margin-top:18px;">
        <a href="sales.php" class="btn btn-sm">New Sale</a>
        <a href="sales_report.php" class="btn btn-sm">View Sales Report</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>