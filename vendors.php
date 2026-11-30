<?php
require_once 'includes/auth_check.php';
require_once 'config/db.php';

$pageTitle = "Vendors";
$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_vendor'])) {
    $company = trim($_POST['company'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($company === "" || $phone === "") {
        $error = "Please enter at least the company name and phone number.";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO vendors (company, phone, email, address) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssss", $company, $phone, $email, $address);

        if (mysqli_stmt_execute($stmt)) {
            $success = "Vendor added successfully.";
        } else {
            $error = "Failed to add vendor.";
        }
        mysqli_stmt_close($stmt);
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_vendor'])) {
    $vendorId = (int)($_POST['vendor_id'] ?? 0);
    $company = trim($_POST['company'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($vendorId <= 0 || $company === "" || $phone === "") {
        $error = "Invalid vendor details provided for update.";
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE vendors SET company = ?, phone = ?, email = ?, address = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssssi", $company, $phone, $email, $address, $vendorId);

        if (mysqli_stmt_execute($stmt)) {
            $success = "Vendor updated successfully.";
        } else {
            $error = "Failed to update vendor.";
        }
        mysqli_stmt_close($stmt);
    }
}

if (isset($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    if ($deleteId > 0) {
        $stmt = mysqli_prepare($conn, "DELETE FROM vendors WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $deleteId);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Vendor deleted.";
        } else {
            $error = "Could not delete vendor (it may be linked to products).";
        }
        mysqli_stmt_close($stmt);
    }
}

$vendors = [];
$vendorRes = mysqli_query($conn, "SELECT * FROM vendors ORDER BY id DESC");
if ($vendorRes) {
    while ($v = mysqli_fetch_assoc($vendorRes)) {
        $v['display_company'] = $v['company'] ?? $v['name'] ?? $v['vendor_name'] ?? '';
        $v['display_phone'] = $v['phone'] ?? $v['contact'] ?? '';
        $v['display_email'] = $v['email'] ?? '';
        $v['display_address'] = $v['address'] ?? '';
        $vendors[] = $v;
    }
}

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editVendor = null;
if ($editId > 0) {
    foreach ($vendors as $vd) {
        if ((int)$vd['id'] === $editId) {
            $editVendor = $vd;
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

<?php if ($editVendor): ?>
    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Edit Vendor #<?php echo (int)$editVendor['id']; ?></h2>
            <a href="vendors.php" class="btn btn-sm btn-outline">Cancel</a>
        </div>
        <form method="POST" action="vendors.php" class="form-grid">
            <input type="hidden" name="vendor_id" value="<?php echo (int)$editVendor['id']; ?>">

            <div class="form-group">
                <label for="edit_company">Company</label>
                <input type="text" id="edit_company" name="company" value="<?php echo htmlspecialchars($editVendor['display_company']); ?>" required>
            </div>

            <div class="form-group">
                <label for="edit_phone">Phone</label>
                <input type="text" id="edit_phone" name="phone" value="<?php echo htmlspecialchars($editVendor['display_phone']); ?>" required>
            </div>

            <div class="form-group">
                <label for="edit_email">Email</label>
                <input type="email" id="edit_email" name="email" value="<?php echo htmlspecialchars($editVendor['display_email']); ?>">
            </div>

            <div class="form-group">
                <label for="edit_address">Address</label>
                <input type="text" id="edit_address" name="address" value="<?php echo htmlspecialchars($editVendor['display_address']); ?>">
            </div>

            <div class="form-group">
                <button type="submit" name="update_vendor" class="btn btn-success">Update Vendor</button>
            </div>
        </form>
    </div>
<?php else: ?>
    <div class="panel">
        <h2 class="panel-title">Add New Vendor</h2>
        <form method="POST" action="vendors.php" class="form-grid">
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
                <button type="submit" name="add_vendor" class="btn">Add Vendor</button>
            </div>
        </form>
    </div>

    <div class="panel">
        <h2 class="panel-title">Vendors List</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Company</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Address</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($vendors) > 0): ?>
                    <?php foreach ($vendors as $v): ?>
                        <tr>
                            <td>#<?php echo (int)$v['id']; ?></td>
                            <td><?php echo htmlspecialchars($v['display_company'] ?: '-'); ?></td>
                            <td><?php echo htmlspecialchars($v['display_phone'] ?: '-'); ?></td>
                            <td><?php echo htmlspecialchars($v['display_email'] ?: '-'); ?></td>
                            <td><?php echo htmlspecialchars($v['display_address'] ?: '-'); ?></td>
                            <td>
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <a href="vendors.php?edit=<?php echo (int)$v['id']; ?>" class="btn btn-sm btn-outline" title="Edit Vendor" aria-label="Edit Vendor">
                                        &#9998;
                                    </a>
                                    <a href="vendors.php?delete=<?php echo (int)$v['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this vendor?');" title="Delete Vendor">
                                        Delete
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">No vendors added yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>