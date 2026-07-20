<?php
require_once 'includes/config.php';
if (isset($_SESSION['user_id'])) {
    $redirects = ['admin'=>'admin/dashboard.php','cashier'=>'cashier/billing.php'];
    header('Location: ' . BASE_URL . ($redirects[$_SESSION['role']] ?? 'login.php'));
} else {
    header('Location: ' . BASE_URL . 'login.php');
}
exit;
