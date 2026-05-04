<?php
require_once '../config.php';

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
    $status = $input['status'] ?? null;

    // Valider le statut
    $validStatuses = ['available', 'busy', 'offline'];
    if (!$status || !in_array($status, $validStatuses)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Statut invalide']);
        exit;
    }

    try {
        // Mettre à jour le statut du livreur
        $stmt = $conn->prepare("UPDATE drivers SET status = ? WHERE id = ?");
        $stmt->execute([$status, $driver['id']]);

        echo json_encode([
            'success' => true,
            'message' => 'Statut mis à jour avec succès',
            'status' => $status
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la mise à jour du statut']);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
}
?>