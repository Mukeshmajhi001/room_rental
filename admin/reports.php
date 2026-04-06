<?php
require_once '../config.php';
requireAdmin();
$page_title = 'Reports & Analytics';
$db = getDB();

$month = $_GET['month'] ?? date('Y-m');
$month_start = $month . '-01';
$month_end = date('Y-m-t', strtotime($month_start));

// Monthly collections
$collected = $db->query("SELECT COALESCE(SUM(amount),0) as s FROM payments WHERE payment_date BETWEEN '$month_start' AND '$month_end'")->fetch_assoc()['s'];

// Total expected from active tenants
$expected = $db->query("SELECT COALESCE(SUM(r.monthly_rent),0) as s FROM tenants t JOIN rooms r ON t.room_id=r.id WHERE t.status='active'")->fetch_assoc()['s'];

// Total pending across all active tenants
$all_pending = 0;
$tenants_res = $db->query("SELECT t.*, r.monthly_rent FROM tenants t JOIN rooms r ON t.room_id=r.id WHERE t.status='active'");
while($t = $tenants_res->fetch_assoc()) {
    $paid = $db->query("SELECT COALESCE(SUM(amount),0) as s FROM payments WHERE tenant_id=".$t['id'])->fetch_assoc()['s'];
    $total_paid = $paid + $t['advance_payment'];
    $months_stayed = $t['move_in_date'] ? max(0, floor((time() - strtotime($t['move_in_date'])) / (30*24*3600))) : 0;
    $due = $months_stayed * $t['monthly_rent'];
    $all_pending += max(0, $due - $total_paid);
}

// Rankings count
$ranks = ['Very Good' => 0, 'Good' => 0, 'Bad' => 0, 'Very Bad' => 0, 'Paid' => 0];
$tenants_res2 = $db->query("SELECT t.*, r.monthly_rent FROM tenants t JOIN rooms r ON t.room_id=r.id WHERE t.status='active'");
while($t = $tenants_res2->fetch_assoc()) {
    $paid = $db->query("SELECT COALESCE(SUM(amount),0) as s FROM payments WHERE tenant_id=".$t['id'])->fetch_assoc()['s'];
    $total_paid = $paid + $t['advance_payment'];
    $months_stayed = $t['move_in_date'] ? max(0, floor((time() - strtotime($t['move_in_date'])) / (30*24*3600))) : 0;
    $due = $months_stayed * $t['monthly_rent'];
    $balance = max(0, $due - $total_paid);
    $pm = $t['monthly_rent'] > 0 ? round($balance / $t['monthly_rent']) : 0;
    $rank = getPaymentRanking($pm);
    if(isset($ranks[$rank['label']])) $ranks[$rank['label']]++;
}

// Monthly trend
$trend = $db->query("SELECT DATE_FORMAT(payment_date,'%Y-%m') as mo, SUM(amount) as total FROM payments GROUP BY mo ORDER BY mo DESC LIMIT 6");

// Pending bills
$pending_bills = $db->query("SELECT COALESCE(SUM(amount),0) as s FROM bills WHERE status='pending'")->fetch_assoc()['s'];

require_once '../includes/admin_header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
    <div class="section-title">📈 Reports & Analytics</div>
    <form method="GET" style="display:flex;gap:8px;align-items:center;">
        <label style="font-size:13px;font-weight:600;">Filter Month:</label>
        <input type="month" name="month" class="form-control" value="<?= $month ?>" style="width:160px;">
        <button type="submit" class="btn btn-primary btn-sm">Go</button>
    </form>
</div>

