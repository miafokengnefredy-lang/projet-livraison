<?php
require_once '../config.php';
require_once '../classes/Order.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !hasRole('driver')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$orderId = isset($input['order_id']) ? (int) $input['order_id'] : 0;
$status = isset($input['status']) ? (string) $input['status'] : '';

if ($orderId <= 0 || $status === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Paramètres invalides']);
    exit;
}

$validStatuses = ['picked_up', 'in_transit', 'delivered', 'cancelled'];
if (!in_array($status, $validStatuses, true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Statut invalide']);
    exit;
}

$user = getCurrentUser();
$conn = getDBConnection();

// Vérifier que le livreur est bien assigné à la commande
$stmt = $conn->prepare("SELECT id FROM drivers WHERE user_id = ?");
$stmt->execute([(int) $user['id']]);
$driverId = (int) ($stmt->fetchColumn() ?: 0);

if ($driverId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Profil livreur non trouvé']);
    exit;
}

$stmt = $conn->prepare("SELECT id, driver_id FROM orders WHERE id = ?");
$stmt->execute([$orderId]);
$orderRow = $stmt->fetch();

if (!$orderRow || (int) ($orderRow['driver_id'] ?? 0) !== $driverId) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Commande non autorisée']);
    exit;
}

try {
    $orderObj = new Order();
    $orderObj->load($orderId);
    $orderObj->updateStatus($status, "Statut mis à jour par le livreur");
    echo json_encode(['success' => true, 'status' => $status]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur']);
}
?>

