<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

$conn = getDBConnection();
$user = getCurrentUser();
$role = $user['role'] ?? '';

$limit = isset($_GET['limit']) ? max(1, min(200, (int) $_GET['limit'])) : 50;
$status = sanitize($_GET['status'] ?? '');

try {
    if ($role === 'admin') {
        $query = "SELECT * FROM orders";
        $params = [];
        if ($status !== '') {
            $query .= " WHERE status = ?";
            $params[] = $status;
        }
        $query .= " ORDER BY created_at DESC LIMIT ?";
        $params[] = $limit;
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        echo json_encode(['success' => true, 'orders' => $stmt->fetchAll()]);
        exit;
    }

    if ($role === 'business') {
        $stmt = $conn->prepare("SELECT id FROM businesses WHERE user_id = ?");
        $stmt->execute([(int) $user['id']]);
        $businessId = (int) ($stmt->fetchColumn() ?: 0);
        if (!$businessId) {
            echo json_encode(['success' => true, 'orders' => []]);
            exit;
        }
        $query = "SELECT * FROM orders WHERE business_id = ?";
        $params = [$businessId];
        if ($status !== '') {
            $query .= " AND status = ?";
            $params[] = $status;
        }
        $query .= " ORDER BY created_at DESC LIMIT ?";
        $params[] = $limit;
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        echo json_encode(['success' => true, 'orders' => $stmt->fetchAll()]);
        exit;
    }

    if ($role === 'driver') {
        $stmt = $conn->prepare("SELECT id FROM drivers WHERE user_id = ?");
        $stmt->execute([(int) $user['id']]);
        $driverId = (int) ($stmt->fetchColumn() ?: 0);
        if (!$driverId) {
            echo json_encode(['success' => true, 'orders' => []]);
            exit;
        }
        $query = "SELECT * FROM orders WHERE driver_id = ?";
        $params = [$driverId];
        if ($status !== '') {
            $query .= " AND status = ?";
            $params[] = $status;
        }
        $query .= " ORDER BY created_at DESC LIMIT ?";
        $params[] = $limit;
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        echo json_encode(['success' => true, 'orders' => $stmt->fetchAll()]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Rôle non supporté']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur']);
}
?>

