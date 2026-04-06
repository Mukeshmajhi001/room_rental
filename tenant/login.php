<?php
require_once '../config.php';

if (isTenantLoggedIn()) redirect(BASE_URL . 'tenant/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM tenants WHERE username = ? AND status='active'");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $tenant = $stmt->get_result()->fetch_assoc();

        if ($tenant && password_verify($password, $tenant['password'])) {
            $_SESSION['tenant_id'] = $tenant['id'];
            $_SESSION['tenant_name'] = $tenant['full_name'];
            redirect(BASE_URL . 'tenant/dashboard.php');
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
    <title>Tenant Login | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>
<div class="login-page">
    <div class="login-card">
        <div class="login-logo">
            <div class="icon">🏡</div>
            <h1><?= SITE_NAME ?></h1>
            <p>Tenant Portal — Sign in to your account</p>
        </div>
        <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?= $error ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group mb-4">
                <label>Username</label>
                <input type="text" name="username" class="form-control" placeholder="Your username" value="<?= sanitize($_POST['username'] ?? '') ?>" required>
            </div>
            <div class="form-group mb-4">
                <label>Password</label>
                <input type="password" name="password" class="form-control" placeholder="Your password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px;">
                🔐 Sign In
            </button>
        </form>
        <div style="text-align:center;margin-top:24px;padding-top:20px;border-top:1px solid #e2e8f0;">
            <a href="<?= BASE_URL ?>admin/login.php" style="color:#64748b;font-size:13px;text-decoration:none;">
                Admin Login →
            </a>
        </div>
    </div>
</div>
</body>
</html>
