<?php
require_once '../config.php';

header('Content-Type: application/json');

$orderNumber = sanitize($_GET['order'] ?? '');
if ($orderNumber === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Numéro de commande manquant']);
    exit;
}

$conn = getDBConnection();
$stmt = $conn->prepare("
    SELECT o.order_number, o.status, o.driver_id,
           d.current_latitude, d.current_longitude, d.status as driver_status
    FROM orders o
    LEFT JOIN drivers d ON o.driver_id = d.id
    WHERE o.order_number = ?
");
$stmt->execute([$orderNumber]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Commande introuvable']);
    exit;
}

echo json_encode([
    'success' => true,
    'order_number' => $row['order_number'],
    'status' => $row['status'],
    'driver' => $row['driver_id'] ? [
        'status' => $row['driver_status'],
        'lat' => $row['current_latitude'],
        'lng' => $row['current_longitude']
    ] : null
]);
?>

