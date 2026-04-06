<?php
require_once '../config.php';
requireTenant();
$db = getDB();
$tenant_id = $_SESSION['tenant_id'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $phone = sanitize($_POST['phone']);
        $email = sanitize($_POST['email']);
        $address = sanitize($_POST['address']);

        $profile_image = '';
        if (!empty($_FILES['profile_image']['name'])) {
            $up = uploadFile($_FILES['profile_image'], 'tenants');
            if ($up) $profile_image = $up;
        }

        if ($profile_image) {
            $stmt = $db->prepare("UPDATE tenants SET phone=?, email=?, address=?, profile_image=? WHERE id=?");
            $stmt->bind_param("ssssi", $phone, $email, $address, $profile_image, $tenant_id);
        } else {
            $stmt = $db->prepare("UPDATE tenants SET phone=?, email=?, address=? WHERE id=?");
            $stmt->bind_param("sssi", $phone, $email, $address, $tenant_id);
        }
        if ($stmt->execute()) $message = '<div class="alert alert-success">✅ Profile updated!</div>';
    }

    if ($action === 'change_password') {
        $current = $_POST['current_password'];
        $new_pass = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];

        $tenant_data = $db->query("SELECT password FROM tenants WHERE id=$tenant_id")->fetch_assoc();
        if (!password_verify($current, $tenant_data['password'])) {
            $message = '<div class="alert alert-error">❌ Current password is incorrect.</div>';
        } elseif ($new_pass !== $confirm) {
            $message = '<div class="alert alert-error">❌ New passwords do not match.</div>';
        } elseif (strlen($new_pass) < 6) {
            $message = '<div class="alert alert-error">❌ Password must be at least 6 characters.</div>';
        } else {
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            $db->query("UPDATE tenants SET password='$hashed' WHERE id=$tenant_id");
            $message = '<div class="alert alert-success">✅ Password changed successfully!</div>';
        }
    }
}

