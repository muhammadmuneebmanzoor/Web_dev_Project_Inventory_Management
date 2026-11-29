<?php
require_once 'includes/auth_check.php';
require_once 'config/db.php';

$fromDate = $_GET['from_date'] ?? '';
$toDate = $_GET['to_date'] ?? '';
$exportAll = isset($_GET['export']) && $_GET['export'] === 'all';

$sql = "
    SELECT s.*, p.name AS product_name, p.sku
    FROM sales s
    LEFT JOIN products p ON s.product_id = p.id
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
while ($r = mysqli_fetch_assoc($salesRes)) {
    $rows[] = $r;
    $totalRevenue += (float)$r['total_amount'];
}
mysqli_stmt_close($stmt);

if ($exportAll) {
    $filename = "mk_sales_report_" . date("Y-m-d") . ".csv";
    header("Content-Type: text/csv; charset=utf-8");
    header("Content-Disposition: attachment; filename=" . $filename);

    $out = fopen("php://output", "w");
    fputcsv($out, ["Sale ID", "Date & Time", "SKU", "Product", "Customer", "Phone", "Quantity", "Unit Price", "Total Amount"]);

    foreach ($rows as $row) {
        fputcsv($out, [
            $row['id'],
            $row['sale_date'],
            $row['sku'] ?? 'N/A',
            $row['product_name'] ?? 'Deleted Product',
            $row['customer_name'],
            $row['customer_phone'],
            (int)$row['quantity_sold'],
            number_format((float)$row['unit_price'], 2, '.', ''),
            number_format((float)$row['total_amount'], 2, '.', '')
        ]);
    }

    fputcsv($out, ["", "", "", "", "", "", "", "Total Revenue", number_format($totalRevenue, 2, '.', '')]);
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
        Filtered Sales Total: <?php echo number_format($totalRevenue, 2); ?>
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
                <th>Qty</th>
                <th>Unit Price</th>
                <th>Total</th>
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
                        <td><?php echo number_format((float)$row['unit_price'], 2); ?></td>
                        <td><?php echo number_format((float)$row['total_amount'], 2); ?></td>
                        <td class="no-print">
                            <a href="receipt.php?sale_id=<?php echo (int)$row['id']; ?>" class="btn btn-sm">Receipt</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="9">No sales records found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>