<?php
require_once '../config.php';
requireAdmin();
$page_title = 'Tenants Management';
$db = getDB();
$message = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $full_name = sanitize($_POST['full_name']);
        $username = sanitize($_POST['username']);
        $phone = sanitize($_POST['phone']);
        $email = sanitize($_POST['email']);
        $address = sanitize($_POST['address']);
        $room_id = (int)$_POST['room_id'];
        $move_in_date = $_POST['move_in_date'];
        $advance_payment = (float)$_POST['advance_payment'];

        $profile_image = '';
        $citizenship_image = '';
        if (!empty($_FILES['profile_image']['name'])) {
            $up = uploadFile($_FILES['profile_image'], 'tenants');
            if ($up) $profile_image = $up;
        }
        if (!empty($_FILES['citizenship_id_image']['name'])) {
            $up = uploadFile($_FILES['citizenship_id_image'], 'tenants');
            if ($up) $citizenship_image = $up;
        }

        if ($action === 'add') {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO tenants (full_name,username,password,phone,email,address,profile_image,citizenship_id_image,room_id,move_in_date,advance_payment) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param("ssssssssisd", $full_name,$username,$password,$phone,$email,$address,$profile_image,$citizenship_image,$room_id,$move_in_date,$advance_payment);
            if ($stmt->execute()) {
                // Mark room as occupied
                if ($room_id) $db->query("UPDATE rooms SET status='occupied' WHERE id=$room_id");
                $message = '<div class="alert alert-success">✅ Tenant added successfully!</div>';
            } else {
                $message = '<div class="alert alert-error">❌ Error: Username may already exist.</div>';
            }
        } else {
            $id = (int)$_POST['tenant_id'];
            $old = $db->query("SELECT room_id FROM tenants WHERE id=$id")->fetch_assoc();

            if ($profile_image && $citizenship_image) {
                $stmt = $db->prepare("UPDATE tenants SET full_name=?,username=?,phone=?,email=?,address=?,profile_image=?,citizenship_id_image=?,room_id=?,move_in_date=?,advance_payment=? WHERE id=?");
                $stmt->bind_param("sssssssisdi", $full_name,$username,$phone,$email,$address,$profile_image,$citizenship_image,$room_id,$move_in_date,$advance_payment,$id);
            } elseif ($profile_image) {
                $stmt = $db->prepare("UPDATE tenants SET full_name=?,username=?,phone=?,email=?,address=?,profile_image=?,room_id=?,move_in_date=?,advance_payment=? WHERE id=?");
                $stmt->bind_param("ssssssisdi", $full_name,$username,$phone,$email,$address,$profile_image,$room_id,$move_in_date,$advance_payment,$id);
            } else {
                $stmt = $db->prepare("UPDATE tenants SET full_name=?,username=?,phone=?,email=?,address=?,room_id=?,move_in_date=?,advance_payment=? WHERE id=?");
                $stmt->bind_param("sssssisdi", $full_name,$username,$phone,$email,$address,$room_id,$move_in_date,$advance_payment,$id);
            }
            if ($stmt->execute()) {
                if ($old && $old['room_id'] !== $room_id) {
                    if ($old['room_id']) $db->query("UPDATE rooms SET status='available' WHERE id=".$old['room_id']);
                    if ($room_id) $db->query("UPDATE rooms SET status='occupied' WHERE id=$room_id");
                }
                $message = '<div class="alert alert-success">✅ Tenant updated!</div>';
            }
        }
    }

    if (($_POST['action'] ?? '') === 'reset_password') {
        $id = (int)$_POST['tenant_id'];
        $new_pass = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
        $db->query("UPDATE tenants SET password='$new_pass' WHERE id=$id");
        $message = '<div class="alert alert-success">✅ Password reset successfully!</div>';
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $t = $db->query("SELECT room_id FROM tenants WHERE id=$id")->fetch_assoc();
    $db->query("DELETE FROM tenants WHERE id=$id");
    if ($t && $t['room_id']) {
        $count = $db->query("SELECT COUNT(*) as c FROM tenants WHERE room_id=".$t['room_id']." AND status='active'")->fetch_assoc()['c'];
        if ($count == 0) $db->query("UPDATE rooms SET status='available' WHERE id=".$t['room_id']);
    }
    $message = '<div class="alert alert-success">✅ Tenant removed.</div>';
}

if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $t = $db->query("SELECT status FROM tenants WHERE id=$id")->fetch_assoc();
    $new = $t['status'] === 'active' ? 'inactive' : 'active';
    $db->query("UPDATE tenants SET status='$new' WHERE id=$id");
    redirect(BASE_URL . 'admin/tenants.php');
}

