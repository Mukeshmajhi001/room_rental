<?php
require_once '../config.php';
requireAdmin();
$db = getDB();
$room_id = (int)($_GET['room_id'] ?? 0);
$room = $db->query("SELECT * FROM rooms WHERE id=$room_id")->fetch_assoc();
if (!$room) redirect(BASE_URL . 'admin/rooms.php');
$page_title = 'Room ' . $room['room_number'] . ' Tenants';

$tenants = $db->query("SELECT * FROM tenants WHERE room_id=$room_id AND status='active'");
require_once '../includes/admin_header.php';
?>

<a href="<?= BASE_URL ?>admin/rooms.php" class="btn btn-secondary btn-sm" style="margin-bottom:20px;">← Back to Rooms</a>

<div class="section-title">🚪 Room <?= sanitize($room['room_number']) ?> — Tenants</div>

<div class="card" style="margin-bottom:24px;">
    <div class="card-body" style="display:flex;gap:24px;flex-wrap:wrap;">
        <div><strong>Type:</strong> <?= sanitize($room['room_type']) ?></div>
        <div><strong>Floor:</strong> <?= $room['floor_number'] ?></div>
        <div><strong>Rent:</strong> <?= formatCurrency($room['monthly_rent']) ?>/mo</div>
        <div><strong>Status:</strong> <span class="badge badge-<?= $room['status']==='available'?'success':'warning' ?>"><?= ucfirst($room['status']) ?></span></div>
        <div><strong>Max Occupants:</strong> <?= $room['max_occupants'] ?></div>
    </div>
</div>

<?php if ($tenants->num_rows === 0): ?>
<div class="card"><div class="card-body text-center text-muted" style="padding:40px;">No tenants in this room.</div></div>
<?php else: ?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px;">
<?php while($t = $tenants->fetch_assoc()): 
    $paid = $db->query("SELECT COALESCE(SUM(amount),0) as s FROM payments WHERE tenant_id=".$t['id'])->fetch_assoc()['s'];
    $total_paid = $paid + $t['advance_payment'];
    $months_stayed = $t['move_in_date'] ? max(0, floor((time() - strtotime($t['move_in_date'])) / (30*24*3600))) : 0;
    $balance = max(0, ($months_stayed * $room['monthly_rent']) - $total_paid);
?>
<div class="card">
    <div class="card-body" style="text-align:center;">
        <?php if($t['profile_image'] && file_exists(UPLOAD_PATH.$t['profile_image'])): ?>
            <img src="<?= BASE_URL ?>uploads/<?= $t['profile_image'] ?>" style="width:70px;height:70px;border-radius:50%;object-fit:cover;border:3px solid var(--primary);">
        <?php else: ?>
            <div style="width:70px;height:70px;border-radius:50%;background:var(--primary);display:inline-flex;align-items:center;justify-content:center;color:white;font-size:26px;font-weight:700;margin:0 auto;">
                <?= strtoupper(substr($t['full_name'],0,1)) ?>
            </div>
        <?php endif; ?>
        <h3 style="margin-top:12px;"><?= sanitize($t['full_name']) ?></h3>
        <p class="text-muted">📞 <?= sanitize($t['phone']) ?></p>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:14px;text-align:left;">
            <div style="background:#f0fdf4;padding:10px;border-radius:8px;"><div style="font-size:11px;color:#166534;">Total Paid</div><div style="font-weight:700;color:#166534;"><?= formatCurrency($total_paid) ?></div></div>
            <div style="background:#fef2f2;padding:10px;border-radius:8px;"><div style="font-size:11px;color:#991b1b;">Balance</div><div style="font-weight:700;color:#991b1b;"><?= formatCurrency($balance) ?></div></div>
        </div>
        <a href="<?= BASE_URL ?>admin/tenant_detail.php?id=<?= $t['id'] ?>" class="btn btn-info btn-sm" style="margin-top:12px;">👁 View Details</a>
    </div>
</div>
<?php endwhile; ?>
</div>
<?php endif; ?>

<?php require_once '../includes/admin_footer.php'; ?>
