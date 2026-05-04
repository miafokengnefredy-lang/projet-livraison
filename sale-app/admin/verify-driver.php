<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

if (!isset($_GET['id'])) {
    redirect('drivers.php');
}

$driverId = (int) $_GET['id'];
$conn = getDBConnection();

$stmt = $conn->prepare("SELECT d.*, u.id as user_id FROM drivers d JOIN users u ON d.user_id = u.id WHERE d.id = ?");
$stmt->execute([$driverId]);
$driver = $stmt->fetch();

if (!$driver) {
    redirect('drivers.php');
}

try {
    $stmt = $conn->prepare("UPDATE drivers SET is_verified = TRUE WHERE id = ?");
    $stmt->execute([$driverId]);

    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)");
    $stmt->execute([$driver['user_id'], 'Compte livreur vérifié', 'Votre profil livreur a été vérifié par l\'administration.']);

    redirect('drivers.php?success=' . urlencode('Livreur vérifié avec succès.'));
} catch (Exception $e) {
    redirect('drivers.php?error=' . urlencode('Impossible de vérifier le livreur.'));
}
?>