$search = sanitize($_GET['search'] ?? '');
$where = $search ? "WHERE t.full_name LIKE '%$search%' OR t.phone LIKE '%$search%' OR r.room_number LIKE '%$search%'" : '';
$tenants = $db->query("SELECT t.*, r.room_number, r.monthly_rent FROM tenants t LEFT JOIN rooms r ON t.room_id=r.id $where ORDER BY t.created_at DESC");
$rooms = $db->query("SELECT * FROM rooms ORDER BY room_number");

require_once '../includes/admin_header.php';
?>

<?= $message ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
    <div>
        <div class="section-title">👥 Tenants</div>
        <p class="text-muted">Manage all tenants and their information.</p>
    </div>
    <div style="display:flex;gap:10px;">
        <form method="GET" style="display:flex;gap:8px;">
            <input type="text" name="search" class="form-control" placeholder="Search tenant..." value="<?= htmlspecialchars($search) ?>" style="width:220px;">
            <button type="submit" class="btn btn-secondary">🔍</button>
        </form>
        <button class="btn btn-primary" onclick="showModal('addTenantModal')">➕ Add Tenant</button>
    </div>
</div>

<div class="card">
    <div class="table-container">
        <table>
            <thead>
                <tr><th>Photo</th><th>Name / Contact</th><th>Room</th><th>Move In</th><th>Advance</th><th>Balance</th><th>Rank</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php while($t = $tenants->fetch_assoc()): 
                $paid_total = $db->query("SELECT COALESCE(SUM(amount),0) as s FROM payments WHERE tenant_id=".$t['id'])->fetch_assoc()['s'];
                $total_paid = $paid_total + $t['advance_payment'];
                $months_stayed = $t['move_in_date'] ? max(0, floor((time() - strtotime($t['move_in_date'])) / (30*24*3600))) : 0;
                $total_due = $months_stayed * ($t['monthly_rent'] ?? 0);
                $balance = max(0, $total_due - $total_paid);
                $pending_months = $t['monthly_rent'] > 0 ? round($balance / $t['monthly_rent']) : 0;
                $rank = getPaymentRanking($pending_months);
            ?>
            <tr>
                <td>
                    <?php if($t['profile_image'] && file_exists(UPLOAD_PATH.$t['profile_image'])): ?>
                        <img src="<?= BASE_URL ?>uploads/<?= $t['profile_image'] ?>" class="avatar" style="width:42px;height:42px;">
                    <?php else: ?>
                        <div class="avatar"><?= strtoupper(substr($t['full_name'],0,1)) ?></div>
                    <?php endif; ?>
                </td>
                <td>
                    <strong><?= sanitize($t['full_name']) ?></strong><br>
                    <small class="text-muted">📞 <?= sanitize($t['phone']) ?></small><br>
                    <small class="text-muted">@<?= sanitize($t['username']) ?></small>
                </td>
                <td><?= $t['room_number'] ? '<span class="badge badge-info">Room '.$t['room_number'].'</span>' : '-' ?></td>
                <td><?= $t['move_in_date'] ? date('d M Y', strtotime($t['move_in_date'])) : '-' ?></td>
                <td style="color:var(--success);font-weight:600;"><?= formatCurrency($t['advance_payment']) ?></td>
                <td style="color:<?= $balance>0?'var(--danger)':'var(--success)' ?>;font-weight:600;"><?= formatCurrency($balance) ?></td>
                <td><span class="badge <?= $rank['class'] ?>"><?= $rank['icon'] ?> <?= $rank['label'] ?></span></td>
                <td><span class="badge <?= $t['status']==='active'?'badge-success':'badge-danger' ?>"><?= ucfirst($t['status']) ?></span></td>
                <td>
                    <div style="display:flex;gap:4px;flex-wrap:wrap;">
                        <button class="btn btn-warning btn-sm" onclick='editTenant(<?= json_encode($t) ?>)'>✏️</button>
                        <a href="<?= BASE_URL ?>admin/tenant_detail.php?id=<?= $t['id'] ?>" class="btn btn-info btn-sm">👁</a>
                        <button class="btn btn-secondary btn-sm" onclick="resetPwd(<?= $t['id'] ?>)">🔑</button>
                        <a href="?delete=<?= $t['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete tenant?')">🗑</a>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Tenant Modal -->
