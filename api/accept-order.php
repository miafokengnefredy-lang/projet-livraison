<?php
require_once '../config.php';
require_once '../classes/Order.php';

header('Content-Type: application/json');

// Vérifier si l'utilisateur est connecté et est un livreur
if (!isLoggedIn() || !hasRole('driver')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

$user = getCurrentUser();

// Récupérer les informations du livreur
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT * FROM drivers WHERE user_id = ?");
$stmt->execute([$user['id']]);
$driver = $stmt->fetch();

if (!$driver) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Profil livreur non trouvé']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $order_id = $input['order_id'] ?? null;

    if (!$order_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID de commande manquant']);
        exit;
    }

    try {
        // Vérifier que la commande existe et est disponible :
        // - soit non assignée (driver_id IS NULL)
        // - soit déjà assignée à CE livreur (driver_id = driver.id)
        $stmt = $conn->prepare("
            SELECT * FROM orders
            WHERE id = ?
              AND status = 'confirmed'
              AND (driver_id IS NULL OR driver_id = ?)
        ");
        $stmt->execute([$order_id, $driver['id']]);
        $order = $stmt->fetch();

        if (!$order) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Commande non disponible']);
            exit;
        }

        // Assigner la commande au livreur (si pas déjà fait)
        $orderObj = new Order();
        $orderObj->load($order_id);
        if (empty($order['driver_id'])) {
            $orderObj->assignDriver($driver['id']);
        }
        $orderObj->updateStatus('picked_up', 'Commande acceptée par le livreur');

        echo json_encode([
            'success' => true,
            'message' => 'Commande acceptée avec succès',
            'order' => [
                'id' => $order['id'],
                'order_number' => $order['order_number'],
                'customer_name' => $order['customer_name'],
                'customer_address' => $order['customer_address'],
                'customer_phone' => $order['customer_phone']
            ]
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'acceptation de la commande']);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
}
?>