$tenant = $db->query("SELECT t.*, r.room_number, r.monthly_rent, r.room_type FROM tenants t LEFT JOIN rooms r ON t.room_id=r.id WHERE t.id=$tenant_id")->fetch_assoc();
$landlord = $db->query("SELECT * FROM landlord LIMIT 1")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <style>
        body { background: #f1f5f9; }
        .tenant-nav { background: linear-gradient(135deg, #1e293b, #0f172a); padding: 0 28px; display: flex; align-items: center; justify-content: space-between; height: 64px; position: sticky; top: 0; z-index: 100; }
        .tenant-nav .logo { color: white; font-weight: 800; font-size: 18px; display:flex; align-items:center; gap:10px; }
        .tenant-nav a { color: #94a3b8; text-decoration: none; padding: 8px 14px; border-radius: 8px; font-size: 13px; font-weight: 500; transition: all 0.2s; }
        .tenant-nav a:hover { background: rgba(255,255,255,0.1); color: white; }
        .tenant-nav a.active { background: rgba(37,99,235,0.3); color: #93c5fd; }
        .tenant-page { max-width: 900px; margin: 0 auto; padding: 28px 20px; }
    </style>
</head>
<body>
<nav class="tenant-nav">
    <div class="logo">🏠 <span><?= SITE_NAME ?></span></div>
    <div style="display:flex;gap:8px;">
        <a href="dashboard.php">🏠 Dashboard</a>
        <a href="payments.php">💰 Payments</a>
        <a href="bills.php">⚡ Bills</a>
        <a href="profile.php" class="active">👤 Profile</a>
        <a href="logout.php" style="color:#ef4444;">🚪 Logout</a>
    </div>
</nav>

<div class="tenant-page">
    <div class="section-title">👤 My Profile</div>
    <?= $message ?>

    <div style="display:grid;grid-template-columns:1fr 2fr;gap:24px;">
        <!-- Profile Card -->
        <div>
            <div class="card" style="margin-bottom:20px;">
                <div class="card-body" style="text-align:center;padding:28px;">
                    <?php if ($tenant['profile_image'] && file_exists(UPLOAD_PATH.$tenant['profile_image'])): ?>
                        <img src="<?= BASE_URL ?>uploads/<?= $tenant['profile_image'] ?>" style="width:90px;height:90px;border-radius:50%;object-fit:cover;border:4px solid var(--primary);margin-bottom:14px;">
                    <?php else: ?>
                        <div style="width:90px;height:90px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary));display:inline-flex;align-items:center;justify-content:center;color:white;font-size:34px;font-weight:700;margin-bottom:14px;">
                            <?= strtoupper(substr($tenant['full_name'],0,1)) ?>
                        </div>
                    <?php endif; ?>
                    <h2 style="font-size:18px;font-weight:700;"><?= sanitize($tenant['full_name']) ?></h2>
                    <p style="color:#64748b;font-size:13px;">@<?= sanitize($tenant['username']) ?></p>
                    <?php if ($tenant['room_number']): ?>
                    <span class="badge badge-info" style="margin-top:8px;">Room <?= sanitize($tenant['room_number']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($tenant['citizenship_id_image'] && file_exists(UPLOAD_PATH.$tenant['citizenship_id_image'])): ?>
            <div class="card">
                <div class="card-header"><div class="card-title">🪪 Citizenship ID</div></div>
                <div style="padding:16px;">
                    <img src="<?= BASE_URL ?>uploads/<?= $tenant['citizenship_id_image'] ?>" style="width:100%;border-radius:8px;">
                </div>
            </div>
            <?php endif; ?>

            <?php if ($landlord): ?>
            <div class="card" style="margin-top:20px;">
                <div class="card-header"><div class="card-title">🏡 Landlord</div></div>
                <div class="card-body" style="font-size:14px;">
                    <div style="font-weight:700;margin-bottom:6px;"><?= sanitize($landlord['full_name']) ?></div>
                    <div style="color:#64748b;">📞 <?= sanitize($landlord['phone'] ?? '-') ?></div>
                    <div style="color:#64748b;">📧 <?= sanitize($landlord['email'] ?? '-') ?></div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Edit Forms -->
        <div>
            <!-- Update Profile -->
            <div class="card" style="margin-bottom:20px;">
                <div class="card-header"><div class="card-title">✏️ Update Profile</div></div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Full Name</label>
                                <input type="text" class="form-control" value="<?= sanitize($tenant['full_name']) ?>" disabled style="background:#f8fafc;">
                                <small class="text-muted">Name can only be changed by admin.</small>
                            </div>
                            <div class="form-group">
                                <label>Phone</label>
                                <input type="text" name="phone" class="form-control" value="<?= sanitize($tenant['phone']) ?>" required>
                            </div>
                            <div class="form-group" style="grid-column:span 2;">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" value="<?= sanitize($tenant['email'] ?? '') ?>">
                            </div>
                            <div class="form-group" style="grid-column:span 2;">
                                <label>Address</label>
                                <textarea name="address" class="form-control"><?= sanitize($tenant['address'] ?? '') ?></textarea>
                            </div>
                            <div class="form-group" style="grid-column:span 2;">
                                <label>Update Profile Photo</label>
                                <input type="file" name="profile_image" class="form-control" accept="image/*" onchange="previewImage(this,'profilePrev')">
                                <img id="profilePrev" style="display:none;width:70px;height:70px;border-radius:50%;object-fit:cover;margin-top:8px;">
                            </div>
                        </div>
                        <div style="margin-top:16px;">
                            <button type="submit" class="btn btn-primary">💾 Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Change Password -->
            <div class="card">
                <div class="card-header"><div class="card-title">🔑 Change Password</div></div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="change_password">
                        <div class="form-grid">
                            <div class="form-group" style="grid-column:span 2;">
                                <label>Current Password</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>New Password</label>
                                <input type="password" name="new_password" class="form-control" required minlength="6">
                            </div>
                            <div class="form-group">
                                <label>Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" required minlength="6">
                            </div>
                        </div>
                        <div style="margin-top:16px;">
                            <button type="submit" class="btn btn-warning">🔑 Change Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function previewImage(input, id) {
    if (input.files && input.files[0]) {
        var r = new FileReader();
        r.onload = function(e) {
            var el = document.getElementById(id);
            el.src = e.target.result;
            el.style.display = 'block';
        };
        r.readAsDataURL(input.files[0]);
    }
}
</script>
</body>
</html>
