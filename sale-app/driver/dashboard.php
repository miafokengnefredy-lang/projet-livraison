<?php
require_once '../config.php';
require_once '../classes/Order.php';

// Vérifier si l'utilisateur est connecté et est un livreur
if (!isLoggedIn() || !hasRole('driver')) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();

// Récupérer les informations du livreur
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT * FROM drivers WHERE user_id = ?");
$stmt->execute([$user['id']]);
$driver = $stmt->fetch();

if (!$driver) {
    // Rediriger vers la configuration du profil livreur
    redirect('setup.php');
}

// Statistiques du livreur
$stmt = $conn->prepare("
    SELECT
        COUNT(*) as total_deliveries,
        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as completed_deliveries,
        SUM(CASE WHEN status = 'delivered' THEN subtotal ELSE 0 END) as delivered_subtotal_sum
    FROM orders
    WHERE driver_id = ?
");
$stmt->execute([$driver['id']]);
$stats = $stmt->fetch();

$commissionTotal = calculateDriverCommission((float) ($stats['delivered_subtotal_sum'] ?? 0));

// Commandes disponibles (pool global + commandes confirmées assignées à ce livreur)
$availableOrders = Order::getAvailableOrders(10, $driver['id']);

// Commandes en cours du livreur (on inclut picked_up + in_transit)
$currentOrders = array_merge(
    Order::getByDriver($driver['id'], 'picked_up'),
    Order::getByDriver($driver['id'], 'in_transit')
);

// Trier par date pour garder un ordre stable
usort($currentOrders, function ($a, $b) {
    return strtotime($b['created_at'] ?? 'now') <=> strtotime($a['created_at'] ?? 'now');
});

// Commandes terminées récemment (limit appliqué côté PHP)
$recentDeliveries = Order::getByDriver($driver['id'], 'delivered');
$recentDeliveries = array_slice($recentDeliveries, 0, 5);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="driver-dashboard">
        <!-- Header -->
        <header class="driver-header">
            <div class="header-content">
                <div class="status-indicator">
                    <span class="status-dot status-<?php echo $driver['status']; ?>"></span>
                    <span><?php echo ucfirst($driver['status']); ?></span>
                </div>
                <div class="user-info">
                    <h2>Bonjour, <?php echo htmlspecialchars($user['first_name']); ?></h2>
                    <div class="rating">
                        <i class="fas fa-star"></i>
                        <span><?php echo number_format($stats['avg_rating'] ?? 5.0, 1); ?></span>
                    </div>
                </div>
                <div class="header-actions">
                    <button id="toggle-status" class="btn-status">
                        <?php echo $driver['status'] === 'available' ? 'Se mettre hors ligne' : 'Se mettre en ligne'; ?>
                    </button>
                    <a href="../auth/logout.php" class="btn-secondary">
                        <i class="fas fa-sign-out-alt" style="color: #f8f9ff ; font-family:'Gill Sans', 'Gill Sans MT', Calibri, 'Trebuchet MS', sans-serif;"> Déconnexion</i>
                    </a>
                </div>
            </div>
        </header>

        <!-- Statistiques -->
        <div class="stats-section">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-route"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['total_deliveries'] ?? 0; ?></h3>
                    <p>Livraisons totales</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['completed_deliveries'] ?? 0; ?></h3>
                    <p>Livraisons terminées</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-euro-sign"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($commissionTotal, 2, ',', ' '); ?>€</h3>
                    <p>Commission</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format(5.0, 1); ?>/5</h3>
                    <p>Note moyenne</p>
                </div>
            </div>
        </div>

        <div class="dashboard-content">
            <!-- Commandes disponibles -->
            <div class="dashboard-section">
                <h3><i class="fas fa-list"></i> Commandes disponibles</h3>
                <div class="orders-container">
                    <?php if (empty($availableOrders)): ?>
                        <div class="no-orders">
                            <i class="fas fa-inbox"></i>
                            <p>Aucune commande disponible pour le moment</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($availableOrders as $order): ?>
                            <div class="order-card available">
                                <div class="order-header">
                                    <div class="business-info">
                                        <i class="fas fa-store"></i>
                                        <span><?php echo htmlspecialchars($order['business_name']); ?></span>
                                    </div>
                                    <div class="order-amount">
                                        <?php echo number_format($order['total_amount'], 2, ',', ' '); ?>€
                                    </div>
                                </div>
                                <div class="order-details">
                                    <div class="customer-info">
                                        <i class="fas fa-user"></i>
                                        <span><?php echo htmlspecialchars($order['customer_name']); ?></span>
                                    </div>
                                    <div class="delivery-address">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <span><?php echo htmlspecialchars($order['customer_address']); ?></span>
                                    </div>
                                    <div class="delivery-distance">
                                        <i class="fas fa-route"></i>
                                        <span>Distance estimée: 2.3 km</span>
                                    </div>
                                </div>
                                <div class="order-actions">
                                    <button class="btn-accept" data-order-id="<?php echo $order['id']; ?>">
                                        <i class="fas fa-check"></i> Accepter
                                    </button>
                                    <div class="order-meta">
                                        <span class="commission">Commission: <?php echo number_format(calculateDriverCommission($order['subtotal'] ?? 0), 2, ',', ' '); ?>€</span>
                                        <span class="time-estimate">15-20 min</span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Livraison en cours -->
            <?php if (!empty($currentOrders)): ?>
                <div class="dashboard-section">
                    <h3><i class="fas fa-shipping-fast"></i> Livraison en cours</h3>
                    <?php foreach ($currentOrders as $order): ?>
                        <div class="current-delivery">
                            <div class="delivery-progress">
                                <?php $pickupActive = $order['status'] === 'picked_up'; ?>
                                <?php $inTransitActive = $order['status'] === 'in_transit'; ?>

                                <div class="progress-step <?php echo $pickupActive ? 'active' : ''; ?>">
                                    <i class="fas fa-store"></i>
                                    <span>Récupérer</span>
                                </div>
                                <div class="progress-line"></div>
                                <div class="progress-step <?php echo $inTransitActive ? 'active' : ''; ?>">
                                    <i class="fas fa-truck"></i>
                                    <span>En route</span>
                                </div>
                                <div class="progress-line"></div>
                                <div class="progress-step <?php echo $order['status'] === 'delivered' ? 'active' : ''; ?>">
                                    <i class="fas fa-check"></i>
                                    <span>Livré</span>
                                </div>
                            </div>
                            <div class="delivery-details">
                                <div class="customer-card">
                                    <h4><?php echo htmlspecialchars($order['customer_name']); ?></h4>
                                    <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($order['customer_phone']); ?></p>
                                    <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($order['customer_address']); ?></p>
                                    <?php if ($order['customer_instructions']): ?>
                                        <p><i class="fas fa-info-circle"></i> <?php echo htmlspecialchars($order['customer_instructions']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="delivery-actions">
                                    <?php $pickupButtonDisabled = $order['status'] === 'in_transit' || $order['status'] === 'delivered'; ?>
                                    <?php $pickupNextStatus = $order['status'] === 'picked_up' ? 'in_transit' : 'picked_up'; ?>
                                    <button
                                        class="btn-action btn-pickup"
                                        data-order-id="<?php echo (int) $order['id']; ?>"
                                        data-next-status="<?php echo htmlspecialchars($pickupNextStatus); ?>"
                                        <?php echo $pickupButtonDisabled ? 'disabled' : ''; ?>
                                    >
                                        <i class="fas fa-box"></i>
                                        <?php echo $order['status'] === 'picked_up' ? 'En route' : 'Commande récupérée'; ?>
                                    </button>
                                    <button
                                        class="btn-action btn-deliver"
                                        data-order-id="<?php echo (int) $order['id']; ?>"
                                        <?php echo $order['status'] !== 'in_transit' ? 'disabled' : ''; ?>
                                    >
                                        <i class="fas fa-check"></i> Livraison terminée
                                    </button>
                                    <button class="btn-call">
                                        <i class="fas fa-phone"></i> Appeler
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Livraisons récentes -->
            <div class="dashboard-section">
                <h3><i class="fas fa-history"></i> Livraisons récentes</h3>
                <div class="recent-deliveries">
                    <?php if (empty($recentDeliveries)): ?>
                        <p class="no-data">Aucune livraison récente</p>
                    <?php else: ?>
                        <?php foreach ($recentDeliveries as $delivery): ?>
                            <div class="delivery-item">
                                <div class="delivery-info">
                                    <h4><?php echo htmlspecialchars($delivery['order_number']); ?></h4>
                                    <p><?php echo htmlspecialchars($delivery['customer_name']); ?> - <?php echo htmlspecialchars($delivery['customer_address']); ?></p>
                                    <p class="delivery-date">
                                        <?php echo !empty($delivery['delivered_at']) ? date('d/m/Y H:i', strtotime($delivery['delivered_at'])) : 'N/A'; ?>
                                    </p>
                                </div>
                                <div class="delivery-amount">
                                    <?php echo number_format($delivery['total_amount'], 2, ',', ' '); ?>€
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <style>
    .driver-dashboard {
        min-height: 100vh;
        background: #f8f9fa;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .driver-header {
        background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
        color: white;
        padding: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .header-content {
        max-width: 1200px;
        margin: 0 auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .status-indicator {
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: bold;
    }

    .status-dot {
        width: 12px;
        height: 12px;
        border-radius: 50%;
    }

    .status-available { background: #28a745; }
    .status-busy { background: #ffc107; }
    .status-offline { background: #6c757d; }

    .user-info h2 {
        margin: 0;
        font-size: 1.5rem;
    }

    .rating {
        display: flex;
        align-items: center;
        gap: 5px;
        color: #ffd700;
    }

    .header-actions {
        display: flex;
        gap: 10px;
        align-items: center;
    }

    .btn-status {
        background: rgba(255,255,255,0.2);
        color: white;
        border: 1px solid white;
        padding: 10px 20px;
        border-radius: 25px;
        cursor: pointer;
        transition: all 0.3s;
    }

    .btn-status:hover {
        background: white;
        color: #007bff;
    }

    .stats-section {
        max-width: 1200px;
        margin: 20px auto;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        padding: 0 20px;
    }

    .stat-card {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .stat-icon {
        width: 50px;
        height: 50px;
        background: #007bff;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.2rem;
    }

    .stat-content h3 {
        margin: 0;
        font-size: 1.8rem;
        color: #333;
    }

    .stat-content p {
        margin: 5px 0 0 0;
        color: #666;
        font-size: 0.9rem;
    }

    .dashboard-content {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
    }

    .dashboard-section {
        background: white;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .dashboard-section h3 {
        background: #f8f9fa;
        padding: 20px;
        margin: 0;
        border-bottom: 1px solid #e1e5e9;
        display: flex;
        align-items: center;
        gap: 10px;
        color: #333;
    }

    .orders-container {
        padding: 20px;
    }

    .order-card {
        border: 1px solid #e1e5e9;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 15px;
        transition: all 0.3s;
    }

    .order-card.available {
        border-color: #007bff;
        background: #f8f9ff;
    }

    .order-card:hover {
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }

    .order-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }

    .business-info {
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: bold;
        color: #007bff;
    }

    .order-amount {
        font-size: 1.2rem;
        font-weight: bold;
        color: #28a745;
    }

    .order-details {
        margin-bottom: 15px;
    }

    .order-details > div {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 5px;
        color: #666;
        font-size: 0.9rem;
    }

    .order-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .btn-accept {
        background: #28a745;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 5px;
        cursor: pointer;
        font-weight: bold;
        transition: background 0.3s;
    }

    .btn-accept:hover {
        background: #218838;
    }

    .order-meta {
        text-align: right;
        color: #666;
        font-size: 0.9rem;
    }

    .commission {
        display: block;
        color: #28a745;
        font-weight: bold;
    }

    .no-orders {
        text-align: center;
        padding: 40px;
        color: #666;
    }

    .no-orders i {
        font-size: 3rem;
        margin-bottom: 20px;
        opacity: 0.5;
    }

    .current-delivery {
        padding: 20px;
    }

    .delivery-progress {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 30px;
        position: relative;
    }

    .progress-step {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 5px;
        z-index: 1;
        background: white;
        padding: 10px;
        border-radius: 50%;
        border: 2px solid #e1e5e9;
        color: #666;
    }

    .progress-step.active {
        border-color: #007bff;
        color: #007bff;
    }

    .progress-line {
        flex: 1;
        height: 2px;
        background: #e1e5e9;
        position: relative;
        top: -20px;
    }

    .delivery-details {
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 20px;
    }

    .customer-card {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 8px;
    }

    .customer-card h4 {
        margin: 0 0 10px 0;
        color: #333;
    }

    .customer-card p {
        margin: 5px 0;
        color: #666;
    }

    .delivery-actions {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .btn-action {
        background: #007bff;
        color: white;
        border: none;
        padding: 12px 20px;
        border-radius: 5px;
        cursor: pointer;
        font-weight: bold;
        transition: background 0.3s;
    }

    .btn-action:hover:not(:disabled) {
        background: #0056b3;
    }

    .btn-action:disabled {
        background: #6c757d;
        cursor: not-allowed;
    }

    .btn-call {
        background: #28a745;
        color: white;
        border: none;
        padding: 12px 20px;
        border-radius: 5px;
        cursor: pointer;
        font-weight: bold;
        transition: background 0.3s;
    }

    .btn-call:hover {
        background: #218838;
    }

    .recent-deliveries {
        padding: 20px;
    }

    .delivery-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 0;
        border-bottom: 1px solid #e1e5e9;
    }

    .delivery-item:last-child {
        border-bottom: none;
    }

    .delivery-info h4 {
        margin: 0 0 5px 0;
        color: #333;
    }

    .delivery-info p {
        margin: 2px 0;
        color: #666;
        font-size: 0.9rem;
    }

    .delivery-date {
        color: #999 !important;
    }

    .delivery-amount {
        font-weight: bold;
        color: #28a745;
    }

    .no-data {
        text-align: center;
        padding: 40px;
        color: #666;
        font-style: italic;
    }

    @media (max-width: 768px) {
        .header-content {
            flex-direction: column;
            gap: 15px;
            text-align: center;
        }

        .stats-section {
            grid-template-columns: repeat(2, 1fr);
        }

        .order-actions {
            flex-direction: column;
            gap: 10px;
        }

        .delivery-details {
            grid-template-columns: 1fr;
        }

        .delivery-progress {
            flex-direction: column;
            gap: 20px;
        }

        .progress-line {
            width: 2px;
            height: 20px;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
        }
    }
    </style>

    <script src="../assets/js/main.js"></script>
    <script>
    let driverCurrentStatus = <?php echo json_encode($driver['status']); ?>;

    // Basculer le statut en ligne/hors ligne
    document.getElementById('toggle-status').addEventListener('click', function() {
        const button = this;
        const currentStatus = driverCurrentStatus;
        const targetStatus = currentStatus === 'available' ? 'offline' : 'available';

        fetch('../api/update-driver-status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ status: targetStatus })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const statusDot = document.querySelector('.status-dot');
                statusDot.className = `status-dot status-${targetStatus}`;
                button.textContent = targetStatus === 'available' ? 'Se mettre hors ligne' : 'Se mettre en ligne';
                document.querySelector('.status-indicator span:last-child').textContent = targetStatus === 'available' ? 'En ligne' : 'Hors ligne';
                driverCurrentStatus = targetStatus;
                showNotification('Statut mis à jour', 'success');
            } else {
                showNotification('Erreur lors de la mise à jour du statut', 'error');
            }
        })
        .catch(error => {
            showNotification('Erreur de connexion', 'error');
        });
    });

    // Accepter une commande
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('btn-accept') || e.target.closest('.btn-accept')) {
            const orderId = e.target.closest('.btn-accept').dataset.orderId;

            if (confirm('Êtes-vous sûr de vouloir accepter cette commande ?')) {
                fetch('../api/accept-order.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ order_id: orderId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Commande acceptée !', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showNotification(data.message || 'Erreur lors de l\'acceptation', 'error');
                    }
                })
                .catch(error => {
                    showNotification('Erreur de connexion', 'error');
                });
            }
        }
    });

    // Actions de livraison (pickup/en route et deliver) via API
    document.addEventListener('click', function(e) {
        const pickupBtn = e.target.closest('.btn-pickup');
        if (pickupBtn) {
            const orderId = pickupBtn.dataset.orderId;
            const nextStatus = pickupBtn.dataset.nextStatus;
            if (!orderId || !nextStatus) return;

            if (confirm('Confirmer la mise à jour du statut ?')) {
                fetch('../api/driver-update-order-status.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ order_id: orderId, status: nextStatus })
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Statut mis à jour', 'success');
                        setTimeout(() => location.reload(), 700);
                    } else {
                        showNotification(data.message || 'Erreur', 'error');
                    }
                })
                .catch(() => showNotification('Erreur de connexion', 'error'));
            }
            return;
        }

        const deliverBtn = e.target.closest('.btn-deliver');
        if (deliverBtn) {
            const orderId = deliverBtn.dataset.orderId;
            if (!orderId) return;

            if (confirm('Confirmer que la livraison est terminée ?')) {
                fetch('../api/driver-update-order-status.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ order_id: orderId, status: 'delivered' })
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Livraison terminée !', 'success');
                        setTimeout(() => location.reload(), 800);
                    } else {
                        showNotification(data.message || 'Erreur', 'error');
                    }
                })
                .catch(() => showNotification('Erreur de connexion', 'error'));
            }
            return;
        }
    });

    // Poll notifications non lues (admin -> driver)
    async function pollNotifications() {
        try {
            const res = await fetch('../api/get-notifications.php?limit=10&unread_only=1', { credentials: 'same-origin' });
            const data = await res.json();
            if (!data.success || !Array.isArray(data.notifications) || data.notifications.length === 0) return;

            const ids = [];
            data.notifications.forEach(n => {
                if (n && n.id) ids.push(n.id);
                showNotification(n.message || 'Notification', 'info');
            });

            if (ids.length) {
                await fetch('../api/mark-notifications-read.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ ids })
                });
            }
        } catch (e) {
            // no-op
        }
    }

    pollNotifications();
    setInterval(pollNotifications, 20000);

    // Mise à jour automatique des commandes disponibles
    setInterval(function() {
        // Ici, vous pouvez ajouter une requête AJAX pour mettre à jour les commandes disponibles
        console.log('Mise à jour des commandes disponibles...');
    }, 30000);
    </script>
</body>
</html>