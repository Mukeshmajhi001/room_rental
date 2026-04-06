<?php
require_once '../config.php';
requireAdmin();
$page_title = 'QR Code Management';
$db = getDB();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title']);
    if (!empty($_FILES['qr_image']['name'])) {
        $up = uploadFile($_FILES['qr_image'], 'qrcodes');
        if ($up) {
            $db->query("UPDATE qr_codes SET is_active=0");
            $stmt = $db->prepare("INSERT INTO qr_codes (title, image, is_active) VALUES (?,?,1)");
            $stmt->bind_param("ss", $title, $up);
            $stmt->execute();
            $message = '<div class="alert alert-success">✅ QR Code uploaded and set as active!</div>';
        }
    }
}

if (isset($_GET['activate'])) {
    $id = (int)$_GET['activate'];
    $db->query("UPDATE qr_codes SET is_active=0");
    $db->query("UPDATE qr_codes SET is_active=1 WHERE id=$id");
    redirect(BASE_URL . 'admin/qrcode.php');
}
if (isset($_GET['delete'])) {
    $db->query("DELETE FROM qr_codes WHERE id=".(int)$_GET['delete']);
    redirect(BASE_URL . 'admin/qrcode.php');
}

$qrcodes = $db->query("SELECT * FROM qr_codes ORDER BY created_at DESC");
$active_qr = $db->query("SELECT * FROM qr_codes WHERE is_active=1 LIMIT 1")->fetch_assoc();

require_once '../includes/admin_header.php';
?>

<?= $message ?>

<div class="section-title">📱 QR Code Management</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
    <div class="card">
        <div class="card-header"><div class="card-title">Upload New QR Code</div></div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group mb-4">
                    <label>QR Code Title</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g., eSewa QR, Bank Transfer" value="Payment QR">
                </div>
                <div class="form-group mb-4">
                    <label>QR Code Image *</label>
                    <input type="file" name="qr_image" class="form-control" accept="image/*" required onchange="previewImage(this,'newQrPrev')">
                    <img id="newQrPrev" style="display:none;max-width:200px;margin-top:10px;border-radius:10px;border:2px solid var(--border);">
                </div>
                <button type="submit" class="btn btn-primary">📤 Upload QR Code</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><div class="card-title">✅ Active QR Code</div></div>
        <div class="qr-container" style="padding:32px;">
            <?php if($active_qr && file_exists(UPLOAD_PATH.$active_qr['image'])): ?>
                <img src="<?= BASE_URL ?>uploads/<?= $active_qr['image'] ?>" alt="QR Code" style="max-width:220px;border:4px solid #22c55e;border-radius:12px;padding:10px;">
                <p style="margin-top:12px;font-weight:600;color:#166534;"><?= sanitize($active_qr['title']) ?></p>
                <p style="font-size:12px;color:#64748b;">Tenants will see this QR code for payments</p>
            <?php else: ?>
                <div style="padding:40px;color:#94a3b8;text-align:center;">
                    <div style="font-size:48px;">📱</div>
                    <p>No active QR code. Upload one!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card" style="margin-top:24px;">
    <div class="card-header"><div class="card-title">All QR Codes</div></div>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px;padding:20px;">
        <?php while($qr = $qrcodes->fetch_assoc()): ?>
        <div style="border:2px solid <?= $qr['is_active']?'#22c55e':'var(--border)' ?>;border-radius:12px;padding:16px;text-align:center;">
            <?php if(file_exists(UPLOAD_PATH.$qr['image'])): ?>
                <img src="<?= BASE_URL ?>uploads/<?= $qr['image'] ?>" style="width:120px;height:120px;object-fit:contain;border-radius:8px;">
            <?php endif; ?>
            <p style="font-size:13px;font-weight:600;margin-top:8px;"><?= sanitize($qr['title']) ?></p>
            <p style="font-size:11px;color:#94a3b8;"><?= date('d M Y', strtotime($qr['created_at'])) ?></p>
            <?php if($qr['is_active']): ?>
                <span class="badge badge-success">Active</span>
            <?php else: ?>
                <a href="?activate=<?= $qr['id'] ?>" class="btn btn-sm btn-success" style="margin-top:6px;">Set Active</a>
            <?php endif; ?>
            <a href="?delete=<?= $qr['id'] ?>" class="btn btn-sm btn-danger" style="margin-top:4px;" onclick="return confirm('Delete?')">🗑</a>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<?php require_once '../includes/admin_footer.php'; ?>
