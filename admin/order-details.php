<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

if (!isset($_GET['id'])) {
    redirect('orders.php');
}

$orderId = (int)$_GET['id'];
$conn = getDBConnection();

$stmt = $conn->prepare("
    SELECT o.*, b.business_name, b.phone as business_phone, b.email as business_email,
           d.first_name as driver_first_name, d.last_name as driver_last_name,
           u.phone as driver_phone
    FROM orders o
    JOIN businesses b ON o.business_id = b.id
    LEFT JOIN drivers dr ON o.driver_id = dr.id
    LEFT JOIN users d ON dr.user_id = d.id
    LEFT JOIN users u ON dr.user_id = u.id
    WHERE o.id = ?
");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    redirect('orders.php');
}

// Historique des statuts
$stmt = $conn->prepare("
    SELECT * FROM order_status_history
    WHERE order_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$orderId]);
$history = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails Commande - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-dashboard">
        <header class="admin-header">
            <h1><i class="fas fa-shopping-cart"></i> Détails de la Commande #<?php echo htmlspecialchars($order['order_number']); ?></h1>
            <div class="admin-actions">
                <a href="orders.php" class="btn-secondary"><i class="fas fa-arrow-left"></i> Retour</a>
            </div>
        </header>

        <div class="admin-content">
            <div class="order-details-grid">
                <!-- Informations générales -->
                <div class="admin-section">
                    <h2>Informations Générales</h2>
                    <div class="info-grid">
                        <div class="info-item">
                            <strong>N° Commande:</strong> <?php echo htmlspecialchars($order['order_number']); ?>
                        </div>
                        <div class="info-item">
                            <strong>Statut:</strong>
                            <span class="status-<?php echo $order['status']; ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <strong>Type de livraison:</strong> <?php echo ucfirst($order['delivery_type']); ?>
                        </div>
                        <div class="info-item">
                            <strong>Date de création:</strong> <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?>
                        </div>
                        <?php if ($order['scheduled_time']): ?>
                        <div class="info-item">
                            <strong>Livraison programmée:</strong> <?php echo date('d/m/Y H:i', strtotime($order['scheduled_time'])); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Entreprise -->
                <div class="admin-section">
                    <h2>Entreprise</h2>
                    <div class="info-grid">
                        <div class="info-item">
                            <strong>Nom:</strong> <?php echo htmlspecialchars($order['business_name']); ?>
                        </div>
                        <div class="info-item">
                            <strong>Téléphone:</strong> <?php echo htmlspecialchars($order['business_phone']); ?>
                        </div>
                        <div class="info-item">
                            <strong>Email:</strong> <?php echo htmlspecialchars($order['business_email']); ?>
                        </div>
                    </div>
                </div>

                <!-- Client -->
                <div class="admin-section">
                    <h2>Client</h2>
                    <div class="info-grid">
                        <div class="info-item">
                            <strong>Nom:</strong> <?php echo htmlspecialchars($order['customer_name']); ?>
                        </div>
                        <div class="info-item">
                            <strong>Téléphone:</strong> <?php echo htmlspecialchars($order['customer_phone']); ?>
                        </div>
                        <div class="info-item">
                            <strong>Adresse:</strong> <?php echo htmlspecialchars($order['customer_address']); ?>
                        </div>
                        <?php if ($order['customer_instructions']): ?>
                        <div class="info-item">
                            <strong>Instructions:</strong> <?php echo htmlspecialchars($order['customer_instructions']); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Livreur -->
                <div class="admin-section">
                    <h2>Livreur</h2>
                    <?php if ($order['driver_id']): ?>
                        <div class="info-grid">
                            <div class="info-item">
                                <strong>Nom:</strong> <?php echo htmlspecialchars($order['driver_first_name'] . ' ' . $order['driver_last_name']); ?>
                            </div>
                            <div class="info-item">
                                <strong>Téléphone:</strong> <?php echo htmlspecialchars($order['driver_phone']); ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <p>Aucun livreur assigné</p>
                    <?php endif; ?>
                </div>

                <!-- Articles -->
                <div class="admin-section">
                    <h2>Articles Commandés</h2>
                    <div class="items-list">
                        <?php
                        $items = json_decode($order['items'], true);
                        if ($items && is_array($items)):
                            foreach ($items as $item):
                        ?>
                        <div class="item-row">
                            <div class="item-info">
                                <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                <p><?php echo htmlspecialchars($item['description'] ?? ''); ?></p>
                            </div>
                            <div class="item-price">
                                <span class="quantity"><?php echo $item['quantity']; ?>x</span>
                                <span class="price"><?php echo number_format($item['price'], 2, ',', ' '); ?> €</span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <p>Détails des articles non disponibles.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Montant -->
                <div class="admin-section">
                    <h2>Montant</h2>
                    <div class="amount-breakdown">
                        <div class="amount-row">
                            <span>Sous-total:</span>
                            <span><?php echo number_format($order['subtotal'], 2, ',', ' '); ?> €</span>
                        </div>
                        <div class="amount-row">
                            <span>Frais de livraison:</span>
                            <span><?php echo number_format($order['delivery_fee'], 2, ',', ' '); ?> €</span>
                        </div>
                        <div class="amount-row total">
                            <span>Total:</span>
                            <span><?php echo number_format($order['total_amount'], 2, ',', ' '); ?> €</span>
                        </div>
                    </div>
                </div>

                <!-- Historique -->
                <div class="admin-section">
                    <h2>Historique des Statuts</h2>
                    <?php if (!empty($history)): ?>
                        <div class="history-timeline">
                            <?php foreach ($history as $event): ?>
                            <div class="history-item">
                                <div class="history-marker"></div>
                                <div class="history-content">
                                    <h4><?php echo ucfirst($event['status']); ?></h4>
                                    <?php if ($event['comment']): ?>
                                    <p><?php echo htmlspecialchars($event['comment']); ?></p>
                                    <?php endif; ?>
                                    <small><?php echo date('d/m/Y H:i', strtotime($event['created_at'])); ?></small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p>Aucun historique disponible.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Actions -->
            <div class="admin-section">
                <h2>Actions</h2>
                <div class="action-buttons">
                    <?php if ($order['status'] === 'pending'): ?>
                        <a href="update-order.php?id=<?php echo $order['id']; ?>&status=confirmed" class="btn-success">Confirmer la commande</a>
                    <?php endif; ?>
                    <?php if (in_array($order['status'], ['confirmed', 'preparing', 'ready', 'picked_up', 'in_transit'])): ?>
                        <a href="update-order.php?id=<?php echo $order['id']; ?>&status=cancelled" class="btn-danger">Annuler la commande</a>
                    <?php endif; ?>
                    <a href="assign-driver.php?id=<?php echo $order['id']; ?>" class="btn-primary">Assigner un livreur</a>
                </div>
            </div>
        </div>
    </div>

    <style>
    .admin-dashboard { font-family: Arial, sans-serif; }
    .admin-header { background: #2c3e50; color: white; padding: 1rem; display: flex; justify-content: space-between; align-items: center; }
    .admin-content { padding: 2rem; }
    .order-details-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 2rem; margin-bottom: 2rem; }
    .admin-section { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    .admin-section h2 { margin-top: 0; color: #2c3e50; }
    .info-grid { display: grid; grid-template-columns: 1fr; gap: 0.5rem; }
    .info-item { padding: 0.5rem 0; border-bottom: 1px solid #eee; }
    .info-item:last-child { border-bottom: none; }
    .status-pending { color: #f39c12; font-weight: bold; }
    .status-confirmed { color: #3498db; font-weight: bold; }
    .status-delivered { color: #27ae60; font-weight: bold; }
    .status-cancelled { color: #e74c3c; font-weight: bold; }
    .items-list { }
    .item-row { display: flex; justify-content: space-between; align-items: center; padding: 1rem 0; border-bottom: 1px solid #eee; }
    .item-row:last-child { border-bottom: none; }
    .item-info h4 { margin: 0; }
    .item-info p { margin: 0.25rem 0 0; color: #7f8c8d; }
    .item-price { text-align: right; }
    .quantity { font-weight: bold; margin-right: 0.5rem; }
    .price { color: #27ae60; font-weight: bold; }
    .amount-breakdown { }
    .amount-row { display: flex; justify-content: space-between; padding: 0.5rem 0; }
    .amount-row.total { border-top: 2px solid #eee; font-weight: bold; font-size: 1.1rem; color: #2c3e50; }
    .history-timeline { position: relative; padding-left: 2rem; }
    .history-timeline::before { content: ''; position: absolute; left: 1rem; top: 0; bottom: 0; width: 2px; background: #ddd; }
    .history-item { position: relative; margin-bottom: 1rem; }
    .history-marker { position: absolute; left: -2rem; top: 0.5rem; width: 1rem; height: 1rem; background: #3498db; border-radius: 50%; border: 3px solid white; box-shadow: 0 0 0 2px #3498db; }
    .history-content { background: #f8f9fa; padding: 1rem; border-radius: 4px; }
    .history-content h4 { margin: 0 0 0.5rem; color: #2c3e50; }
    .history-content small { color: #7f8c8d; }
    .action-buttons { display: flex; gap: 1rem; flex-wrap: wrap; }
    .btn-success { background: #27ae60; color: white; padding: 0.5rem 1rem; text-decoration: none; border-radius: 4px; }
    .btn-danger { background: #e74c3c; color: white; padding: 0.5rem 1rem; text-decoration: none; border-radius: 4px; }
    .btn-primary { background: #3498db; color: white; padding: 0.5rem 1rem; text-decoration: none; border-radius: 4px; }
    </style>
</body>
</html>