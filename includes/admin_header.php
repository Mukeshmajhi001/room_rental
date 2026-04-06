<?php
// Admin Layout Include
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Admin Panel' ?> | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <style>
        /* Extra admin styles */
        .modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center; }
        .modal-overlay.show { display:flex; }
        .modal { background:white; border-radius:16px; padding:28px; width:90%; max-width:600px; max-height:90vh; overflow-y:auto; box-shadow:0 25px 50px rgba(0,0,0,0.3); }
        .modal-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; }
        .modal-title { font-size:18px; font-weight:700; }
        .close-btn { background:none; border:none; font-size:22px; cursor:pointer; color:#64748b; }
        .close-btn:hover { color:#dc2626; }
    </style>
</head>
<body>
<div class="wrapper">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-logo">
            <div class="logo-icon">🏠</div>
            <div>
                <h2><?= SITE_NAME ?></h2>
                <span>Admin Panel</span>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section">Main</div>
            <a href="<?= BASE_URL ?>admin/dashboard.php" class="<?= $current_page === 'dashboard' ? 'active' : '' ?>">
                <span class="nav-icon">📊</span> Dashboard
            </a>
            <a href="<?= BASE_URL ?>admin/rooms.php" class="<?= $current_page === 'rooms' ? 'active' : '' ?>">
                <span class="nav-icon">🚪</span> Rooms
            </a>
            <a href="<?= BASE_URL ?>admin/tenants.php" class="<?= $current_page === 'tenants' ? 'active' : '' ?>">
                <span class="nav-icon">👥</span> Tenants
            </a>
            <div class="nav-section">Finance</div>
            <a href="<?= BASE_URL ?>admin/payments.php" class="<?= $current_page === 'payments' ? 'active' : '' ?>">
                <span class="nav-icon">💰</span> Payments
            </a>
            <a href="<?= BASE_URL ?>admin/bills.php" class="<?= $current_page === 'bills' ? 'active' : '' ?>">
                <span class="nav-icon">⚡</span> Bills
            </a>
            <div class="nav-section">Settings</div>
            <a href="<?= BASE_URL ?>admin/landlord.php" class="<?= $current_page === 'landlord' ? 'active' : '' ?>">
                <span class="nav-icon">🏡</span> Landlord Info
            </a>
            <a href="<?= BASE_URL ?>admin/qrcode.php" class="<?= $current_page === 'qrcode' ? 'active' : '' ?>">
                <span class="nav-icon">📱</span> QR Code
            </a>
            <a href="<?= BASE_URL ?>admin/reports.php" class="<?= $current_page === 'reports' ? 'active' : '' ?>">
                <span class="nav-icon">📈</span> Reports
            </a>
        </nav>
        <div class="sidebar-footer">
            <div style="font-weight:600;color:#cbd5e1;margin-bottom:4px;">👤 <?= $_SESSION['admin_name'] ?? 'Admin' ?></div>
            <a href="<?= BASE_URL ?>admin/logout.php" style="color:#ef4444;font-size:13px;text-decoration:none;">🚪 Logout</a>
        </div>
    </aside>
    <div class="main-content">
        <header class="topbar">
            <div style="display:flex;align-items:center;gap:14px;">
                <button onclick="toggleSidebar()" style="background:none;border:none;font-size:22px;cursor:pointer;display:none;" id="menuBtn">☰</button>
                <h1><?= $page_title ?? 'Dashboard' ?></h1>
            </div>
            <div class="topbar-right">
                <a href="<?= BASE_URL ?>tenant/login.php" class="btn btn-outline btn-sm" target="_blank">👁 Tenant View</a>
                <div class="user-badge">
                    <span>👤</span>
                    <span><?= $_SESSION['admin_name'] ?? 'Admin' ?></span>
                </div>
            </div>
        </header>
        <main class="page-content">
