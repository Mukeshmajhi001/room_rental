<?php
require_once '../config.php';
requireAdmin();
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$tenant = $db->query("SELECT t.*, r.room_number, r.monthly_rent, r.room_type FROM tenants t LEFT JOIN rooms r ON t.room_id=r.id WHERE t.id=$id")->fetch_assoc();
if (!$tenant) redirect(BASE_URL . 'admin/tenants.php');
$page_title = 'Tenant: ' . $tenant['full_name'];

$payments = $db->query("SELECT * FROM payments WHERE tenant_id=$id ORDER BY payment_date DESC");
$bills = $db->query("SELECT * FROM bills WHERE tenant_id=$id ORDER BY bill_month DESC");

$paid_total = $db->query("SELECT COALESCE(SUM(amount),0) as s FROM payments WHERE tenant_id=$id")->fetch_assoc()['s'];
$total_paid = $paid_total + $tenant['advance_payment'];
$months_stayed = $tenant['move_in_date'] ? max(0, floor((time() - strtotime($tenant['move_in_date'])) / (30*24*3600))) : 0;
$total_due = $months_stayed * ($tenant['monthly_rent'] ?? 0);
$balance = max(0, $total_due - $total_paid);
$pending_months = $tenant['monthly_rent'] > 0 ? round($balance / $tenant['monthly_rent']) : 0;
$rank = getPaymentRanking($pending_months);

require_once '../includes/admin_header.php';
?>

<a href="<?= BASE_URL ?>admin/tenants.php" class="btn btn-secondary btn-sm" style="margin-bottom:20px;">← Back</a>

