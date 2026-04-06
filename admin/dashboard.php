<?php
require_once '../config.php';
requireAdmin();
$page_title = 'Dashboard';
$db = getDB();

// Stats
$total_rooms = $db->query("SELECT COUNT(*) as c FROM rooms")->fetch_assoc()['c'];
$occupied = $db->query("SELECT COUNT(*) as c FROM rooms WHERE status='occupied'")->fetch_assoc()['c'];
$available = $db->query("SELECT COUNT(*) as c FROM rooms WHERE status='available'")->fetch_assoc()['c'];
$total_tenants = $db->query("SELECT COUNT(*) as c FROM tenants WHERE status='active'")->fetch_assoc()['c'];

$total_collected = $db->query("SELECT COALESCE(SUM(amount),0) as s FROM payments WHERE MONTH(payment_date)=MONTH(NOW()) AND YEAR(payment_date)=YEAR(NOW())")->fetch_assoc()['s'];
$total_pending = $db->query("SELECT COALESCE(SUM(t.room_id * 0 + r.monthly_rent),0) as s FROM tenants t JOIN rooms r ON t.room_id=r.id WHERE t.status='active'")->fetch_assoc()['s'];

// Recent payments
$recent_payments = $db->query("SELECT p.*, t.full_name as tenant_name, r.room_number FROM payments p JOIN tenants t ON p.tenant_id=t.id JOIN rooms r ON p.room_id=r.id ORDER BY p.created_at DESC LIMIT 8");

// Recent tenants
$recent_tenants = $db->query("SELECT t.*, r.room_number FROM tenants t LEFT JOIN rooms r ON t.room_id=r.id ORDER BY t.created_at DESC LIMIT 5");

// Payment rankings
$rankings = $db->query("
    SELECT t.full_name, r.room_number, r.monthly_rent,
        COALESCE((SELECT SUM(amount) FROM payments WHERE tenant_id=t.id), 0) as paid,
        t.advance_payment, t.move_in_date,
        TIMESTAMPDIFF(MONTH, t.move_in_date, NOW()) as months_stayed
    FROM tenants t 
    JOIN rooms r ON t.room_id=r.id 
    WHERE t.status='active'
    LIMIT 10
");

require_once '../includes/admin_header.php';
?>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon">🚪</div>
        <div class="stat-info">
            <div class="label">Total Rooms</div>
            <div class="value"><?= $total_rooms ?></div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon">✅</div>
        <div class="stat-info">
            <div class="label">Available</div>
            <div class="value"><?= $available ?></div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon">🔑</div>
        <div class="stat-info">
            <div class="label">Occupied</div>
            <div class="value"><?= $occupied ?></div>
        </div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon">👥</div>
        <div class="stat-info">
            <div class="label">Active Tenants</div>
            <div class="value"><?= $total_tenants ?></div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon">💰</div>
        <div class="stat-info">
            <div class="label">This Month Collected</div>
            <div class="value" style="font-size:18px;"><?= formatCurrency($total_collected) ?></div>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:24px;margin-bottom:24px;">
    <!-- Recent Payments -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">💳 Recent Payments</div>
            <a href="<?= BASE_URL ?>admin/payments.php" class="btn btn-sm btn-outline">View All</a>
        </div>
        <div class="table-container">
            <table>
                <thead><tr><th>Tenant</th><th>Room</th><th>Amount</th><th>Date</th><th>For Month</th></tr></thead>
                <tbody>
                <?php while($p = $recent_payments->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= sanitize($p['tenant_name']) ?></strong></td>
                    <td><span class="badge badge-info">Room <?= sanitize($p['room_number']) ?></span></td>
                    <td style="color:var(--success);font-weight:700;"><?= formatCurrency($p['amount']) ?></td>
                    <td><?= date('d M Y', strtotime($p['payment_date'])) ?></td>
                    <td><?= date('M Y', strtotime($p['payment_for_month'])) ?></td>
                </tr>
                <?php endwhile; ?>
                <?php if ($recent_payments->num_rows === 0): ?>
                <tr><td colspan="5" class="text-center text-muted" style="padding:20px;">No payments yet</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Payment Rankings -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🏆 Payment Rankings</div>
        </div>
        <div class="card-body" style="padding:16px;">
            <?php while($r = $rankings->fetch_assoc()): 
                $due = ($r['months_stayed'] * $r['monthly_rent']);
                $paid = $r['paid'] + $r['advance_payment'];
                $pending_amount = max(0, $due - $paid);
                $pending_months = $r['monthly_rent'] > 0 ? round($pending_amount / $r['monthly_rent']) : 0;
                $rank = getPaymentRanking($pending_months);
            ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #f1f5f9;">
                <div>
                    <div style="font-weight:600;font-size:13px;"><?= sanitize($r['full_name']) ?></div>
                    <div style="font-size:12px;color:#64748b;">Room <?= sanitize($r['room_number']) ?></div>
                </div>
                <span class="badge <?= $rank['class'] ?>"><?= $rank['icon'] ?> <?= $rank['label'] ?></span>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>

<!-- Recent Tenants -->
<div class="card">
    <div class="card-header">
        <div class="card-title">👤 Recent Tenants</div>
        <a href="<?= BASE_URL ?>admin/tenants.php" class="btn btn-sm btn-outline">View All</a>
    </div>
    <div class="table-container">
        <table>
            <thead><tr><th>Name</th><th>Phone</th><th>Room</th><th>Move In</th><th>Advance</th><th>Status</th></tr></thead>
            <tbody>
            <?php while($t = $recent_tenants->fetch_assoc()): ?>
            <tr>
                <td><strong><?= sanitize($t['full_name']) ?></strong></td>
                <td><?= sanitize($t['phone']) ?></td>
                <td><?= $t['room_number'] ? '<span class="badge badge-info">Room '.$t['room_number'].'</span>' : '<span class="badge badge-secondary">N/A</span>' ?></td>
                <td><?= $t['move_in_date'] ? date('d M Y', strtotime($t['move_in_date'])) : '-' ?></td>
                <td><?= formatCurrency($t['advance_payment']) ?></td>
                <td><span class="badge <?= $t['status']==='active'?'badge-success':'badge-danger' ?>"><?= ucfirst($t['status']) ?></span></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/admin_footer.php'; ?>
