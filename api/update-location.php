<?php
require_once '../config.php';

header('Content-Type: application/json');

// Livreur uniquement: met à jour sa position courante
if (!isLoggedIn() || !hasRole('driver')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$lat = isset($input['lat']) ? (float) $input['lat'] : null;
$lng = isset($input['lng']) ? (float) $input['lng'] : null;

if ($lat === null || $lng === null) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Coordonnées manquantes']);
    exit;
}

$user = getCurrentUser();
$conn = getDBConnection();

$stmt = $conn->prepare("SELECT id FROM drivers WHERE user_id = ?");
$stmt->execute([(int) $user['id']]);
$driverId = (int) ($stmt->fetchColumn() ?: 0);

if (!$driverId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Profil livreur non trouvé']);
    exit;
}

try {
    $stmt = $conn->prepare("UPDATE drivers SET current_latitude = ?, current_longitude = ? WHERE id = ?");
    $stmt->execute([$lat, $lng, $driverId]);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur']);
}
?>