<div style="display:grid;grid-template-columns:1fr 2fr;gap:24px;margin-bottom:24px;">
    <!-- Profile Card -->
    <div class="card">
        <div class="card-body" style="text-align:center;">
            <?php if($tenant['profile_image'] && file_exists(UPLOAD_PATH.$tenant['profile_image'])): ?>
                <img src="<?= BASE_URL ?>uploads/<?= $tenant['profile_image'] ?>" style="width:100px;height:100px;border-radius:50%;object-fit:cover;border:3px solid var(--primary);">
            <?php else: ?>
                <div style="width:100px;height:100px;border-radius:50%;background:var(--primary);display:inline-flex;align-items:center;justify-content:center;color:white;font-size:36px;font-weight:700;">
                    <?= strtoupper(substr($tenant['full_name'],0,1)) ?>
                </div>
            <?php endif; ?>
            <h2 style="margin-top:14px;font-size:20px;"><?= sanitize($tenant['full_name']) ?></h2>
            <p class="text-muted">@<?= sanitize($tenant['username']) ?></p>
            <span class="badge <?= $rank['class'] ?>" style="margin-top:8px;font-size:13px;"><?= $rank['icon'] ?> <?= $rank['label'] ?> Payer</span>
            
            <div style="text-align:left;margin-top:20px;">
                <div style="padding:10px 0;border-bottom:1px solid var(--border);font-size:14px;"><strong>📞 Phone:</strong> <?= sanitize($tenant['phone']) ?></div>
                <div style="padding:10px 0;border-bottom:1px solid var(--border);font-size:14px;"><strong>📧 Email:</strong> <?= sanitize($tenant['email'] ?: '-') ?></div>
                <div style="padding:10px 0;border-bottom:1px solid var(--border);font-size:14px;"><strong>🏠 Room:</strong> <?= sanitize($tenant['room_number'] ?: '-') ?></div>
                <div style="padding:10px 0;border-bottom:1px solid var(--border);font-size:14px;"><strong>📅 Move In:</strong> <?= $tenant['move_in_date'] ? date('d M Y', strtotime($tenant['move_in_date'])) : '-' ?></div>
                <div style="padding:10px 0;font-size:14px;"><strong>📍 Address:</strong> <?= sanitize($tenant['address'] ?: '-') ?></div>
            </div>

            <?php if($tenant['citizenship_id_image'] && file_exists(UPLOAD_PATH.$tenant['citizenship_id_image'])): ?>
            <div style="margin-top:16px;">
                <strong style="font-size:13px;">🪪 Citizenship ID</strong>
                <img src="<?= BASE_URL ?>uploads/<?= $tenant['citizenship_id_image'] ?>" style="width:100%;border-radius:8px;margin-top:8px;border:1px solid var(--border);">
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Financial Summary -->
    <div>
        <div class="stats-grid" style="grid-template-columns:repeat(2,1fr);margin-bottom:20px;">
            <div class="stat-card green">
                <div class="stat-icon">💰</div>
                <div class="stat-info"><div class="label">Total Paid</div><div class="value" style="font-size:18px;"><?= formatCurrency($total_paid) ?></div></div>
            </div>
            <div class="stat-card red">
                <div class="stat-icon">⚠️</div>
                <div class="stat-info"><div class="label">Balance Due</div><div class="value" style="font-size:18px;"><?= formatCurrency($balance) ?></div></div>
            </div>
            <div class="stat-card blue">
                <div class="stat-icon">🏠</div>
                <div class="stat-info"><div class="label">Monthly Rent</div><div class="value" style="font-size:18px;"><?= formatCurrency($tenant['monthly_rent'] ?? 0) ?></div></div>
            </div>
            <div class="stat-card orange">
                <div class="stat-icon">📅</div>
                <div class="stat-info"><div class="label">Months Stayed</div><div class="value"><?= $months_stayed ?></div></div>
            </div>
        </div>

        <!-- Payment History -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">💳 Payment History</div>
                <a href="<?= BASE_URL ?>admin/payments.php?tenant_id=<?= $id ?>" class="btn btn-sm btn-primary">+ Add Payment</a>
            </div>
            <div class="table-container">
                <table>
                    <thead><tr><th>Amount</th><th>Date Paid</th><th>For Month</th><th>Method</th></tr></thead>
                    <tbody>
                    <?php while($p = $payments->fetch_assoc()): ?>
                    <tr>
                        <td style="color:var(--success);font-weight:700;"><?= formatCurrency($p['amount']) ?></td>
                        <td><?= date('d M Y', strtotime($p['payment_date'])) ?></td>
                        <td><?= date('M Y', strtotime($p['payment_for_month'])) ?></td>
                        <td><span class="badge badge-info"><?= ucfirst($p['payment_method']) ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if($payments->num_rows === 0): ?>
                    <tr><td colspan="4" class="text-center text-muted" style="padding:16px;">No payments recorded</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Bills -->
<div class="card">
    <div class="card-header">
        <div class="card-title">⚡ Bills History</div>
        <a href="<?= BASE_URL ?>admin/bills.php?tenant_id=<?= $id ?>" class="btn btn-sm btn-primary">+ Add Bill</a>
    </div>
    <div class="table-container">
        <table>
            <thead><tr><th>Type</th><th>Month</th><th>Units</th><th>Amount</th><th>Status</th><th>Paid Date</th></tr></thead>
            <tbody>
            <?php while($b = $bills->fetch_assoc()): ?>
            <tr>
                <td><?= $b['bill_type'] === 'electricity' ? '⚡' : '💧' ?> <?= ucfirst($b['bill_type']) ?></td>
                <td><?= date('M Y', strtotime($b['bill_month'])) ?></td>
                <td><?= $b['units_consumed'] ?: '-' ?></td>
                <td style="font-weight:700;"><?= formatCurrency($b['amount']) ?></td>
                <td><span class="badge <?= $b['status']==='paid'?'badge-success':'badge-warning' ?>"><?= ucfirst($b['status']) ?></span></td>
                <td><?= $b['paid_date'] ? date('d M Y', strtotime($b['paid_date'])) : '-' ?></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/admin_footer.php'; ?>
