<?php
require_once '../config.php';
requireTenant();
$db = getDB();
$tenant_id = $_SESSION['tenant_id'];

$tenant = $db->query("SELECT t.*, r.room_number, r.monthly_rent, r.room_type, r.features, r.floor_number, r.description as room_desc FROM tenants t LEFT JOIN rooms r ON t.room_id=r.id WHERE t.id=$tenant_id")->fetch_assoc();

// Financial calculations
$paid_total = $db->query("SELECT COALESCE(SUM(amount),0) as s FROM payments WHERE tenant_id=$tenant_id")->fetch_assoc()['s'];
$total_paid = $paid_total + $tenant['advance_payment'];
$months_stayed = $tenant['move_in_date'] ? max(0, floor((time() - strtotime($tenant['move_in_date'])) / (30*24*3600))) : 0;
$monthly_rent = $tenant['monthly_rent'] ?? 0;
$total_due = $months_stayed * $monthly_rent;
$balance = max(0, $total_due - $total_paid);
$pending_months = $monthly_rent > 0 ? round($balance / $monthly_rent) : 0;
$rank = getPaymentRanking($pending_months);

// Recent payments
$payments = $db->query("SELECT * FROM payments WHERE tenant_id=$tenant_id ORDER BY payment_date DESC LIMIT 6");

// Bills
$elec_pending = $db->query("SELECT COALESCE(SUM(amount),0) as s FROM bills WHERE tenant_id=$tenant_id AND bill_type='electricity' AND status='pending'")->fetch_assoc()['s'];
$water_pending = $db->query("SELECT COALESCE(SUM(amount),0) as s FROM bills WHERE tenant_id=$tenant_id AND bill_type='water' AND status='pending'")->fetch_assoc()['s'];
$bills = $db->query("SELECT * FROM bills WHERE tenant_id=$tenant_id ORDER BY bill_month DESC LIMIT 8");

