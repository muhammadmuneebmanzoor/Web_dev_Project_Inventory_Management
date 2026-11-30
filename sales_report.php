<?php
require_once 'includes/auth_check.php';
require_once 'config/db.php';

$fromDate = $_GET['from_date'] ?? '';
$toDate = $_GET['to_date'] ?? '';
$exportAll = isset($_GET['export']) && $_GET['export'] === 'all';

$sql = "
    SELECT s.*, p.name AS product_name, p.sku,
           COALESCE(r.returned_qty, 0) AS returned_qty,
           COALESCE(r.refund_amount, 0) AS refund_amount
    FROM sales s
    LEFT JOIN products p ON s.product_id = p.id
    LEFT JOIN (
        SELECT sale_id,
               SUM(returned_qty) AS returned_qty,
               SUM(refund_amount) AS refund_amount
        FROM returns_log
        GROUP BY sale_id
    ) r ON r.sale_id = s.id
    WHERE 1=1
";

$params = [];
$types = "";

if ($fromDate !== "") {
    $sql .= " AND DATE(s.sale_date) >= ?";
    $params[] = $fromDate;
    $types .= "s";
}

if ($toDate !== "") {
    $sql .= " AND DATE(s.sale_date) <= ?";
    $params[] = $toDate;
    $types .= "s";
}

$sql .= " ORDER BY s.sale_date DESC";

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$salesRes = mysqli_stmt_get_result($stmt);

$rows = [];
$totalRevenue = 0;
$totalRefunds = 0;
$totalNetRevenue = 0;

while ($r = mysqli_fetch_assoc($salesRes)) {
    $qtySold = (int)$r['quantity_sold'];
    $retQty = (int)$r['returned_qty'];
    $netQty = max(0, $qtySold - $retQty);
    $grossAmt = (float)$r['total_amount'];
    $refundAmt = (float)$r['refund_amount'];
    $netAmt = max(0, $grossAmt - $refundAmt);

    $r['net_qty'] = $netQty;
    $r['net_amount'] = $netAmt;

    $rows[] = $r;
    $totalRevenue += $grossAmt;
    $totalRefunds += $refundAmt;
    $totalNetRevenue += $netAmt;
}
mysqli_stmt_close($stmt);

if ($exportAll) {
    $filename = "mk_sales_report_" . date("Y-m-d") . ".csv";
    header("Content-Type: text/csv; charset=utf-8");
    header("Content-Disposition: attachment; filename=" . $filename);

    $out = fopen("php://output", "w");
    fputcsv($out, ["Sale ID", "Date & Time", "SKU", "Product", "Customer", "Phone", "Sold Qty", "Returned Qty", "Net Qty", "Unit Price", "Gross Total", "Refund Amount", "Net Total"]);

    foreach ($rows as $row) {
        fputcsv($out, [
            $row['id'],
            $row['sale_date'],
            $row['sku'] ?? 'N/A',
            $row['product_name'] ?? 'Deleted Product',
            $row['customer_name'],
            $row['customer_phone'],
            (int)$row['quantity_sold'],
            (int)$row['returned_qty'],
            (int)$row['net_qty'],
            number_format((float)$row['unit_price'], 2, '.', ''),
            number_format((float)$row['total_amount'], 2, '.', ''),
            number_format((float)$row['refund_amount'], 2, '.', ''),
            number_format((float)$row['net_amount'], 2, '.', '')
        ]);
    }

    fputcsv($out, ["", "", "", "", "", "", "", "", "", "Totals", number_format($totalRevenue, 2, '.', ''), number_format($totalRefunds, 2, '.', ''), number_format($totalNetRevenue, 2, '.', '')]);
    fclose($out);
    exit();
}

$pageTitle = "Sales Report";
$exportQuery = http_build_query([
    'from_date' => $fromDate,
    'to_date' => $toDate,
    'export' => 'all'
]);

include 'includes/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Filter Sales</h2>
        <a href="sales_report.php?<?php echo htmlspecialchars($exportQuery); ?>" class="btn btn-sm btn-success no-print">Download All Report</a>
    </div>
    <form method="GET" action="sales_report.php" class="form-grid">
        <div class="form-group">
            <break></break>
            <label for="from_date">From Date</label>
            <input type="date" id="from_date" name="from_date" value="<?php echo htmlspecialchars($fromDate); ?>">
        </div>
        <div class="form-group">
            <label for="to_date">To Date</label>
            <input type="date" id="to_date" name="to_date" value="<?php echo htmlspecialchars($toDate); ?>">
        </div>
        <div class="form-group">
            <button type="submit" class="btn">Filter</button>
        </div>
    </form>
    <p style="margin-top:16px; font-size:15px; font-weight:700; color:var(--text-heading);">
        Gross Sales: <?php echo number_format($totalRevenue, 2); ?>
        &nbsp;|&nbsp;
        Total Refunds: <?php echo number_format($totalRefunds, 2); ?>
        &nbsp;|&nbsp;
        Net Sales Total: <?php echo number_format($totalNetRevenue, 2); ?>
    </p>
</div>

<div class="panel">
    <h2 class="panel-title">Sales History</h2>
    <table>
        <thead>
            <tr>
                <th>Sale ID</th>
                <th>Date & Time</th>
                <th>Product</th>
                <th>Customer</th>
                <th>Phone</th>
                <th>Sold Qty</th>
                <th>Returned</th>
                <th>Net Qty</th>
                <th>Unit Price</th>
                <th>Refund</th>
                <th>Net Total</th>
                <th class="no-print">Receipt</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($rows) > 0): ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>#<?php echo (int)$row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['sale_date']); ?></td>
                        <td><?php echo htmlspecialchars($row['product_name'] ?? 'Deleted Product'); ?></td>
                        <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['customer_phone']); ?></td>
                        <td><?php echo (int)$row['quantity_sold']; ?></td>
                        <td>
                            <?php if ((int)$row['returned_qty'] > 0): ?>
                                <span class="badge badge-low">-<?php echo (int)$row['returned_qty']; ?></span>
                            <?php else: ?>
                                0
                            <?php endif; ?>
                        </td>
                        <td><strong><?php echo (int)$row['net_qty']; ?></strong></td>
                        <td><?php echo number_format((float)$row['unit_price'], 2); ?></td>
                        <td><?php echo (float)$row['refund_amount'] > 0 ? '-' . number_format((float)$row['refund_amount'], 2) : '0.00'; ?></td>
                        <td><strong><?php echo number_format((float)$row['net_amount'], 2); ?></strong></td>
                        <td class="no-print">
                            <a href="receipt.php?sale_id=<?php echo (int)$row['id']; ?>" class="btn btn-sm">Receipt</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="12">No sales records found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>