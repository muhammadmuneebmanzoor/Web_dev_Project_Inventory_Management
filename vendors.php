<?php
require_once 'includes/auth_check.php';
require_once 'config/db.php';

$pageTitle = "Vendors";
$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_vendor'])) {
    $vendorName = trim($_POST['vendor_name'] ?? '');
    $company = trim($_POST['company'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($vendorName === "" || $company === "" || $phone === "") {
        $error = "Vendor name, company, and phone are required.";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO vendors (vendor_name, company, phone, email, address) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssss", $vendorName, $company, $phone, $email, $address);

        if (mysqli_stmt_execute($stmt)) {
            $success = "Vendor added successfully.";
        } else {
            $error = "Failed to add vendor.";
        }
        mysqli_stmt_close($stmt);
    }
}

if (isset($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    if ($deleteId > 0) {
        $del = mysqli_prepare($conn, "DELETE FROM vendors WHERE id = ?");
        mysqli_stmt_bind_param($del, "i", $deleteId);
        if (mysqli_stmt_execute($del)) {
            $success = "Vendor deleted.";
        } else {
            $error = "Unable to delete vendor.";
        }
        mysqli_stmt_close($del);
    }
}

$vendorsRes = mysqli_query($conn, "SELECT * FROM vendors ORDER BY id DESC");

include 'includes/header.php';
?>

<?php if ($error !== ""): ?>
    <div class="msg-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success !== ""): ?>
    <div class="msg-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<div class="panel">
    <h2 class="panel-title">Add Vendor</h2>
    <form method="POST" action="vendors.php" class="form-grid">
        <div class="form-group">
            <label for="vendor_name">Vendor Name</label>
            <input type="text" id="vendor_name" name="vendor_name" required>
        </div>
        <div class="form-group">
            <label for="company">Company</label>
            <input type="text" id="company" name="company" required>
        </div>
        <div class="form-group">
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" required>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email">
        </div>
        <div class="form-group">
            <label for="address">Address</label>
            <input type="text" id="address" name="address">
        </div>
        <div class="form-group">
            <button type="submit" name="add_vendor" class="btn">Save Vendor</button>
        </div>
    </form>
</div>

<div class="panel">
    <h2 class="panel-title">Vendor List</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Vendor Name</th>
                <th>Company</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Address</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($vendorsRes) > 0): ?>
                <?php while ($v = mysqli_fetch_assoc($vendorsRes)): ?>
                    <tr>
                        <td><?php echo (int)$v['id']; ?></td>
                        <td><?php echo htmlspecialchars($v['vendor_name']); ?></td>
                        <td><?php echo htmlspecialchars($v['company']); ?></td>
                        <td><?php echo htmlspecialchars($v['phone']); ?></td>
                        <td><?php echo htmlspecialchars($v['email']); ?></td>
                        <td><?php echo htmlspecialchars($v['address']); ?></td>
                        <td>
                            <a href="vendors.php?delete=<?php echo (int)$v['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirmDelete('Delete this vendor?');">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7">No vendors found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>