// Active QR code
$qr = $db->query("SELECT * FROM qr_codes WHERE is_active=1 LIMIT 1")->fetch_assoc();
if (!$qr) {
    $landlord = $db->query("SELECT * FROM landlord LIMIT 1")->fetch_assoc();
    if ($landlord && !empty($landlord['qr_code_image'])) {
        $qr = ['image' => $landlord['qr_code_image'], 'title' => 'Payment QR'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <style>
        body { background: #f1f5f9; }
        .tenant-nav {
            background: linear-gradient(135deg, #1e293b, #0f172a);
            padding: 0 28px;
            display: flex; align-items: center; justify-content: space-between;
            height: 64px; position: sticky; top: 0; z-index: 100;
        }
        .tenant-nav .logo { color: white; font-weight: 800; font-size: 18px; display:flex; align-items:center; gap:10px; }
        .tenant-nav .nav-links { display: flex; gap: 8px; align-items: center; }
        .tenant-nav a { color: #94a3b8; text-decoration: none; padding: 8px 14px; border-radius: 8px; font-size: 13px; font-weight: 500; transition: all 0.2s; }
        .tenant-nav a:hover { background: rgba(255,255,255,0.1); color: white; }
        .tenant-nav a.active { background: rgba(37,99,235,0.3); color: #93c5fd; }
        .tenant-page { max-width: 1100px; margin: 0 auto; padding: 28px 20px; }
        .hero-card {
            background: linear-gradient(135deg, #2563eb 0%, #7c3aed 100%);
            border-radius: 20px; padding: 32px; color: white; margin-bottom: 24px;
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;
        }
        .hero-name { font-size: 26px; font-weight: 800; }
        .hero-sub { opacity: 0.85; margin-top: 4px; font-size: 15px; }
        .hero-badge { background: rgba(255,255,255,0.15); border-radius: 50px; padding: 10px 20px; font-size: 14px; font-weight: 600; }
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 18px; margin-bottom: 24px; }
        .info-box { background: white; border-radius: 14px; padding: 20px 22px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); display: flex; align-items: center; gap: 16px; border-left: 4px solid transparent; }
        .info-box.rent { border-left-color: #2563eb; }
        .info-box.paid { border-left-color: #16a34a; }
        .info-box.balance { border-left-color: #dc2626; }
        .info-box.rank { border-left-color: #7c3aed; }
        .info-box.elec { border-left-color: #f59e0b; }
        .info-box.water { border-left-color: #06b6d4; }
        .ib-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0; }
        .ib-label { font-size: 12px; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        .ib-value { font-size: 20px; font-weight: 800; color: #1e293b; margin-top: 2px; }
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .section-header h2 { font-size: 17px; font-weight: 700; color: #1e293b; }
        .two-col { display: grid; grid-template-columns: 3fr 2fr; gap: 24px; }
        @media(max-width:768px) { .two-col { grid-template-columns: 1fr; } .hero-card { flex-direction: column; } }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="tenant-nav">
    <div class="logo">🏠 <span><?= SITE_NAME ?></span></div>
    <div class="nav-links">
        <a href="dashboard.php" class="active">🏠 Dashboard</a>
        <a href="payments.php">💰 Payments</a>
        <a href="bills.php">⚡ Bills</a>
        <a href="profile.php">👤 Profile</a>
        <a href="logout.php" style="color:#ef4444;">🚪 Logout</a>
    </div>
</nav>

<div class="tenant-page">

    <!-- Hero -->
    <div class="hero-card">
        <div>
            <div class="hero-name">Hello, <?= sanitize(explode(' ', $tenant['full_name'])[0]) ?>! 👋</div>
            <div class="hero-sub">
                <?php if ($tenant['room_number']): ?>
                    Room <?= sanitize($tenant['room_number']) ?> • <?= sanitize($tenant['room_type'] ?? '') ?> • Floor <?= $tenant['floor_number'] ?? '-' ?>
                <?php else: ?>
                    No room assigned yet
                <?php endif; ?>
            </div>
            <?php if ($tenant['move_in_date']): ?>
            <div style="margin-top:10px;opacity:0.8;font-size:13px;">📅 Move-in: <?= date('d M Y', strtotime($tenant['move_in_date'])) ?> &nbsp;|&nbsp; <?= $months_stayed ?> month<?= $months_stayed != 1 ? 's' : '' ?> stayed</div>
            <?php endif; ?>
        </div>
        <div>
            <div class="hero-badge"><?= $rank['icon'] ?> Payment: <strong><?= $rank['label'] ?></strong></div>
            <?php if ($balance > 0): ?>
            <div style="margin-top:10px;background:rgba(239,68,68,0.2);border-radius:12px;padding:10px 16px;font-size:14px;font-weight:600;">
                ⚠️ Balance Due: <?= formatCurrency($balance) ?>
            </div>
            <?php else: ?>
            <div style="margin-top:10px;background:rgba(34,197,94,0.2);border-radius:12px;padding:10px 16px;font-size:14px;font-weight:600;">
                ✅ All Rent Paid!
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Info Boxes -->
    <div class="info-grid">
        <div class="info-box rent">
            <div class="ib-icon" style="background:#eff6ff;">🏠</div>
            <div><div class="ib-label">Monthly Rent</div><div class="ib-value"><?= formatCurrency($monthly_rent) ?></div></div>
        </div>
        <div class="info-box paid">
            <div class="ib-icon" style="background:#f0fdf4;">💰</div>
            <div><div class="ib-label">Total Paid</div><div class="ib-value"><?= formatCurrency($total_paid) ?></div></div>
        </div>
        <div class="info-box balance">
            <div class="ib-icon" style="background:#fef2f2;">⚠️</div>
            <div><div class="ib-label">Balance Due</div><div class="ib-value" style="color:<?= $balance > 0 ? '#dc2626' : '#16a34a' ?>;"><?= formatCurrency($balance) ?></div></div>
        </div>
        <div class="info-box elec">
            <div class="ib-icon" style="background:#fffbeb;">⚡</div>
            <div><div class="ib-label">Electricity Pending</div><div class="ib-value" style="color:#d97706;"><?= formatCurrency($elec_pending) ?></div></div>
        </div>
        <div class="info-box water">
            <div class="ib-icon" style="background:#ecfeff;">💧</div>
            <div><div class="ib-label">Water Bill Pending</div><div class="ib-value" style="color:#0891b2;"><?= formatCurrency($water_pending) ?></div></div>
        </div>
        <div class="info-box rank">
            <div class="ib-icon" style="background:#faf5ff;">🏆</div>
            <div><div class="ib-label">Payment Ranking</div><div class="ib-value" style="font-size:15px;"><span class="badge <?= $rank['class'] ?>"><?= $rank['icon'] ?> <?= $rank['label'] ?></span></div></div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="two-col">

        <!-- Left: Payments & Bills -->
        <div>
            <!-- Recent Payments -->
            <div class="card" style="margin-bottom:24px;">
                <div class="card-header">
                    <div class="card-title">💳 Recent Rent Payments</div>
                    <a href="payments.php" class="btn btn-sm btn-outline">View All</a>
                </div>
                <div class="table-container">
                    <table>
                        <thead><tr><th>Amount</th><th>Date Paid</th><th>For Month</th><th>Method</th></tr></thead>
                        <tbody>
                        <?php $payments->data_seek(0); while($p = $payments->fetch_assoc()): ?>
                        <tr>
                            <td style="color:#16a34a;font-weight:700;"><?= formatCurrency($p['amount']) ?></td>
                            <td><?= date('d M Y', strtotime($p['payment_date'])) ?></td>
                            <td><span class="badge badge-primary"><?= date('M Y', strtotime($p['payment_for_month'])) ?></span></td>
                            <td><?= ucfirst($p['payment_method']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if ($payments->num_rows === 0): ?>
                        <tr><td colspan="4" class="text-center text-muted" style="padding:20px;">No payment records yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Bills -->
            <div class="card">
                <div class="card-header">
                    <div class="card-title">⚡ Recent Bills</div>
                    <a href="bills.php" class="btn btn-sm btn-outline">View All</a>
                </div>
                <div class="table-container">
                    <table>
                        <thead><tr><th>Type</th><th>Month</th><th>Amount</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php while($b = $bills->fetch_assoc()): ?>
                        <tr>
                            <td><?= $b['bill_type'] === 'electricity' ? '⚡' : '💧' ?> <?= ucfirst($b['bill_type']) ?></td>
                            <td><?= date('M Y', strtotime($b['bill_month'])) ?></td>
                            <td style="font-weight:700;"><?= formatCurrency($b['amount']) ?></td>
                            <td><span class="badge <?= $b['status'] === 'paid' ? 'badge-success' : 'badge-warning' ?>"><?= ucfirst($b['status']) ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right: QR Code + Room Info -->
        <div>
            <!-- QR Code -->
            <?php if ($qr): ?>
            <div class="card" style="margin-bottom:20px;">
                <div class="card-header"><div class="card-title">📱 Pay Rent via QR</div></div>
                <div style="text-align:center;padding:24px;">
                    <?php if(file_exists(UPLOAD_PATH . $qr['image'])): ?>
                    <img src="<?= BASE_URL ?>uploads/<?= $qr['image'] ?>" style="max-width:200px;border:4px solid #22c55e;border-radius:14px;padding:10px;">
                    <p style="margin-top:12px;font-weight:600;color:#166534;"><?= sanitize($qr['title']) ?></p>
                    <p style="font-size:12px;color:#64748b;">Scan with your banking app to pay</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Room Info -->
            <?php if ($tenant['room_number']): ?>
            <div class="card">
                <div class="card-header"><div class="card-title">🚪 My Room</div></div>
                <div class="card-body">
                    <div style="font-size:32px;font-weight:800;color:#2563eb;">Room <?= sanitize($tenant['room_number']) ?></div>
                    <div style="color:#64748b;margin-bottom:14px;"><?= sanitize($tenant['room_type'] ?? '') ?> • Floor <?= $tenant['floor_number'] ?? '' ?></div>
                    <div style="font-size:14px;color:#475569;margin-bottom:14px;"><?= sanitize($tenant['room_desc'] ?? '') ?></div>
                    <?php if ($tenant['features']): ?>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                        <?php foreach(array_filter(explode(',', $tenant['features'])) as $f): ?>
                        <span class="feature-tag"><?= sanitize(trim($f)) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
