<?php
require_once '../config.php';
requireAdmin();
$page_title = 'Rooms Management';
$db = getDB();
$message = '';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $room_number = sanitize($_POST['room_number']);
        $room_type = sanitize($_POST['room_type']);
        $floor_number = (int)$_POST['floor_number'];
        $monthly_rent = (float)$_POST['monthly_rent'];
        $description = sanitize($_POST['description']);
        $features = sanitize($_POST['features']);
        $status = sanitize($_POST['status']);
        $max_occupants = (int)$_POST['max_occupants'];

        $image = '';
        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploaded = uploadFile($_FILES['image'], 'rooms');
            if ($uploaded) {
                $image = $uploaded;
            }
        }

        if ($action === 'add') {
            $stmt = $db->prepare("INSERT INTO rooms (room_number, room_type, floor_number, monthly_rent, description, features, image, status, max_occupants) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssidssssi", $room_number, $room_type, $floor_number, $monthly_rent, $description, $features, $image, $status, $max_occupants);
            
            if ($stmt->execute()) {
                $message = '<div class="alert alert-success">✅ Room added successfully!</div>';
            } else {
                $message = '<div class="alert alert-error">❌ Error: ' . $stmt->error . '</div>';
            }
            $stmt->close();
        } else {
            $id = (int)$_POST['room_id'];
            if ($image) {
                $stmt = $db->prepare("UPDATE rooms SET room_number=?, room_type=?, floor_number=?, monthly_rent=?, description=?, features=?, image=?, status=?, max_occupants=? WHERE id=?");
                $stmt->bind_param("ssidssssii", $room_number, $room_type, $floor_number, $monthly_rent, $description, $features, $image, $status, $max_occupants, $id);
            } else {
                $stmt = $db->prepare("UPDATE rooms SET room_number=?, room_type=?, floor_number=?, monthly_rent=?, description=?, features=?, status=?, max_occupants=? WHERE id=?");
                $stmt->bind_param("ssidsssii", $room_number, $room_type, $floor_number, $monthly_rent, $description, $features, $status, $max_occupants, $id);
            }
            
            if ($stmt->execute()) {
                $message = '<div class="alert alert-success">✅ Room updated successfully!</div>';
            } else {
                $message = '<div class="alert alert-error">❌ Error: ' . $stmt->error . '</div>';
            }
            $stmt->close();
        }
    }
}

// Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // First check if room has tenants
    $check = $db->query("SELECT COUNT(*) as count FROM tenants WHERE room_id = $id AND status = 'active'");
    $result = $check->fetch_assoc();
    if ($result['count'] > 0) {
        $message = '<div class="alert alert-error">❌ Cannot delete room with active tenants!</div>';
    } else {
        if ($db->query("DELETE FROM rooms WHERE id=$id")) {
            $message = '<div class="alert alert-success">✅ Room deleted.</div>';
        } else {
            $message = '<div class="alert alert-error">❌ Error deleting room.</div>';
        }
    }
}

// Toggle status
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $room = $db->query("SELECT status FROM rooms WHERE id=$id")->fetch_assoc();
    if ($room) {
        $new_status = $room['status'] === 'available' ? 'maintenance' : 'available';
        $db->query("UPDATE rooms SET status='$new_status' WHERE id=$id");
    }
    redirect(BASE_URL . 'admin/rooms.php');
}

$rooms = $db->query("SELECT r.*, COUNT(t.id) as tenant_count FROM rooms r LEFT JOIN tenants t ON r.id=t.room_id AND t.status='active' GROUP BY r.id ORDER BY r.room_number");

require_once '../includes/admin_header.php';
?>

<?= $message ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
    <div>
        <div class="section-title">🚪 All Rooms</div>
        <p class="text-muted">Manage your rental rooms here.</p>
    </div>
    <button class="btn btn-primary" onclick="showModal('addRoomModal')">➕ Add New Room</button>
</div>

<div class="rooms-grid">
<?php while($room = $rooms->fetch_assoc()): 
    $features_arr = array_filter(explode(',', $room['features']));
    $status_badge = [
        'available' => 'badge-success',
        'occupied' => 'badge-warning',
        'maintenance' => 'badge-danger'
    ][$room['status']] ?? 'badge-secondary';
