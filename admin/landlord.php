<?php
require_once '../config.php';
requireAdmin();
$page_title = 'Landlord Information';
$db = getDB();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($_POST['full_name']);
    $phone = sanitize($_POST['phone']);
    $email = sanitize($_POST['email']);
    $address = sanitize($_POST['address']);
    $bank_name = sanitize($_POST['bank_name']);
    $bank_account = sanitize($_POST['bank_account']);
    
    $qr_image = '';
    if (!empty($_FILES['qr_code_image']['name'])) {
        $up = uploadFile($_FILES['qr_code_image'], 'qrcodes');
        if ($up) $qr_image = $up;
    }

    $existing = $db->query("SELECT id FROM landlord LIMIT 1")->fetch_assoc();
    if ($existing) {
        if ($qr_image) {
            $stmt = $db->prepare("UPDATE landlord SET full_name=?,phone=?,email=?,address=?,bank_name=?,bank_account=?,qr_code_image=? WHERE id=?");
            $stmt->bind_param("sssssssi", $full_name,$phone,$email,$address,$bank_name,$bank_account,$qr_image,$existing['id']);
        } else {
            $stmt = $db->prepare("UPDATE landlord SET full_name=?,phone=?,email=?,address=?,bank_name=?,bank_account=? WHERE id=?");
            $stmt->bind_param("ssssssi", $full_name,$phone,$email,$address,$bank_name,$bank_account,$existing['id']);
        }
    } else {
        $stmt = $db->prepare("INSERT INTO landlord (full_name,phone,email,address,bank_name,bank_account,qr_code_image) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param("sssssss", $full_name,$phone,$email,$address,$bank_name,$bank_account,$qr_image);
    }
    if ($stmt->execute()) $message = '<div class="alert alert-success">✅ Landlord info saved!</div>';
}

$landlord = $db->query("SELECT * FROM landlord LIMIT 1")->fetch_assoc() ?? [];

require_once '../includes/admin_header.php';
?>

<?= $message ?>

<div class="section-title">🏡 Landlord / Owner Details</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
    <div class="card">
        <div class="card-header"><div class="card-title">Owner Information</div></div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group" style="grid-column:span 2;">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" class="form-control" value="<?= sanitize($landlord['full_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" class="form-control" value="<?= sanitize($landlord['phone'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" value="<?= sanitize($landlord['email'] ?? '') ?>">
                    </div>
                    <div class="form-group" style="grid-column:span 2;">
                        <label>Address</label>
                        <textarea name="address" class="form-control"><?= sanitize($landlord['address'] ?? '') ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Bank Name</label>
                        <input type="text" name="bank_name" class="form-control" value="<?= sanitize($landlord['bank_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Bank Account</label>
                        <input type="text" name="bank_account" class="form-control" value="<?= sanitize($landlord['bank_account'] ?? '') ?>">
                    </div>
                    <div class="form-group" style="grid-column:span 2;">
                        <label>Payment QR Code Image</label>
                        <input type="file" name="qr_code_image" class="form-control" accept="image/*" onchange="previewImage(this,'qrPreview')">
                        <?php if(!empty($landlord['qr_code_image']) && file_exists(UPLOAD_PATH.$landlord['qr_code_image'])): ?>
                            <img src="<?= BASE_URL ?>uploads/<?= $landlord['qr_code_image'] ?>" class="img-preview" style="display:block;max-width:160px;margin-top:10px;">
                        <?php endif; ?>
                        <img id="qrPreview" class="img-preview" style="display:none;max-width:160px;">
                    </div>
                </div>
                <div style="margin-top:20px;">
                    <button type="submit" class="btn btn-primary">💾 Save Information</button>
                </div>
            </form>
        </div>
    </div>

    <div>
        <!-- Current Info Display -->
        <?php if(!empty($landlord)): ?>
        <div class="card" style="margin-bottom:20px;">
            <div class="card-header"><div class="card-title">📋 Current Info</div></div>
            <div class="card-body">
                <div style="display:flex;align-items:center;gap:16px;margin-bottom:20px;">
                    <div style="width:56px;height:56px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;color:white;font-size:22px;font-weight:700;">
                        <?= strtoupper(substr($landlord['full_name'],0,1)) ?>
                    </div>
                    <div>
                        <div style="font-size:18px;font-weight:700;"><?= sanitize($landlord['full_name']) ?></div>
                        <div style="color:#64748b;">Property Owner</div>
                    </div>
                </div>
                <div style="display:grid;gap:10px;font-size:14px;">
                    <div>📞 <?= sanitize($landlord['phone'] ?? '-') ?></div>
                    <div>📧 <?= sanitize($landlord['email'] ?? '-') ?></div>
                    <div>📍 <?= sanitize($landlord['address'] ?? '-') ?></div>
                    <div>🏦 <?= sanitize($landlord['bank_name'] ?? '-') ?> — <?= sanitize($landlord['bank_account'] ?? '-') ?></div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- QR Code Display -->
        <?php if(!empty($landlord['qr_code_image']) && file_exists(UPLOAD_PATH.$landlord['qr_code_image'])): ?>
        <div class="card">
            <div class="card-header"><div class="card-title">📱 Payment QR Code</div></div>
            <div class="qr-container">
                <img src="<?= BASE_URL ?>uploads/<?= $landlord['qr_code_image'] ?>" alt="Payment QR Code">
                <p style="margin-top:12px;color:#64748b;font-size:13px;">Scan to make payment</p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/admin_footer.php'; ?>
