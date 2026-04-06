<?php
require_once '../config.php';
requireAdmin();
$page_title = 'Payments';
$db = getDB();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $tenant_id = (int)$_POST['tenant_id'];
        $room_id = (int)$_POST['room_id'];
        $amount = (float)$_POST['amount'];
        $payment_date = $_POST['payment_date'];
        $payment_for_month = $_POST['payment_for_month'] . '-01';
        $payment_method = sanitize($_POST['payment_method']);
        $notes = sanitize($_POST['notes']);
        $receipt = sanitize($_POST['receipt_number']);

        $stmt = $db->prepare("INSERT INTO payments (tenant_id,room_id,amount,payment_date,payment_for_month,payment_method,notes,receipt_number) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->bind_param("iidsssss", $tenant_id,$room_id,$amount,$payment_date,$payment_for_month,$payment_method,$notes,$receipt);
        if ($stmt->execute()) $message = '<div class="alert alert-success">✅ Payment recorded!</div>';
    }
}

if (isset($_GET['delete'])) {
    $db->query("DELETE FROM payments WHERE id=".(int)$_GET['delete']);
    $message = '<div class="alert alert-success">✅ Payment deleted.</div>';
}

$filter_tenant = isset($_GET['tenant_id']) ? (int)$_GET['tenant_id'] : 0;
$where = $filter_tenant ? "WHERE p.tenant_id=$filter_tenant" : '';
$payments = $db->query("SELECT p.*, t.full_name, r.room_number FROM payments p JOIN tenants t ON p.tenant_id=t.id JOIN rooms r ON p.room_id=r.id $where ORDER BY p.payment_date DESC");

$tenants = $db->query("SELECT t.*, r.id as rid, r.room_number, r.monthly_rent FROM tenants t LEFT JOIN rooms r ON t.room_id=r.id WHERE t.status='active'");
$selected_tenant = $filter_tenant ? $db->query("SELECT t.*, r.id as rid, r.room_number FROM tenants t LEFT JOIN rooms r ON t.room_id=r.id WHERE t.id=$filter_tenant")->fetch_assoc() : null;

require_once '../includes/admin_header.php';
?>

<?= $message ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
    <div class="section-title">💰 Payments</div>
    <button class="btn btn-primary" onclick="showModal('addPaymentModal')">➕ Record Payment</button>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">All Payment Records</div>
        <?php if($selected_tenant): ?>
            <span class="badge badge-info">Filtered: <?= sanitize($selected_tenant['full_name']) ?></span>
            <a href="payments.php" class="btn btn-sm btn-secondary">Clear Filter</a>
        <?php endif; ?>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr><th>#</th><th>Tenant</th><th>Room</th><th>Amount</th><th>Payment Date</th><th>For Month</th><th>Method</th><th>Receipt</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php $i=1; while($p = $payments->fetch_assoc()): ?>
            <tr>
                <td><?= $i++ ?></td>
                <td><strong><?= sanitize($p['full_name']) ?></strong></td>
                <td><span class="badge badge-info">Room <?= sanitize($p['room_number']) ?></span></td>
                <td style="color:var(--success);font-weight:700;font-size:15px;"><?= formatCurrency($p['amount']) ?></td>
                <td><?= date('d M Y', strtotime($p['payment_date'])) ?></td>
                <td><span class="badge badge-primary"><?= date('M Y', strtotime($p['payment_for_month'])) ?></span></td>
                <td><?= ucfirst($p['payment_method']) ?></td>
                <td><?= sanitize($p['receipt_number'] ?: '-') ?></td>
                <td>
                    <a href="?delete=<?= $p['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this payment record?')">🗑</a>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Payment Modal -->
<div class="modal-overlay" id="addPaymentModal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">➕ Record Payment</div>
            <button class="close-btn" onclick="hideModal('addPaymentModal')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-grid">
                <div class="form-group" style="grid-column:span 2;">
                    <label>Select Tenant *</label>
                    <select name="tenant_id" id="pay_tenant" class="form-control" required onchange="fillRoomId(this)">
                        <option value="">-- Select Tenant --</option>
                        <?php $tenants->data_seek(0); while($t = $tenants->fetch_assoc()): ?>
                        <option value="<?= $t['id'] ?>" data-room="<?= $t['rid'] ?>">
                            <?= sanitize($t['full_name']) ?> — Room <?= sanitize($t['room_number'] ?: 'N/A') ?> (<?= formatCurrency($t['monthly_rent'] ?? 0) ?>/mo)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <input type="hidden" name="room_id" id="pay_room_id">
                <div class="form-group">
                    <label>Amount (Rs.) *</label>
                    <input type="number" name="amount" class="form-control" step="0.01" required placeholder="Enter amount">
                </div>
                <div class="form-group">
                    <label>Payment Date *</label>
                    <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label>Payment For Month *</label>
                    <input type="month" name="payment_for_month" class="form-control" value="<?= date('Y-m') ?>" required>
                </div>
                <div class="form-group">
                    <label>Payment Method</label>
                    <select name="payment_method" class="form-control">
                        <option value="cash">Cash</option>
                        <option value="online">Online Transfer</option>
                        <option value="qr">QR Code</option>
                        <option value="cheque">Cheque</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Receipt Number</label>
                    <input type="text" name="receipt_number" class="form-control" placeholder="Optional">
                </div>
                <div class="form-group" style="grid-column:span 2;">
                    <label>Notes</label>
                    <textarea name="notes" class="form-control" placeholder="Optional notes..."></textarea>
                </div>
            </div>
            <div style="display:flex;gap:10px;margin-top:20px;">
                <button type="submit" class="btn btn-primary">✅ Record Payment</button>
                <button type="button" class="btn btn-secondary" onclick="hideModal('addPaymentModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function fillRoomId(sel) {
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('pay_room_id').value = opt.dataset.room || '';
}
</script>

<?php require_once '../includes/admin_footer.php'; ?>
