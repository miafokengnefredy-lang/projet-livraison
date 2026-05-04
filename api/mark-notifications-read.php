<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !hasRole('driver')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$ids = $input['ids'] ?? [];

if (!is_array($ids) || empty($ids)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'IDs manquants']);
    exit;
}

$ids = array_values(array_filter(array_map('intval', $ids)));
if (empty($ids)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'IDs invalides']);
    exit;
}

$conn = getDBConnection();
$userId = (int) $_SESSION['user_id'];

$placeholders = implode(',', array_fill(0, count($ids), '?'));
$query = "UPDATE notifications SET is_read = TRUE WHERE user_id = ? AND id IN ($placeholders)";
$params = array_merge([$userId], $ids);

try {
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur']);
}
?>

