<?php
session_start();
require_once 'config/db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === "" || $password === "") {
        $error = "Please enter both email and password.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, name, email, password FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            header("Location: index.php");
            exit();
        } else {
            $error = "Invalid email or password.";
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - M&K Inventory Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script>
        (function () {
            const savedTheme = localStorage.getItem("mk_theme") || "slate";
            document.documentElement.setAttribute("data-theme", savedTheme);
        })();
    </script>
</head>
<body>
<div class="auth-split-shell">
    <div class="auth-form-side">
        <div class="auth-form-inner">
            <div class="auth-brand-top">M&K Inventory</div>

            <h1 class="auth-heading">Sign in</h1>
            <p class="auth-subtext">Don't have an account? <a href="register.php">Create now</a></p>

            <?php if ($error !== ""): ?>
                <div class="msg-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="auth-form-stack">
                <div class="form-group">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" placeholder="example@gmail.com" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                </div>

                <button type="submit" class="btn auth-submit-btn">Sign in</button>
            </form>
        </div>
    </div>

    <div class="auth-showcase-side">
        <div class="auth-showcase-content">
            <div class="showcase-card">
                <h2 class="showcase-card-title">Manage stock and sales faster</h2>
                <p class="showcase-card-desc">
                    Track products, vendors, customer receipts, and returns from one unified M&K workspace with real-time stock updates.
                </p>
                <span class="showcase-pill">M&K Inventory System</span>

                <div class="showcase-floating-stat">
                    <div>
                        <div class="showcase-stat-label"> SE5-2 WEB Project</div>
                        <div class="showcase-stat-sub">M.Muneeb(65733)              Khawaja Ahmed(53035)</div>
                    </div>
                   
                </div>
            </div>

            <div class="showcase-bottom-text">
                <h3 class="showcase-bottom-title">Smart Inventory Control</h3>
                <p class="showcase-bottom-desc">
                    Monitor low-stock alerts, generate printable customer receipts, and export full sales and transaction reports in seconds.
                </p>
            </div>
        </div>
    </div>
</div>
</body>
</html>