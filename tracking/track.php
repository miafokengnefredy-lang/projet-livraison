<?php
require_once '../config.php';

$order = null;
$error = null;

if (isset($_GET['order'])) {
    $orderNumber = trim($_GET['order']);

    if (!empty($orderNumber)) {
        $conn = getDBConnection();
        $stmt = $conn->prepare("
            SELECT o.*, b.business_name, b.phone as business_phone,
                   d.first_name as driver_first_name, d.last_name as driver_last_name,
                   u.phone as driver_phone
            FROM orders o
            JOIN businesses b ON o.business_id = b.id
            LEFT JOIN drivers dr ON o.driver_id = dr.id
            LEFT JOIN users d ON dr.user_id = d.id
            LEFT JOIN users u ON dr.user_id = u.id
            WHERE o.order_number = ?
        ");
        $stmt->execute([$orderNumber]);
        $order = $stmt->fetch();

        if (!$order) {
            $error = "Commande introuvable. Vérifiez le numéro de commande.";
        }
    } else {
        $error = "Veuillez entrer un numéro de commande.";
    }
}

// Fonction pour obtenir l'historique des statuts
function getOrderHistory($orderId) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("
        SELECT * FROM order_status_history
        WHERE order_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$orderId]);
    return $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suivi de Commande - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="nav-container">
                <div class="nav-logo">
                    <h1><i class="fas fa-truck"></i> <?php echo APP_NAME; ?></h1>
                </div>
                <div class="nav-links">
                    <a href="../index.php" class="btn-secondary">Accueil</a>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <section class="tracking-section">
            <div class="container">
                <h1>Suivi de votre commande</h1>

                <!-- Formulaire de recherche -->
                <div class="tracking-form">
                    <form method="GET" action="">
                        <div class="form-group">
                            <label for="order">Numéro de commande</label>
                            <input type="text" id="order" name="order" value="<?php echo isset($_GET['order']) ? htmlspecialchars($_GET['order']) : ''; ?>" placeholder="Ex: CMD-20240330-ABC123" required>
                        </div>
                        <button type="submit" class="btn-primary">Suivre ma commande</button>
                    </form>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <?php if ($order): ?>
                    <div class="order-details">
                        <div class="order-header">
                            <h2>Commande #<?php echo htmlspecialchars($order['order_number']); ?></h2>
                            <div class="order-status status-<?php echo $order['status']; ?>">
                                <?php
                                $statusLabels = [
                                    'pending' => 'En attente',
                                    'confirmed' => 'Confirmée',
                                    'preparing' => 'En préparation',
                                    'ready' => 'Prête',
                                    'picked_up' => 'Récupérée',
                                    'in_transit' => 'En livraison',
                                    'delivered' => 'Livrée',
                                    'cancelled' => 'Annulée'
                                ];
                                echo $statusLabels[$order['status']] ?? ucfirst($order['status']);
                                ?>
                            </div>
                        </div>

                        <div class="order-info-grid">
                            <div class="info-card">
                                <h3><i class="fas fa-building"></i> Entreprise</h3>
                                <p><?php echo htmlspecialchars($order['business_name']); ?></p>
                                <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($order['business_phone']); ?></p>
                            </div>

                            <div class="info-card">
                                <h3><i class="fas fa-user"></i> Client</h3>
                                <p><?php echo htmlspecialchars($order['customer_name']); ?></p>
                                <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($order['customer_phone']); ?></p>
                                <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($order['customer_address']); ?></p>
                            </div>

                            <?php if ($order['driver_id']): ?>
                            <div class="info-card">
                                <h3><i class="fas fa-truck"></i> Livreur</h3>
                                <p><?php echo htmlspecialchars($order['driver_first_name'] . ' ' . $order['driver_last_name']); ?></p>
                                <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($order['driver_phone']); ?></p>
                            </div>
                            <?php endif; ?>

                            <div class="info-card">
                                <h3><i class="fas fa-euro-sign"></i> Montant</h3>
                                <p class="price"><?php echo number_format($order['total_amount'], 2, ',', ' '); ?> €</p>
                                <p class="price-details">
                                    Sous-total: <?php echo number_format($order['subtotal'], 2, ',', ' '); ?> €<br>
                                    Livraison: <?php echo number_format($order['delivery_fee'], 2, ',', ' '); ?> €
                                </p>
                            </div>
                        </div>

                        <!-- Articles de la commande -->
                        <div class="order-items">
                            <h3><i class="fas fa-shopping-cart"></i> Articles commandés</h3>
                            <div class="items-list">
                                <?php
                                $items = json_decode($order['items'], true);
                                if ($items && is_array($items)):
                                    foreach ($items as $item):
                                ?>
                                <div class="item">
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

                        <!-- Historique des statuts -->
                        <div class="order-history">
                            <h3><i class="fas fa-history"></i> Historique</h3>
                            <div class="timeline">
                                <?php
                                $history = getOrderHistory($order['id']);
                                if (!empty($history)):
                                    foreach ($history as $event):
                                ?>
                                <div class="timeline-item">
                                    <div class="timeline-marker"></div>
                                    <div class="timeline-content">
                                        <h4><?php echo ucfirst($event['status']); ?></h4>
                                        <?php if ($event['comment']): ?>
                                        <p><?php echo htmlspecialchars($event['comment']); ?></p>
                                        <?php endif; ?>
                                        <small><?php echo date('d/m/Y H:i', strtotime($event['created_at'])); ?></small>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <div class="timeline-item">
                                    <div class="timeline-marker"></div>
                                    <div class="timeline-content">
                                        <h4>Commande créée</h4>
                                        <small><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></small>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Instructions spéciales -->
                        <?php if ($order['customer_instructions']): ?>
                        <div class="special-instructions">
                            <h3><i class="fas fa-sticky-note"></i> Instructions spéciales</h3>
                            <p><?php echo htmlspecialchars($order['customer_instructions']); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <style>
    .tracking-section { padding: 2rem 0; }
    .tracking-form { max-width: 500px; margin: 0 auto 2rem; background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    .form-group { margin-bottom: 1rem; }
    .form-group label { display: block; margin-bottom: 0.5rem; font-weight: bold; }
    .form-group input { width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; font-size: 1rem; }
    .alert { padding: 1rem; border-radius: 4px; margin-bottom: 1rem; }
    .alert-error { background: #fee; color: #c33; border: 1px solid #fcc; }
    .order-details { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    .order-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid #eee; padding-bottom: 1rem; }
    .order-status { padding: 0.5rem 1rem; border-radius: 20px; font-weight: bold; text-transform: uppercase; font-size: 0.8rem; }
    .status-pending { background: #fff3cd; color: #856404; }
    .status-confirmed { background: #d1ecf1; color: #0c5460; }
    .status-preparing { background: #d4edda; color: #155724; }
    .status-ready { background: #d1ecf1; color: #0c5460; }
    .status-picked_up { background: #d4edda; color: #155724; }
    .status-in_transit { background: #cce5ff; color: #004085; }
    .status-delivered { background: #d4edda; color: #155724; }
    .status-cancelled { background: #f8d7da; color: #721c24; }
    .order-info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
    .info-card { padding: 1rem; border: 1px solid #eee; border-radius: 4px; }
    .info-card h3 { margin-top: 0; color: #2c3e50; }
    .price { font-size: 1.5rem; font-weight: bold; color: #27ae60; }
    .price-details { font-size: 0.9rem; color: #7f8c8d; margin-top: 0.5rem; }
    .order-items { margin-bottom: 2rem; }
    .items-list { border: 1px solid #eee; border-radius: 4px; }
    .item { display: flex; justify-content: space-between; align-items: center; padding: 1rem; border-bottom: 1px solid #eee; }
    .item:last-child { border-bottom: none; }
    .item-info h4 { margin: 0; }
    .item-info p { margin: 0.25rem 0 0; color: #7f8c8d; }
    .item-price { text-align: right; }
    .quantity { font-weight: bold; margin-right: 0.5rem; }
    .order-history { margin-bottom: 2rem; }
    .timeline { position: relative; padding-left: 2rem; }
    .timeline::before { content: ''; position: absolute; left: 1rem; top: 0; bottom: 0; width: 2px; background: #ddd; }
    .timeline-item { position: relative; margin-bottom: 1rem; }
    .timeline-marker { position: absolute; left: -2rem; top: 0.5rem; width: 1rem; height: 1rem; background: #3498db; border-radius: 50%; border: 3px solid white; box-shadow: 0 0 0 2px #3498db; }
    .timeline-content { background: #f8f9fa; padding: 1rem; border-radius: 4px; }
    .timeline-content h4 { margin: 0 0 0.5rem; color: #2c3e50; }
    .timeline-content small { color: #7f8c8d; }
    .special-instructions { background: #fff3cd; padding: 1rem; border-radius: 4px; border-left: 4px solid #ffc107; }
    </style>
</body>
</html>