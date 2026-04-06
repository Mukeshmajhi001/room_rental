<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'room_rental_db');

// Site Configuration
define('SITE_NAME', 'RoomRent Manager');
define('BASE_URL', 'http://localhost/room_rental/');
define('UPLOAD_PATH', __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR);

// Session Start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection
function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }
        $conn->set_charset("utf8mb4");
    }
    return $conn;
}

// Helper Functions
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function isTenantLoggedIn() {
    return isset($_SESSION['tenant_id']) && !empty($_SESSION['tenant_id']);
}

function requireAdmin() {
    if (!isAdminLoggedIn()) {
        redirect(BASE_URL . 'admin/login.php');
    }
}

function requireTenant() {
    if (!isTenantLoggedIn()) {
        redirect(BASE_URL . 'tenant/login.php');
    }
}

function uploadFile($file, $folder, $allowed = ['jpg','jpeg','png','gif']) {
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) return false;
    
    // Create directory if it doesn't exist
    $upload_dir = UPLOAD_PATH . $folder . DIRECTORY_SEPARATOR;
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $filename = uniqid() . '_' . time() . '.' . $ext;
    $dest = $upload_dir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return $folder . '/' . $filename;
    }
    return false;
}

function formatCurrency($amount) {
    return 'Rs. ' . number_format($amount, 2);
}

function getPaymentRanking($months_pending) {
    if ($months_pending <= 0) return ['label' => 'Paid', 'class' => 'rank-excellent', 'icon' => '⭐'];
    if ($months_pending <= 2) return ['label' => 'Very Good', 'class' => 'rank-very-good', 'icon' => '😊'];
    if ($months_pending <= 3) return ['label' => 'Good', 'class' => 'rank-good', 'icon' => '🙂'];
    if ($months_pending <= 4) return ['label' => 'Bad', 'class' => 'rank-bad', 'icon' => '😟'];
    return ['label' => 'Very Bad', 'class' => 'rank-very-bad', 'icon' => '😱'];
}
?>