<?php
session_start();
require_once 'config/db.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === "" || $email === "" || $password === "") {
        $error = "All fields are required.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $error = "Email is already registered.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $insert = mysqli_prepare($conn, "INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($insert, "sss", $name, $email, $hashed);

            if (mysqli_stmt_execute($insert)) {
                $success = "Account created successfully. You can sign in now.";
            } else {
                $error = "Something went wrong. Please try again.";
            }
            mysqli_stmt_close($insert);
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
    <title>Sign Up - M&K Inventory Management System</title>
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

            <h1 class="auth-heading">Create account</h1>
            <p class="auth-subtext">Already have an account? <a href="login.php">Sign in</a></p>

            <?php if ($error !== ""): ?>
                <div class="msg-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($success !== ""): ?>
                <div class="msg-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST" action="register.php" class="auth-form-stack">
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" placeholder="Muhammad Muneeb" required>
                </div>

                <div class="form-group">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" placeholder="example@gmail.com" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Create a password" required>
                </div>

                <button type="submit" class="btn auth-submit-btn">Sign up</button>
            </form>
        </div>
    </div>

    <div class="auth-showcase-side">
        <div class="auth-showcase-content">
            <div class="showcase-card">
                <h2 class="showcase-card-title">Set up your inventory workspace</h2>
                <p class="showcase-card-desc">
                    Organize supplier records, monitor stock thresholds, and record daily sales with automatic inventory deduction.
                </p>
                <span class="showcase-pill">M&K Inventory System</span>

                <div class="showcase-floating-stat">
                    <div>
                        <div class="showcase-stat-label">SE5-2 WEB Project</div>
                        <div class="showcase-stat-sub">M.Muneeb(65733)              Khawaja Ahmed(53035)</div>
                    </div>
                   
                </div>
            </div>

            <div class="showcase-bottom-text">
                <h3 class="showcase-bottom-title">Built for Daily Operations</h3>
                <p class="showcase-bottom-desc">
                    Keep your products, vendors, sales history, and customer returns accurate and ready whenever you need them.
                </p>
            </div>
        </div>
    </div>
</div>
</body>
</html>