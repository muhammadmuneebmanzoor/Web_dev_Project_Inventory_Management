<?php
require_once 'includes/auth_check.php';
require_once 'config/db.php';

$pageTitle = "Transactions";

$fromDate = $_GET['from_date'] ?? '';
$toDate = $_GET['to_date'] ?? '';

$sql = "SELECT * FROM transactions WHERE 1=1";
$params = [];
$types = "";

if ($fromDate !== "") {
    $sql .= " AND DATE(created_at) >= ?";
    $params[] = $fromDate;
    $types .= "s";
}

if ($toDate !== "") {
    $sql .= " AND DATE(created_at) <= ?";
    $params[] = $toDate;
    $types .= "s";
}

$sql .= " ORDER BY created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$txRes = mysqli_stmt_get_result($stmt);

$txRows = [];
$salesSum = 0;
$refundSum = 0;

while ($tx = mysqli_fetch_assoc($txRes)) {
    $txRows[] = $tx;
    if ($tx['type'] === 'return') {
        $refundSum += (float)$tx['amount'];
    } else {
        $salesSum += (float)$tx['amount'];
    }
}
mysqli_stmt_close($stmt);

$netTxSum = $salesSum - $refundSum;

include 'includes/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <h2 class="panel-title">Filter Transactions</h2>
        <button type="button" class="btn btn-sm btn-success no-print" onclick="window.print();">Download Transactions</button>
    </div>
    <form method="GET" action="transactions.php" class="form-grid">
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
        Sales Inflow: <?php echo number_format($salesSum, 2); ?>
        &nbsp;|&nbsp;
        Refunds Outflow: <?php echo number_format($refundSum, 2); ?>
        &nbsp;|&nbsp;
        Net Balance: <?php echo number_format($netTxSum, 2); ?>
    </p>
</div>

<div class="panel">
    <h2 class="panel-title">Transaction Log</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Sale Ref</th>
                <th>Customer Name</th>
                <th>Phone</th>
                <th>Type</th>
                <th>Amount / Refund</th>
                <th>Date & Time</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($txRows) > 0): ?>
                <?php foreach ($txRows as $tx): ?>
                    <tr>
                        <td>#<?php echo (int)$tx['id']; ?></td>
                        <td><?php echo $tx['sale_id'] ? '#' . (int)$tx['sale_id'] : '-'; ?></td>
                        <td><?php echo htmlspecialchars($tx['customer_name']); ?></td>
                        <td><?php echo htmlspecialchars($tx['customer_phone']); ?></td>
                        <td>
                            <?php if ($tx['type'] === 'return'): ?>
                                <span class="badge badge-low">Return Refund</span>
                            <?php else: ?>
                                <span class="badge badge-ok">Sale</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($tx['type'] === 'return'): ?>
                                <strong>Refund: -<?php echo number_format((float)$tx['amount'], 2); ?></strong>
                            <?php else: ?>
                                <strong><?php echo number_format((float)$tx['amount'], 2); ?></strong>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($tx['created_at']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7">No transactions recorded yet.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>