<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

if (!isset($_GET['id'])) {
    redirect('dashboard.php');
}

$businessId = (int) $_GET['id'];
redirect('approve-business.php?id=' . $businessId . '&action=reject');
?>