?>
<div class="room-card">
    <div class="room-card-img">
        <?php if($room['image'] && file_exists(UPLOAD_PATH . $room['image'])): ?>
            <img src="<?= BASE_URL ?>uploads/<?= $room['image'] ?>" alt="Room" style="max-width:100%;height:auto;">
        <?php else: ?>
            <div style="padding:40px;text-align:center;font-size:48px;">🏠</div>
        <?php endif; ?>
        <span class="badge <?= $status_badge ?>" style="position:absolute;top:10px;right:10px;"><?= ucfirst($room['status']) ?></span>
    </div>
    <div class="room-card-body">
        <div style="display:flex;justify-content:space-between;align-items:start;">
            <div>
                <div class="room-number">Room <?= sanitize($room['room_number']) ?></div>
                <div style="font-size:13px;color:#64748b;"><?= sanitize($room['room_type']) ?> • Floor <?= $room['floor_number'] ?></div>
            </div>
            <div class="room-price"><?= formatCurrency($room['monthly_rent']) ?></div>
        </div>
        <div style="margin-top:8px;font-size:13px;color:#64748b;"><?= sanitize($room['description']) ?></div>
        <?php if($features_arr): ?>
        <div class="room-features">
            <?php foreach($features_arr as $f): ?>
            <span class="feature-tag"><?= sanitize(trim($f)) ?></span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div style="margin-top:10px;padding:8px 12px;background:#f8fafc;border-radius:8px;font-size:13px;">
            👥 <strong><?= $room['tenant_count'] ?></strong>/<?= $room['max_occupants'] ?> Tenants
        </div>
    </div>
    <div class="room-card-footer">
        <button class="btn btn-warning btn-sm" onclick='editRoom(<?= json_encode($room) ?>)'>✏️ Edit</button>
        <a href="<?= BASE_URL ?>admin/room_tenants.php?room_id=<?= $room['id'] ?>" class="btn btn-info btn-sm">👥 Tenants</a>
        <a href="<?= BASE_URL ?>admin/rooms.php?delete=<?= $room['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this room?')">🗑️</a>
    </div>
</div>
<?php endwhile; ?>
</div>

<!-- Add Room Modal -->
<div class="modal-overlay" id="addRoomModal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">➕ Add New Room</div>
            <button class="close-btn" onclick="hideModal('addRoomModal')">✕</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add">
            <div class="form-grid">
                <div class="form-group">
                    <label>Room Number *</label>
                    <input type="text" name="room_number" class="form-control" placeholder="e.g. 101" required>
                </div>
                <div class="form-group">
                    <label>Room Type</label>
                    <select name="room_type" class="form-control">
                        <option>Single</option><option>Double</option><option>1BHK</option>
                        <option>2BHK</option><option>3BHK</option><option>Studio</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Floor Number</label>
                    <input type="number" name="floor_number" class="form-control" value="1" min="1">
                </div>
                <div class="form-group">
                    <label>Monthly Rent (Rs.) *</label>
                    <input type="number" name="monthly_rent" class="form-control" placeholder="5000" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Max Occupants</label>
                    <input type="number" name="max_occupants" class="form-control" value="1" min="1">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="available">Available</option>
                        <option value="occupied">Occupied</option>
                        <option value="maintenance">Maintenance</option>
                    </select>
                </div>
                <div class="form-group" style="grid-column:span 2;">
                    <label>Features (comma separated)</label>
                    <input type="text" name="features" class="form-control" placeholder="WiFi,Attached Bathroom,Balcony,Parking">
                </div>
                <div class="form-group" style="grid-column:span 2;">
                    <label>Description</label>
                    <textarea name="description" class="form-control" placeholder="Room description..."></textarea>
                </div>
                <div class="form-group" style="grid-column:span 2;">
                    <label>Room Image</label>
                    <input type="file" name="image" class="form-control" accept="image/*" onchange="previewImage(this,'addPreview')">
                    <img id="addPreview" class="img-preview" style="display:none;">
                </div>
            </div>
            <div style="display:flex;gap:10px;margin-top:20px;">
                <button type="submit" class="btn btn-primary">✅ Add Room</button>
                <button type="button" class="btn btn-secondary" onclick="hideModal('addRoomModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Room Modal -->
