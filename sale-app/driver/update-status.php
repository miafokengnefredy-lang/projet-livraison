<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('driver')) {
    redirect('../auth/login.php');
}

redirect('dashboard.php');
?>

