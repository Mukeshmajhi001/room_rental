<?php
require_once '../config.php';
requireTenant();
$db = getDB();
$tenant_id = $_SESSION['tenant_id'];

$bills = $db->query("SELECT * FROM bills WHERE tenant_id=$tenant_id ORDER BY bill_month DESC");
$elec_pending = $db->query("SELECT COALESCE(SUM(amount),0) as s FROM bills WHERE tenant_id=$tenant_id AND bill_type='electricity' AND status='pending'")->fetch_assoc()['s'];
$water_pending = $db->query("SELECT COALESCE(SUM(amount),0) as s FROM bills WHERE tenant_id=$tenant_id AND bill_type='water' AND status='pending'")->fetch_assoc()['s'];
$total_pending = $db->query("SELECT COALESCE(SUM(amount),0) as s FROM bills WHERE tenant_id=$tenant_id AND status='pending'")->fetch_assoc()['s'];
$total_paid_bills = $db->query("SELECT COALESCE(SUM(amount),0) as s FROM bills WHERE tenant_id=$tenant_id AND status='paid'")->fetch_assoc()['s'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bills | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <style>
        body { background: #f1f5f9; }
        .tenant-nav { background: linear-gradient(135deg, #1e293b, #0f172a); padding: 0 28px; display: flex; align-items: center; justify-content: space-between; height: 64px; position: sticky; top: 0; z-index: 100; }
        .tenant-nav .logo { color: white; font-weight: 800; font-size: 18px; display:flex; align-items:center; gap:10px; }
        .tenant-nav a { color: #94a3b8; text-decoration: none; padding: 8px 14px; border-radius: 8px; font-size: 13px; font-weight: 500; transition: all 0.2s; }
        .tenant-nav a:hover { background: rgba(255,255,255,0.1); color: white; }
        .tenant-nav a.active { background: rgba(37,99,235,0.3); color: #93c5fd; }
        .tenant-page { max-width: 1000px; margin: 0 auto; padding: 28px 20px; }
    </style>
</head>
<body>
<nav class="tenant-nav">
    <div class="logo">🏠 <span><?= SITE_NAME ?></span></div>
    <div style="display:flex;gap:8px;">
        <a href="dashboard.php">🏠 Dashboard</a>
        <a href="payments.php">💰 Payments</a>
        <a href="bills.php" class="active">⚡ Bills</a>
        <a href="profile.php">👤 Profile</a>
        <a href="logout.php" style="color:#ef4444;">🚪 Logout</a>
    </div>
</nav>

<div class="tenant-page">
    <div class="section-title">⚡ My Bills</div>

    <!-- Summary -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:18px;margin-bottom:24px;">
        <div style="background:white;border-radius:14px;padding:20px;box-shadow:0 2px 8px rgba(0,0,0,0.06);border-left:4px solid #f59e0b;">
            <div style="font-size:12px;color:#64748b;font-weight:600;text-transform:uppercase;">⚡ Electricity Pending</div>
            <div style="font-size:22px;font-weight:800;color:#d97706;"><?= formatCurrency($elec_pending) ?></div>
        </div>
        <div style="background:white;border-radius:14px;padding:20px;box-shadow:0 2px 8px rgba(0,0,0,0.06);border-left:4px solid #06b6d4;">
            <div style="font-size:12px;color:#64748b;font-weight:600;text-transform:uppercase;">💧 Water Pending</div>
            <div style="font-size:22px;font-weight:800;color:#0891b2;"><?= formatCurrency($water_pending) ?></div>
        </div>
        <div style="background:white;border-radius:14px;padding:20px;box-shadow:0 2px 8px rgba(0,0,0,0.06);border-left:4px solid #dc2626;">
            <div style="font-size:12px;color:#64748b;font-weight:600;text-transform:uppercase;">Total Pending</div>
            <div style="font-size:22px;font-weight:800;color:#dc2626;"><?= formatCurrency($total_pending) ?></div>
        </div>
        <div style="background:white;border-radius:14px;padding:20px;box-shadow:0 2px 8px rgba(0,0,0,0.06);border-left:4px solid #16a34a;">
            <div style="font-size:12px;color:#64748b;font-weight:600;text-transform:uppercase;">Total Paid Bills</div>
            <div style="font-size:22px;font-weight:800;color:#16a34a;"><?= formatCurrency($total_paid_bills) ?></div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><div class="card-title">All Bills</div></div>
        <div class="table-container">
            <table>
                <thead>
                    <tr><th>Type</th><th>Month</th><th>Units</th><th>Amount</th><th>Status</th><th>Paid On</th><th>Notes</th></tr>
                </thead>
                <tbody>
                <?php while ($b = $bills->fetch_assoc()): ?>
                <tr>
                    <td>
                        <?php if ($b['bill_type'] === 'electricity'): ?>
                            <span style="display:flex;align-items:center;gap:6px;"><span style="font-size:18px;">⚡</span> Electricity</span>
                        <?php elseif ($b['bill_type'] === 'water'): ?>
                            <span style="display:flex;align-items:center;gap:6px;"><span style="font-size:18px;">💧</span> Water</span>
                        <?php else: ?>
                            <span style="display:flex;align-items:center;gap:6px;"><span style="font-size:18px;">📦</span> Other</span>
                        <?php endif; ?>
                    </td>
                    <td><?= date('M Y', strtotime($b['bill_month'])) ?></td>
                    <td><?= $b['units_consumed'] ? $b['units_consumed'] . ' units' : '-' ?></td>
                    <td style="font-weight:700;font-size:15px;"><?= formatCurrency($b['amount']) ?></td>
                    <td>
                        <?php if ($b['status'] === 'paid'): ?>
                            <span class="badge badge-success">✅ Paid</span>
                        <?php else: ?>
                            <span class="badge badge-warning">⏳ Pending</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $b['paid_date'] ? date('d M Y', strtotime($b['paid_date'])) : '-' ?></td>
                    <td style="font-size:12px;color:#64748b;"><?= sanitize($b['notes'] ?: '-') ?></td>
                </tr>
                <?php endwhile; ?>
                <?php if ($bills->num_rows === 0): ?>
                <tr><td colspan="7" class="text-center text-muted" style="padding:32px;">
                    <div style="font-size:40px;margin-bottom:10px;">📋</div>
                    No bills found.
                </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($total_pending > 0): ?>
    <div class="alert alert-warning" style="margin-top:20px;">
        ⚠️ You have <strong><?= formatCurrency($total_pending) ?></strong> in pending bills. Please contact your landlord to clear dues.
    </div>
    <?php endif; ?>
</div>
</body>
</html>
