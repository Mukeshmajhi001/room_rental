<?php
require_once '../config.php';
session_destroy();
redirect(BASE_URL . 'tenant/login.php');