<div class="modal-overlay" id="editRoomModal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">✏️ Edit Room</div>
            <button class="close-btn" onclick="hideModal('editRoomModal')">✕</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="room_id" id="edit_room_id">
            <div class="form-grid">
                <div class="form-group">
                    <label>Room Number *</label>
                    <input type="text" name="room_number" id="edit_room_number" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Room Type</label>
                    <select name="room_type" id="edit_room_type" class="form-control">
                        <option>Single</option><option>Double</option><option>1BHK</option>
                        <option>2BHK</option><option>3BHK</option><option>Studio</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Floor Number</label>
                    <input type="number" name="floor_number" id="edit_floor_number" class="form-control" min="1">
                </div>
                <div class="form-group">
                    <label>Monthly Rent (Rs.) *</label>
                    <input type="number" name="monthly_rent" id="edit_monthly_rent" class="form-control" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Max Occupants</label>
                    <input type="number" name="max_occupants" id="edit_max_occupants" class="form-control" min="1">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="edit_status" class="form-control">
                        <option value="available">Available</option>
                        <option value="occupied">Occupied</option>
                        <option value="maintenance">Maintenance</option>
                    </select>
                </div>
                <div class="form-group" style="grid-column:span 2;">
                    <label>Features (comma separated)</label>
                    <input type="text" name="features" id="edit_features" class="form-control">
                </div>
                <div class="form-group" style="grid-column:span 2;">
                    <label>Description</label>
                    <textarea name="description" id="edit_description" class="form-control"></textarea>
                </div>
                <div class="form-group" style="grid-column:span 2;">
                    <label>Change Image (optional)</label>
                    <input type="file" name="image" class="form-control" accept="image/*" onchange="previewImage(this,'editPreview')">
                    <img id="editPreview" class="img-preview" style="display:none;">
                </div>
            </div>
            <div style="display:flex;gap:10px;margin-top:20px;">
                <button type="submit" class="btn btn-warning">💾 Update Room</button>
                <button type="button" class="btn btn-secondary" onclick="hideModal('editRoomModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function editRoom(room) {
    document.getElementById('edit_room_id').value = room.id;
    document.getElementById('edit_room_number').value = room.room_number;
    document.getElementById('edit_room_type').value = room.room_type;
    document.getElementById('edit_floor_number').value = room.floor_number;
    document.getElementById('edit_monthly_rent').value = room.monthly_rent;
    document.getElementById('edit_max_occupants').value = room.max_occupants;
    document.getElementById('edit_status').value = room.status;
    document.getElementById('edit_features').value = room.features || '';
    document.getElementById('edit_description').value = room.description || '';
    showModal('editRoomModal');
}

function showModal(modalId) {
    document.getElementById(modalId).style.display = 'flex';
}

function hideModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

function previewImage(input, previewId) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var preview = document.getElementById(previewId);
            preview.style.display = 'block';
            preview.src = e.target.result;
            preview.style.maxWidth = '200px';
            preview.style.marginTop = '10px';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<style>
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
    max-width: 800px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.close-btn {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.form-group {
    margin-bottom: 16px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
}

.form-control {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
}

.rooms-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 24px;
    margin-top: 20px;
}

.room-card {
    border: 1px solid #e0e0e0;
    border-radius: 12px;
    overflow: hidden;
    background: white;
}

.room-card-img {
    position: relative;
    background: #f5f5f5;
    min-height: 150px;
}

.room-card-body {
    padding: 16px;
}

.room-card-footer {
    padding: 12px 16px;
    border-top: 1px solid #e0e0e0;
    display: flex;
    gap: 8px;
}

.btn {
    padding: 8px 16px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
}

.btn-primary {
    background: #3b82f6;
    color: white;
}

.btn-warning {
    background: #f59e0b;
    color: white;
}

.btn-danger {
    background: #ef4444;
    color: white;
}

.btn-info {
    background: #06b6d4;
    color: white;
}

.btn-sm {
    padding: 4px 12px;
    font-size: 12px;
}

.alert {
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.alert-success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #86efac;
}

.alert-error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fca5a5;
}

.badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
}

.badge-success { background: #22c55e; color: white; }
.badge-warning { background: #f59e0b; color: white; }
.badge-danger { background: #ef4444; color: white; }

.room-features {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin: 12px 0;
}

.feature-tag {
    background: #f0f0f0;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 11px;
}

.room-price {
    font-size: 18px;
    font-weight: bold;
    color: #3b82f6;
}

.section-title {
    font-size: 24px;
    font-weight: bold;
    margin-bottom: 8px;
}

.text-muted {
    color: #6b7280;
}
</style>

<?php require_once '../includes/admin_footer.php'; ?>