<!-- Summary Stats -->
<div class="stats-grid">
    <div class="stat-card green">
        <div class="stat-icon">💰</div>
        <div class="stat-info"><div class="label">Collected This Month</div><div class="value" style="font-size:18px;"><?= formatCurrency($collected) ?></div></div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon">📋</div>
        <div class="stat-info"><div class="label">Expected Monthly</div><div class="value" style="font-size:18px;"><?= formatCurrency($expected) ?></div></div>
    </div>
    <div class="stat-card red">
        <div class="stat-icon">⚠️</div>
        <div class="stat-info"><div class="label">Total Pending</div><div class="value" style="font-size:18px;"><?= formatCurrency($all_pending) ?></div></div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon">⚡</div>
        <div class="stat-info"><div class="label">Pending Bills</div><div class="value" style="font-size:18px;"><?= formatCurrency($pending_bills) ?></div></div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px;">
    <!-- Payment Ranking Distribution -->
    <div class="card">
        <div class="card-header"><div class="card-title">🏆 Payment Ranking Distribution</div></div>
        <div class="card-body">
            <?php foreach($ranks as $label => $count): 
                $r = getPaymentRanking($label === 'Very Good' ? 1 : ($label === 'Good' ? 2 : ($label === 'Bad' ? 3 : ($label === 'Very Bad' ? 5 : 0))));
                $total_t = array_sum($ranks);
                $pct = $total_t > 0 ? round($count/$total_t*100) : 0;
            ?>
            <div style="margin-bottom:16px;">
                <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                    <span style="font-size:13px;font-weight:600;"><?= $label ?></span>
                    <span style="font-size:13px;"><?= $count ?> tenants (<?= $pct ?>%)</span>
                </div>
                <div style="background:#f1f5f9;border-radius:50px;height:10px;overflow:hidden;">
                    <div style="height:100%;border-radius:50px;width:<?= $pct ?>%;background:<?= $label==='Very Good'?'#3b82f6':($label==='Good'?'#22c55e':($label==='Bad'?'#f97316':($label==='Very Bad'?'#ef4444':'#8b5cf6'))) ?>;transition:width 0.5s;"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Monthly Trend -->
    <div class="card">
        <div class="card-header"><div class="card-title">📊 Monthly Collection Trend</div></div>
        <div class="card-body">
            <?php $trend_data = []; while($t = $trend->fetch_assoc()) $trend_data[] = $t; 
            $max_val = max(array_column($trend_data, 'total') ?: [1]);
            foreach(array_reverse($trend_data) as $td): 
                $pct = round($td['total']/$max_val*100);
            ?>
            <div style="margin-bottom:14px;">
                <div style="display:flex;justify-content:space-between;margin-bottom:5px;font-size:13px;">
                    <span><?= date('M Y', strtotime($td['mo'].'-01')) ?></span>
                    <strong><?= formatCurrency($td['total']) ?></strong>
                </div>
                <div style="background:#f1f5f9;border-radius:50px;height:10px;">
                    <div style="height:100%;border-radius:50px;width:<?= $pct ?>%;background:linear-gradient(90deg,var(--primary),var(--secondary));"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Detailed Tenant Status -->
<div class="card">
    <div class="card-header"><div class="card-title">📋 Tenant Payment Status Report</div></div>
    <div class="table-container">
        <table>
            <thead><tr><th>Tenant</th><th>Room</th><th>Monthly Rent</th><th>Months Stayed</th><th>Total Due</th><th>Total Paid</th><th>Balance</th><th>Ranking</th></tr></thead>
            <tbody>
            <?php 
            $tenants_r = $db->query("SELECT t.*, r.room_number, r.monthly_rent FROM tenants t JOIN rooms r ON t.room_id=r.id WHERE t.status='active' ORDER BY t.full_name");
            while($t = $tenants_r->fetch_assoc()):
                $paid = $db->query("SELECT COALESCE(SUM(amount),0) as s FROM payments WHERE tenant_id=".$t['id'])->fetch_assoc()['s'];
                $total_paid = $paid + $t['advance_payment'];
                $months_stayed = $t['move_in_date'] ? max(0, floor((time() - strtotime($t['move_in_date'])) / (30*24*3600))) : 0;
                $due = $months_stayed * $t['monthly_rent'];
                $balance = max(0, $due - $total_paid);
                $pm = $t['monthly_rent'] > 0 ? round($balance / $t['monthly_rent']) : 0;
                $rank = getPaymentRanking($pm);
            ?>
            <tr>
                <td><strong><?= sanitize($t['full_name']) ?></strong></td>
                <td>Room <?= sanitize($t['room_number']) ?></td>
                <td><?= formatCurrency($t['monthly_rent']) ?></td>
                <td><?= $months_stayed ?></td>
                <td><?= formatCurrency($due) ?></td>
                <td style="color:var(--success);"><?= formatCurrency($total_paid) ?></td>
                <td style="color:<?= $balance>0?'var(--danger)':'var(--success)' ?>;font-weight:700;"><?= formatCurrency($balance) ?></td>
                <td><span class="badge <?= $rank['class'] ?>"><?= $rank['icon'] ?> <?= $rank['label'] ?></span></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/admin_footer.php'; ?>
