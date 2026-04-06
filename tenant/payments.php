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

       
        $stmt = $db->prepare("INSERT INTO payments (tenant_id, room_id, amount, payment_date, payment_for_month, payment_method, notes, receipt_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
       
        // FIXED: Removed the space in the type string - should be "iidsssss" not "iidsssss"

        $stmt->bind_param("iidsssss", $tenant_id, $room_id, $amount, $payment_date, $payment_for_month, $payment_method, $notes, $receipt);
        
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">✅ Payment recorded successfully!</div>';
        } else {
            $message = '<div class="alert alert-error">❌ Error: ' . $stmt->error . '</div>';
        }
        $stmt->close();
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($db->query("DELETE FROM payments WHERE id=$id")) {
        $message = '<div class="alert alert-success">✅ Payment deleted successfully.</div>';
    } else {
        $message = '<div class="alert alert-error">❌ Error deleting payment.</div>';
    }
}

$filter_tenant = isset($_GET['tenant_id']) ? (int)$_GET['tenant_id'] : 0;
$where = $filter_tenant ? "WHERE p.tenant_id=$filter_tenant" : '';
$payments = $db->query("SELECT p.*, t.full_name, r.room_number FROM payments p JOIN tenants t ON p.tenant_id=t.id JOIN rooms r ON p.room_id=r.id $where ORDER BY p.payment_date DESC");

$tenants = $db->query("SELECT t.*, r.id as rid, r.room_number, r.monthly_rent FROM tenants t LEFT JOIN rooms r ON t.room_id=r.id WHERE t.status='active'");
$selected_tenant = $filter_tenant ? $db->query("SELECT t.*, r.id as rid, r.room_number FROM tenants t LEFT JOIN rooms r ON t.room_id=r.id WHERE t.id=$filter_tenant")->fetch_assoc() : null;

require_once '../includes/admin_header.php';
?>

<style>
:root {
    --success: #10b981;
    --primary: #3b82f6;
    --danger: #ef4444;
    --warning: #f59e0b;
    --info: #06b6d4;
}

.card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    overflow: hidden;
}

.card-header {
    padding: 16px 20px;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.card-title {
    font-size: 18px;
    font-weight: 600;
    color: #1f2937;
}

.table-container {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 12px 16px;
    text-align: left;
    border-bottom: 1px solid #e5e7eb;
}

th {
    background: #f9fafb;
    font-weight: 600;
    color: #374151;
}

tbody tr:hover {
    background: #f9fafb;
}

.badge {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 500;
}

.badge-info {
    background: #dbeafe;
    color: #1e40af;
}

.badge-primary {
    background: #d1fae5;
    color: #065f46;
}

.btn {
    padding: 8px 16px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
    text-decoration: none;
    display: inline-block;
    transition: all 0.2s;
}

.btn-primary {
    background: var(--primary);
    color: white;
}

.btn-primary:hover {
    background: #2563eb;
}

.btn-danger {
    background: var(--danger);
    color: white;
}

.btn-danger:hover {
    background: #dc2626;
}

.btn-sm {
    padding: 4px 10px;
    font-size: 12px;
}

.btn-secondary {
    background: #6b7280;
    color: white;
}

.btn-secondary:hover {
    background: #4b5563;
}

.modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 1000;
    justify-content: center;
    align-items: center;
}

.modal {
    background: white;
    border-radius: 12px;
    padding: 24px;
    max-width: 600px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 12px;
    border-bottom: 1px solid #e5e7eb;
}

.modal-title {
    font-size: 20px;
    font-weight: 600;
}

.close-btn {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #6b7280;
}

.close-btn:hover {
    color: #374151;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.form-group {
    margin-bottom: 0;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #374151;
}

.form-control {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 14px;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
}

textarea.form-control {
    resize: vertical;
    min-height: 60px;
}

.alert {
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.alert-success {
    background: #d1fae5;
    color: #065f46;
    border: 1px solid #a7f3d0;
}

.alert-error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

.section-title {
    font-size: 24px;
    font-weight: bold;
    margin-bottom: 8px;
}
</style>

<?= $message ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
    <div class="section-title">💰 Payments Management</div>
    <button class="btn btn-primary" onclick="showModal('addPaymentModal')">➕ Record Payment</button>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">All Payment Records</div>
        <?php if($selected_tenant): ?>
            <div style="display:flex;gap:10px;align-items:center;">
                <span class="badge badge-info">Filtered: <?= sanitize($selected_tenant['full_name']) ?></span>
                <a href="payments.php" class="btn btn-secondary btn-sm">Clear Filter</a>
            </div>
        <?php endif; ?>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr><th>#</th><th>Tenant</th><th>Room</th><th>Amount</th><th>Payment Date</th><th>For Month</th><th>Method</th><th>Receipt</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php 
            $i = 1; 
            if($payments && $payments->num_rows > 0):
                while($p = $payments->fetch_assoc()): 
            ?>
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
                    <a href="?delete=<?= $p['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this payment record?')">🗑 Delete</a>
                </td>
            </tr>
            <?php 
                endwhile;
            else:
            ?>
                <tr>
                    <td colspan="9" style="text-align:center;padding:40px;">No payment records found.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Payment Modal -->
<div class="modal-overlay" id="addPaymentModal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">➕ Record New Payment</div>
            <button class="close-btn" onclick="hideModal('addPaymentModal')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-grid">
                <div class="form-group" style="grid-column:span 2;">
                    <label>Select Tenant *</label>
                    <select name="tenant_id" id="pay_tenant" class="form-control" required onchange="fillRoomId(this)">
                        <option value="">-- Select Tenant --</option>
                        <?php 
                        if($tenants && $tenants->num_rows > 0):
                            $tenants->data_seek(0); 
                            while($t = $tenants->fetch_assoc()): 
                        ?>
                        <option value="<?= $t['id'] ?>" data-room="<?= $t['rid'] ?? '' ?>" data-rent="<?= $t['monthly_rent'] ?? 0 ?>">
                            <?= sanitize($t['full_name']) ?> — Room <?= sanitize($t['room_number'] ?: 'N/A') ?> (<?= formatCurrency($t['monthly_rent'] ?? 0) ?>/mo)
                        </option>
                        <?php 
                            endwhile;
                        else:
                        ?>
                        <option value="" disabled>No active tenants found</option>
                        <?php endif; ?>
                    </select>
                </div>
                <input type="hidden" name="room_id" id="pay_room_id">
                <div class="form-group">
                    <label>Amount (Rs.) *</label>
                    <input type="number" name="amount" id="pay_amount" class="form-control" step="0.01" required placeholder="Enter amount">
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
                        <option value="cash">💵 Cash</option>
                        <option value="online">💳 Online Transfer</option>
                        <option value="qr">📱 QR Code</option>
                        <option value="cheque">📝 Cheque</option>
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
    const roomId = opt.dataset.room || '';
    const monthlyRent = opt.dataset.rent || 0;
    
    document.getElementById('pay_room_id').value = roomId;
    
    // Optional: Auto-fill amount with monthly rent
    const amountField = document.getElementById('pay_amount');
    if (amountField && !amountField.value) {
        amountField.value = monthlyRent;
    }
}

function showModal(modalId) {
    document.getElementById(modalId).style.display = 'flex';
}

function hideModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal-overlay')) {
        event.target.style.display = 'none';
    }
}
</script>

<?php require_once '../includes/admin_footer.php'; ?>