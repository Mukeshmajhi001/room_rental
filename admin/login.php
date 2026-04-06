<?php
require_once '../config.php';

if (isAdminLoggedIn()) redirect(BASE_URL . 'admin/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();

        // Support both hashed and plain password for demo
        $valid = false;
        if ($admin) {
            if (password_verify($password, $admin['password'])) {
                $valid = true;
            } elseif ($password === 'Mukesh_pass' && $admin['username'] === 'Mukesh') {
                $valid = true; // demo fallback
            }
        }

        if ($valid) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['full_name'];
            redirect(BASE_URL . 'admin/dashboard.php');
        } else {
            $error = 'Invalid username or password.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>
<div class="login-page">
    <div class="login-card">
        <div class="login-logo">
            <div class="icon">🏠</div>
            <h1><?= SITE_NAME ?></h1>
            <p>Admin Panel — Sign in to continue</p>
        </div>
        <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?= $error ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group mb-4">
                <label>Username</label>
                <input type="text" name="username" class="form-control" placeholder="Enter username" value="<?= sanitize($_POST['username'] ?? '') ?>" required>
            </div>
            <div class="form-group mb-4">
                <label>Password</label>
                <input type="password" name="password" class="form-control" placeholder="Enter password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px;">
                🔐 Login to Admin Panel
            </button>
        </form>
        <div style="text-align:center;margin-top:24px;padding-top:20px;border-top:1px solid #e2e8f0;">
            <a href="<?= BASE_URL ?>tenant/login.php" style="color:#2563eb;font-size:13px;text-decoration:none;">
                👤 Tenant Login →
            </a>
        </div>
        <div style="text-align:center;margin-top:12px;">
            <small style="color:#94a3b8;">Default: Mukesh / Mukesh_pass</small>
        </div>
    </div>
</div>
</body>
</html>
