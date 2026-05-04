<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

$conn = getDBConnection();
$userId = (int) $_SESSION['user_id'];
$limit = isset($_GET['limit']) ? max(1, min(100, (int) $_GET['limit'])) : 20;

$unreadOnly = true;
$unread = isset($_GET['unread_only']) ? (int) $_GET['unread_only'] : 1;
if ($unread === 0) $unreadOnly = false;

$query = "
    SELECT id, order_id, title, message, is_read, created_at
    FROM notifications
    WHERE user_id = ?
";
$params = [$userId];

if ($unreadOnly) {
    $query .= " AND is_read = FALSE";
}

$query .= " ORDER BY created_at DESC LIMIT ?";
$params[] = $limit;

$stmt = $conn->prepare($query);
$stmt->execute($params);
$notifications = $stmt->fetchAll();

echo json_encode(['success' => true, 'notifications' => $notifications]);
?>

