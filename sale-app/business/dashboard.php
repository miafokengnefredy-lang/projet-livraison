<?php
require_once '../config.php';
require_once '../classes/Order.php';

// Vérifier si l'utilisateur est connecté et est une entreprise
if (!isLoggedIn() || !hasRole('business')) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();

// Récupérer les informations de l'entreprise
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT * FROM businesses WHERE user_id = ?");
$stmt->execute([$user['id']]);
$business = $stmt->fetch();

if (!$business) {
    // Rediriger vers la configuration de l'entreprise
    redirect('setup.php');
}

// Statistiques
$stats = Order::getOrderStats($business['id']);

// Commandes récentes
$recentOrders = Order::getByBusiness($business['id'], null, 10);

// Commandes en cours
$activeOrders = Order::getByBusiness($business['id'], 'in_transit', 5);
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
    <div class="dashboard-container">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <h3><?php echo htmlspecialchars($business['business_name'] ?? 'Mon Entreprise'); ?></h3>
            </div>
            <ul class="sidebar-menu">
                <li class="active">
                    <a href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Tableau de bord
                    </a>
                </li>
                <li>
                    <a href="orders.php">
                        <i class="fas fa-shopping-cart"></i> Commandes
                    </a>
                </li>
                <li>
                    <a href="create-order.php">
                        <i class="fas fa-plus"></i> Nouvelle commande
                    </a>
                </li>
                <li>
                    <a href="drivers.php">
                        <i class="fas fa-motorcycle"></i> Livreurs
                    </a>
                </li>
                <li>
                    <a href="settings.php">
                        <i class="fas fa-cog"></i> Paramètres
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Main content -->
        <main class="main-content">
            <header class="content-header">
                <h1>Tableau de bord</h1>
                <div class="user-info">
                    <span>Bonjour, <?php echo htmlspecialchars($user['first_name']); ?></span>
                    <a href="../auth/logout.php" class="btn-secondary">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </a>
                </div>
            </header>

            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total_orders'] ?? 0; ?></h3>
                        <p>Total commandes</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['delivered_orders'] ?? 0; ?></h3>
                        <p>Commandes livrées</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo ($stats['total_orders'] ?? 0) - ($stats['delivered_orders'] ?? 0) - ($stats['cancelled_orders'] ?? 0); ?></h3>
                        <p>En cours</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-euro-sign"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['total_revenue'] ?? 0, 2, ',', ' '); ?>€</h3>
                        <p>Chiffre d'affaires</p>
                    </div>
                </div>
            </div>

            <div class="dashboard-grid">
                <!-- Commandes récentes -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3>Commandes récentes</h3>
                        <a href="orders.php" class="btn-link">Voir tout</a>
                    </div>
                    <div class="card-content">
                        <?php if (empty($recentOrders)): ?>
                            <p class="no-data">Aucune commande pour le moment</p>
                        <?php else: ?>
                            <div class="orders-list">
                                <?php foreach ($recentOrders as $order): ?>
                                    <div class="order-item">
                                        <div class="order-info">
                                            <h4><?php echo htmlspecialchars($order['order_number']); ?></h4>
                                            <p><?php echo htmlspecialchars($order['customer_name']); ?></p>
                                            <p><?php echo htmlspecialchars($order['customer_address']); ?></p>
                                        </div>
                                        <div class="order-status">
                                            <span class="status status-<?php echo $order['status']; ?>">
                                                <?php echo Order::getStatusOptions()[$order['status']] ?? $order['status']; ?>
                                            </span>
                                            <p class="order-amount"><?php echo number_format($order['total_amount'], 2, ',', ' '); ?>€</p>
                                        </div>
                                        <div class="order-actions">
                                            <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn-small">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Commandes en cours -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3>Commandes en cours de livraison</h3>
                    </div>
                    <div class="card-content">
                        <?php if (empty($activeOrders)): ?>
                            <p class="no-data">Aucune commande en cours</p>
                        <?php else: ?>
                            <div class="orders-list">
                                <?php foreach ($activeOrders as $order): ?>
                                    <div class="order-item active">
                                        <div class="order-info">
                                            <h4><?php echo htmlspecialchars($order['order_number']); ?></h4>
                                            <p><?php echo htmlspecialchars($order['customer_name']); ?></p>
                                            <p><?php echo htmlspecialchars($order['customer_address']); ?></p>
                                        </div>
                                        <div class="order-status">
                                            <span class="status status-in_transit">En livraison</span>
                                        </div>
                                        <div class="order-actions">
                                            <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn-small">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Graphique d'activité -->
                <div class="dashboard-card full-width">
                    <div class="card-header">
                        <h3>Activité des 7 derniers jours</h3>
                    </div>
                    <div class="card-content">
                        <canvas id="activityChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <style>
    .dashboard-container {
        display: flex;
        min-height: 100vh;
        background-color: #f8f9fa;
    }

    .sidebar {
        width: 250px;
        background: white;
        box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        position: fixed;
        height: 100vh;
        left: 0;
        top: 0;
        z-index: 100;
    }

    .sidebar-header {
        padding: 20px;
        border-bottom: 1px solid #e1e5e9;
    }

    .sidebar-menu {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .sidebar-menu li {
        border-bottom: 1px solid #f8f9fa;
    }

    .sidebar-menu li.active a {
        background-color: #007bff;
        color: white;
    }

    .sidebar-menu a {
        display: block;
        padding: 15px 20px;
        color: #333;
        text-decoration: none;
        transition: all 0.3s;
    }

    .sidebar-menu a:hover {
        background-color: #f8f9fa;
    }

    .sidebar-menu i {
        margin-right: 10px;
        width: 20px;
    }

    .main-content {
        flex: 1;
        margin-left: 250px;
        padding: 20px;
    }

    .content-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .user-info {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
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
        font-size: 2rem;
        color: #333;
    }

    .stat-content p {
        margin: 5px 0 0 0;
        color: #666;
        font-size: 0.9rem;
    }

    .dashboard-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    .dashboard-card {
        background: white;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        overflow: hidden;
    }

    .full-width {
        grid-column: 1 / -1;
    }

    .card-header {
        padding: 20px;
        border-bottom: 1px solid #e1e5e9;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .card-content {
        padding: 20px;
    }

    .btn-link {
        color: #007bff;
        text-decoration: none;
        font-size: 0.9rem;
    }

    .orders-list {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .order-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px;
        border: 1px solid #e1e5e9;
        border-radius: 5px;
        background: #f8f9fa;
    }

    .order-item.active {
        border-color: #007bff;
        background: #e7f3ff;
    }

    .order-info h4 {
        margin: 0 0 5px 0;
        color: #333;
    }

    .order-info p {
        margin: 2px 0;
        color: #666;
        font-size: 0.9rem;
    }

    .order-status {
        text-align: right;
    }

    .status {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: bold;
        text-transform: uppercase;
    }

    .status-pending { background: #fff3cd; color: #856404; }
    .status-confirmed { background: #d1ecf1; color: #0c5460; }
    .status-in_transit { background: #cce5ff; color: #004085; }
    .status-delivered { background: #d4edda; color: #155724; }
    .status-cancelled { background: #f8d7da; color: #721c24; }

    .order-amount {
        margin: 5px 0 0 0;
        font-weight: bold;
        color: #007bff;
    }

    .order-actions {
        display: flex;
        gap: 5px;
    }

    .btn-small {
        padding: 8px 12px;
        background: #007bff;
        color: white;
        text-decoration: none;
        border-radius: 5px;
        font-size: 0.8rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .no-data {
        text-align: center;
        color: #666;
        font-style: italic;
        padding: 40px 0;
    }

    @media (max-width: 768px) {
        .sidebar {
            transform: translateX(-100%);
        }

        .main-content {
            margin-left: 0;
        }

        .dashboard-grid {
            grid-template-columns: 1fr;
        }

        .content-header {
            flex-direction: column;
            gap: 15px;
            text-align: center;
        }
    }
    </style>

    <script src="../assets/js/main.js"></script>
    <script>
    // Graphique d'activité (données fictives pour l'exemple)
    const ctx = document.getElementById('activityChart').getContext('2d');
    const activityChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'],
            datasets: [{
                label: 'Commandes',
                data: [4, 7, 5, 8, 6, 9, 3],
                borderColor: '#007bff',
                backgroundColor: 'rgba(0, 123, 255, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });

    // Mise à jour automatique des données toutes les 30 secondes
    setInterval(function() {
        // Ici, vous pouvez ajouter une requête AJAX pour mettre à jour les statistiques
        console.log('Mise à jour des données...');
    }, 30000);
    </script>
</body>
</html>