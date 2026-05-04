<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

if (!isset($_GET['id']) || !isset($_GET['action'])) {
    redirect('users.php');
}

$userId = (int)$_GET['id'];
$action = $_GET['action'];

$conn = getDBConnection();

// Vérifier que l'utilisateur existe
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    redirect('users.php');
}

if ($action === 'activate') {
    $newStatus = true;
    $message = 'Utilisateur activé avec succès.';
} elseif ($action === 'deactivate') {
    $newStatus = false;
    $message = 'Utilisateur désactivé avec succès.';
} else {
    redirect('users.php');
}

try {
    $stmt = $conn->prepare("UPDATE users SET is_active = ? WHERE id = ?");
    $stmt->execute([$newStatus, $userId]);

    // Notification à l'utilisateur
    $title = $newStatus ? 'Compte activé' : 'Compte désactivé';
    $msg = $newStatus ? 'Votre compte a été activé par l\'administrateur.' : 'Votre compte a été désactivé par l\'administrateur.';
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)");
    $stmt->execute([$userId, $title, $msg]);

    redirect('users.php?success=' . urlencode($message));

} catch (Exception $e) {
    redirect('users.php?error=1');
}
?>