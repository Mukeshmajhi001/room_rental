<?php
require_once 'config.php';

if (isAdminLoggedIn()) {
    redirect(BASE_URL . 'admin/dashboard.php');
} elseif (isTenantLoggedIn()) {
    redirect(BASE_URL . 'tenant/dashboard.php');
} else {
    redirect(BASE_URL . 'admin/login.php');
}