<div class="modal-overlay" id="addTenantModal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">➕ Add New Tenant</div>
            <button class="close-btn" onclick="hideModal('addTenantModal')">✕</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add">
            <div class="form-grid">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Phone *</label>
                    <input type="text" name="phone" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control">
                </div>
                <div class="form-group">
                    <label>Assign Room</label>
                    <select name="room_id" class="form-control">
                        <option value="0">-- No Room --</option>
                        <?php $rooms->data_seek(0); while($r = $rooms->fetch_assoc()): ?>
                        <option value="<?= $r['id'] ?>"><?= sanitize($r['room_number']) ?> (<?= sanitize($r['room_type']) ?>) - <?= formatCurrency($r['monthly_rent']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Move In Date</label>
                    <input type="date" name="move_in_date" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label>Advance Payment (Rs.)</label>
                    <input type="number" name="advance_payment" class="form-control" value="0" step="0.01">
                </div>
                <div class="form-group" style="grid-column:span 2;">
                    <label>Address</label>
                    <textarea name="address" class="form-control"></textarea>
                </div>
                <div class="form-group">
                    <label>Profile Image</label>
                    <input type="file" name="profile_image" class="form-control" accept="image/*" onchange="previewImage(this,'addProfilePrev')">
                    <img id="addProfilePrev" class="img-preview" style="display:none;">
                </div>
                <div class="form-group">
                    <label>Citizenship ID Image</label>
                    <input type="file" name="citizenship_id_image" class="form-control" accept="image/*" onchange="previewImage(this,'addCitizenPrev')">
                    <img id="addCitizenPrev" class="img-preview" style="display:none;">
                </div>
            </div>
            <div style="display:flex;gap:10px;margin-top:20px;">
                <button type="submit" class="btn btn-primary">✅ Add Tenant</button>
                <button type="button" class="btn btn-secondary" onclick="hideModal('addTenantModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Tenant Modal -->
<div class="modal-overlay" id="editTenantModal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">✏️ Edit Tenant</div>
            <button class="close-btn" onclick="hideModal('editTenantModal')">✕</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="tenant_id" id="edit_tid">
            <div class="form-grid">
                <div class="form-group"><label>Full Name</label><input type="text" name="full_name" id="et_name" class="form-control" required></div>
                <div class="form-group"><label>Username</label><input type="text" name="username" id="et_username" class="form-control" required></div>
                <div class="form-group"><label>Phone</label><input type="text" name="phone" id="et_phone" class="form-control" required></div>
                <div class="form-group"><label>Email</label><input type="email" name="email" id="et_email" class="form-control"></div>
                <div class="form-group">
                    <label>Assign Room</label>
                    <select name="room_id" id="et_room" class="form-control">
                        <option value="0">-- No Room --</option>
                        <?php $rooms->data_seek(0); while($r = $rooms->fetch_assoc()): ?>
                        <option value="<?= $r['id'] ?>"><?= sanitize($r['room_number']) ?> - <?= formatCurrency($r['monthly_rent']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group"><label>Move In Date</label><input type="date" name="move_in_date" id="et_movein" class="form-control"></div>
                <div class="form-group"><label>Advance Payment</label><input type="number" name="advance_payment" id="et_advance" class="form-control" step="0.01"></div>
                <div class="form-group" style="grid-column:span 2;"><label>Address</label><textarea name="address" id="et_address" class="form-control"></textarea></div>
                <div class="form-group"><label>New Profile Image</label><input type="file" name="profile_image" class="form-control" accept="image/*"></div>
                <div class="form-group"><label>New Citizenship Image</label><input type="file" name="citizenship_id_image" class="form-control" accept="image/*"></div>
            </div>
            <div style="display:flex;gap:10px;margin-top:20px;">
                <button type="submit" class="btn btn-warning">💾 Update</button>
                <button type="button" class="btn btn-secondary" onclick="hideModal('editTenantModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal-overlay" id="resetPwdModal">
    <div class="modal" style="max-width:400px;">
        <div class="modal-header">
            <div class="modal-title">🔑 Reset Password</div>
            <button class="close-btn" onclick="hideModal('resetPwdModal')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="tenant_id" id="reset_tid">
            <div class="form-group mb-4">
                <label>New Password</label>
                <input type="password" name="new_password" class="form-control" required minlength="6">
            </div>
            <button type="submit" class="btn btn-warning">Reset Password</button>
        </form>
    </div>
</div>

<script>
function editTenant(t) {
    document.getElementById('edit_tid').value = t.id;
    document.getElementById('et_name').value = t.full_name;
    document.getElementById('et_username').value = t.username;
    document.getElementById('et_phone').value = t.phone;
    document.getElementById('et_email').value = t.email || '';
    document.getElementById('et_room').value = t.room_id || 0;
    document.getElementById('et_movein').value = t.move_in_date || '';
    document.getElementById('et_advance').value = t.advance_payment || 0;
    document.getElementById('et_address').value = t.address || '';
    showModal('editTenantModal');
}
function resetPwd(id) {
    document.getElementById('reset_tid').value = id;
    showModal('resetPwdModal');
}
</script>

<?php require_once '../includes/admin_footer.php'; ?>
