<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

if (!isset($_GET['id']) || !isset($_GET['status'])) {
    redirect('orders.php');
}

$orderId = (int)$_GET['id'];
$newStatus = $_GET['status'];

$conn = getDBConnection();

// Vérifier que la commande existe
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    redirect('orders.php');
}

// Liste des statuts valides
$validStatuses = ['pending', 'confirmed', 'preparing', 'ready', 'picked_up', 'in_transit', 'delivered', 'cancelled'];

if (!in_array($newStatus, $validStatuses)) {
    redirect('order-details.php?id=' . $orderId);
}

// Mettre à jour le statut
try {
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$newStatus, $orderId]);

    // Mettre à jour les timestamps selon le statut
    $timestampField = null;
    switch ($newStatus) {
        case 'confirmed':
            $timestampField = 'confirmed_at';
            break;
        case 'picked_up':
            $timestampField = 'picked_up_at';
            break;
        case 'delivered':
            $timestampField = 'delivered_at';
            break;
    }

    if ($timestampField) {
        $stmt = $conn->prepare("UPDATE orders SET {$timestampField} = NOW() WHERE id = ?");
        $stmt->execute([$orderId]);
    }

    // Ajouter à l'historique
    $stmt = $conn->prepare("INSERT INTO order_status_history (order_id, status, comment) VALUES (?, ?, ?)");
    $stmt->execute([$orderId, $newStatus, 'Statut mis à jour par l\'administrateur']);

    // Notifications selon le statut
    if ($newStatus === 'confirmed') {
        // Notifier l'entreprise
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, order_id, title, message) VALUES ((SELECT user_id FROM businesses WHERE id = ?), ?, 'Commande confirmée', 'Votre commande a été confirmée par l\'administrateur.')");
        $stmt->execute([$order['business_id'], $orderId]);
    } elseif ($newStatus === 'cancelled') {
        // Notifier l'entreprise et le livreur si assigné
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, order_id, title, message) VALUES ((SELECT user_id FROM businesses WHERE id = ?), ?, 'Commande annulée', 'Votre commande a été annulée par l\'administrateur.')");
        $stmt->execute([$order['business_id'], $orderId]);

        if ($order['driver_id']) {
            $stmt = $conn->prepare("INSERT INTO notifications (user_id, order_id, title, message) VALUES ((SELECT user_id FROM drivers WHERE id = ?), ?, 'Commande annulée', 'La commande qui vous était assignée a été annulée.')");
            $stmt->execute([$order['driver_id'], $orderId]);
        }
    }

    redirect('order-details.php?id=' . $orderId . '&success=1');

} catch (Exception $e) {
    redirect('order-details.php?id=' . $orderId . '&error=1');
}
?>