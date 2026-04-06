<?php
require_once '../config.php';
requireAdmin();
$page_title = 'Bills Management';
$db = getDB();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $tenant_id = (int)$_POST['tenant_id'];
        $room_id = (int)$_POST['room_id'];
        $bill_type = sanitize($_POST['bill_type']);
        $bill_month = $_POST['bill_month'] . '-01';
        $amount = (float)$_POST['amount'];
        $units = (float)($_POST['units_consumed'] ?: 0);
        $notes = sanitize($_POST['notes']);
        $stmt = $db->prepare("INSERT INTO bills (tenant_id,room_id,bill_type,bill_month,amount,units_consumed,notes) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param("iissdds", $tenant_id,$room_id,$bill_type,$bill_month,$amount,$units,$notes);
        if ($stmt->execute()) $message = '<div class="alert alert-success">✅ Bill added!</div>';
    }
    if ($action === 'mark_paid') {
        $id = (int)$_POST['bill_id'];
        $paid_date = $_POST['paid_date'];
        $db->query("UPDATE bills SET status='paid', paid_date='$paid_date' WHERE id=$id");
        $message = '<div class="alert alert-success">✅ Bill marked as paid!</div>';
    }
}

if (isset($_GET['delete'])) {
    $db->query("DELETE FROM bills WHERE id=".(int)$_GET['delete']);
    redirect(BASE_URL . 'admin/bills.php');
}

$filter = isset($_GET['tenant_id']) ? (int)$_GET['tenant_id'] : 0;
$where = $filter ? "WHERE b.tenant_id=$filter" : '';
$bills = $db->query("SELECT b.*, t.full_name, r.room_number FROM bills b JOIN tenants t ON b.tenant_id=t.id JOIN rooms r ON b.room_id=r.id $where ORDER BY b.bill_month DESC, b.created_at DESC");
$tenants = $db->query("SELECT t.*, r.id as rid, r.room_number FROM tenants t LEFT JOIN rooms r ON t.room_id=r.id WHERE t.status='active'");

require_once '../includes/admin_header.php';
?>

<?= $message ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
    <div class="section-title">⚡ Bills</div>
    <button class="btn btn-primary" onclick="showModal('addBillModal')">➕ Add Bill</button>
</div>

<div class="card">
    <div class="table-container">
        <table>
            <thead>
                <tr><th>Tenant</th><th>Room</th><th>Type</th><th>Month</th><th>Units</th><th>Amount</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php while($b = $bills->fetch_assoc()): ?>
            <tr>
                <td><strong><?= sanitize($b['full_name']) ?></strong></td>
                <td><span class="badge badge-info">Room <?= sanitize($b['room_number']) ?></span></td>
                <td><?= $b['bill_type'] === 'electricity' ? '⚡ Electricity' : ($b['bill_type'] === 'water' ? '💧 Water' : '📦 Other') ?></td>
                <td><?= date('M Y', strtotime($b['bill_month'])) ?></td>
                <td><?= $b['units_consumed'] ?: '-' ?></td>
                <td style="font-weight:700;"><?= formatCurrency($b['amount']) ?></td>
                <td>
                    <?php if($b['status'] === 'paid'): ?>
                        <span class="badge badge-success">✅ Paid</span>
                        <div style="font-size:11px;color:#64748b;"><?= date('d M Y', strtotime($b['paid_date'])) ?></div>
                    <?php else: ?>
                        <span class="badge badge-warning">⏳ Pending</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if($b['status'] !== 'paid'): ?>
                    <button class="btn btn-success btn-sm" onclick="markPaid(<?= $b['id'] ?>)">✅ Mark Paid</button>
                    <?php endif; ?>
                    <a href="?delete=<?= $b['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete?')">🗑</a>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Bill Modal -->
<div class="modal-overlay" id="addBillModal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">➕ Add Bill</div>
            <button class="close-btn" onclick="hideModal('addBillModal')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-grid">
                <div class="form-group" style="grid-column:span 2;">
                    <label>Select Tenant *</label>
                    <select name="tenant_id" class="form-control" required onchange="fillBillRoom(this)">
                        <option value="">-- Select Tenant --</option>
                        <?php $tenants->data_seek(0); while($t = $tenants->fetch_assoc()): ?>
                        <option value="<?= $t['id'] ?>" data-room="<?= $t['rid'] ?>"><?= sanitize($t['full_name']) ?> — Room <?= sanitize($t['room_number'] ?: 'N/A') ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <input type="hidden" name="room_id" id="bill_room_id">
                <div class="form-group">
                    <label>Bill Type</label>
                    <select name="bill_type" class="form-control">
                        <option value="electricity">⚡ Electricity</option>
                        <option value="water">💧 Water</option>
                        <option value="other">📦 Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Bill Month</label>
                    <input type="month" name="bill_month" class="form-control" value="<?= date('Y-m') ?>" required>
                </div>
                <div class="form-group">
                    <label>Units Consumed</label>
                    <input type="number" name="units_consumed" class="form-control" step="0.01" placeholder="Optional">
                </div>
                <div class="form-group">
                    <label>Amount (Rs.) *</label>
                    <input type="number" name="amount" class="form-control" step="0.01" required>
                </div>
                <div class="form-group" style="grid-column:span 2;">
                    <label>Notes</label>
                    <textarea name="notes" class="form-control"></textarea>
                </div>
            </div>
            <div style="display:flex;gap:10px;margin-top:20px;">
                <button type="submit" class="btn btn-primary">✅ Add Bill</button>
                <button type="button" class="btn btn-secondary" onclick="hideModal('addBillModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Mark Paid Modal -->
<div class="modal-overlay" id="markPaidModal">
    <div class="modal" style="max-width:360px;">
        <div class="modal-header">
            <div class="modal-title">✅ Mark as Paid</div>
            <button class="close-btn" onclick="hideModal('markPaidModal')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="mark_paid">
            <input type="hidden" name="bill_id" id="mpaid_id">
            <div class="form-group mb-4">
                <label>Paid Date</label>
                <input type="date" name="paid_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <button type="submit" class="btn btn-success">✅ Confirm</button>
        </form>
    </div>
</div>

<script>
function fillBillRoom(sel) {
    document.getElementById('bill_room_id').value = sel.options[sel.selectedIndex].dataset.room || '';
}
function markPaid(id) {
    document.getElementById('mpaid_id').value = id;
    showModal('markPaidModal');
}
</script>

<?php require_once '../includes/admin_footer.php'; ?>
