<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

$conn = getDBConnection();

// Statistiques générales
$generalStats = [
    'total_users' => $conn->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'total_businesses' => $conn->query("SELECT COUNT(*) FROM businesses WHERE is_approved = 1")->fetchColumn(),
    'total_drivers' => $conn->query("SELECT COUNT(*) FROM drivers WHERE is_verified = 1")->fetchColumn(),
    'total_orders' => $conn->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'delivered_orders' => $conn->query("SELECT COUNT(*) FROM orders WHERE status = 'delivered'")->fetchColumn(),
    'total_revenue' => $conn->query("SELECT SUM(total_amount) FROM orders WHERE status = 'delivered'")->fetchColumn(),
];

// Statistiques par période (dernier mois)
$lastMonth = date('Y-m-01', strtotime('-1 month'));
$thisMonth = date('Y-m-01');

$monthlyStats = $conn->prepare("
    SELECT
        COUNT(*) as orders_count,
        SUM(total_amount) as revenue,
        AVG(total_amount) as avg_order_value
    FROM orders
    WHERE status = 'delivered' AND created_at >= ?
");
$monthlyStats->execute([$lastMonth]);
$monthlyStats = $monthlyStats->fetch();

// Top entreprises
$topBusinesses = $conn->query("
    SELECT b.business_name, COUNT(o.id) as orders_count, SUM(o.total_amount) as revenue
    FROM businesses b
    LEFT JOIN orders o ON b.id = o.business_id AND o.status = 'delivered'
    WHERE b.is_approved = 1
    GROUP BY b.id
    ORDER BY revenue DESC
    LIMIT 10
")->fetchAll();

// Top livreurs
$topDrivers = $conn->query("
    SELECT u.first_name, u.last_name, COUNT(o.id) as deliveries_count, AVG(o.total_amount) as avg_delivery_value, AVG(d.rating) as rating
    FROM drivers d
    JOIN users u ON d.user_id = u.id
    LEFT JOIN orders o ON d.id = o.driver_id AND o.status = 'delivered'
    WHERE d.is_verified = 1
    GROUP BY d.id
    ORDER BY deliveries_count DESC
    LIMIT 10
")->fetchAll();

// Commandes par statut
$ordersByStatus = $conn->query("
    SELECT status, COUNT(*) as count
    FROM orders
    GROUP BY status
    ORDER BY count DESC
")->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapports - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="admin-dashboard">
        <header class="admin-header">
            <h1><i class="fas fa-chart-bar"></i> Rapports et Statistiques</h1>
            <div class="admin-actions">
                <a href="dashboard.php" class="btn-secondary"><i class="fas fa-arrow-left"></i> Retour</a>
            </div>
        </header>

        <div class="admin-content">
            <!-- Statistiques générales -->
            <div class="stats-overview">
                <h2>Aperçu général</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-users"></i></div>
                        <div class="stat-info">
                            <h3><?php echo number_format($generalStats['total_users']); ?></h3>
                            <p>Utilisateurs inscrits</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-building"></i></div>
                        <div class="stat-info">
                            <h3><?php echo number_format($generalStats['total_businesses']); ?></h3>
                            <p>Entreprises actives</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-truck"></i></div>
                        <div class="stat-info">
                            <h3><?php echo number_format($generalStats['total_drivers']); ?></h3>
                            <p>Livreurs vérifiés</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
                        <div class="stat-info">
                            <h3><?php echo number_format($generalStats['total_orders']); ?></h3>
                            <p>Total commandes</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-info">
                            <h3><?php echo number_format($generalStats['delivered_orders']); ?></h3>
                            <p>Commandes livrées</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-euro-sign"></i></div>
                        <div class="stat-info">
                            <h3><?php echo number_format($generalStats['total_revenue'], 2, ',', ' '); ?> €</h3>
                            <p>Revenus totaux</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="reports-grid">
                <!-- Statistiques mensuelles -->
                <div class="admin-section">
                    <h2>Statistiques du mois dernier</h2>
                    <div class="monthly-stats">
                        <div class="stat-item">
                            <strong>Commandes livrées:</strong> <?php echo number_format($monthlyStats['orders_count'] ?? 0); ?>
                        </div>
                        <div class="stat-item">
                            <strong>Revenus:</strong> <?php echo number_format($monthlyStats['revenue'] ?? 0, 2, ',', ' '); ?> €
                        </div>
                        <div class="stat-item">
                            <strong>Valeur moyenne:</strong> <?php echo number_format($monthlyStats['avg_order_value'] ?? 0, 2, ',', ' '); ?> €
                        </div>
                    </div>
                </div>

                <!-- Top entreprises -->
                <div class="admin-section">
                    <h2>Top 10 Entreprises</h2>
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Entreprise</th>
                                    <th>Commandes</th>
                                    <th>Revenus</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topBusinesses as $business): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($business['business_name']); ?></td>
                                    <td><?php echo number_format($business['orders_count'] ?? 0); ?></td>
                                    <td><?php echo number_format($business['revenue'] ?? 0, 2, ',', ' '); ?> €</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Top livreurs -->
                <div class="admin-section">
                    <h2>Top 10 Livreurs</h2>
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Livreur</th>
                                    <th>Livraisons</th>
                                    <th>Note moyenne</th>
                                    <th>Valeur moyenne</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topDrivers as $driver): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($driver['first_name'] . ' ' . $driver['last_name']); ?></td>
                                    <td><?php echo number_format($driver['deliveries_count'] ?? 0); ?></td>
                                    <td><?php echo number_format($driver['rating'] ?? 0, 1); ?>/5</td>
                                    <td><?php echo number_format($driver['avg_delivery_value'] ?? 0, 2, ',', ' '); ?> €</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Répartition des statuts -->
                <div class="admin-section">
                    <h2>Répartition des commandes par statut</h2>
                    <canvas id="statusChart" width="400" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Graphique des statuts
    const statusData = <?php echo json_encode($ordersByStatus); ?>;
    const ctx = document.getElementById('statusChart').getContext('2d');
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: Object.keys(statusData).map(status => {
                const labels = {
                    'pending': 'En attente',
                    'confirmed': 'Confirmée',
                    'preparing': 'En préparation',
                    'ready': 'Prête',
                    'picked_up': 'Récupérée',
                    'in_transit': 'En livraison',
                    'delivered': 'Livrée',
                    'cancelled': 'Annulée'
                };
                return labels[status] || status;
            }),
            datasets: [{
                data: Object.values(statusData),
                backgroundColor: [
                    '#f39c12', '#3498db', '#9b59b6', '#1abc9c',
                    '#34495e', '#e67e22', '#27ae60', '#e74c3c'
                ]
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom',
                }
            }
        }
    });
    </script>

    <style>
    .admin-dashboard { font-family: Arial, sans-serif; }
    .admin-header { background: #2c3e50; color: white; padding: 1rem; display: flex; justify-content: space-between; align-items: center; }
    .admin-content { padding: 2rem; }
    .stats-overview { margin-bottom: 2rem; }
    .stats-overview h2 { color: #2c3e50; margin-bottom: 1rem; }
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
    .stat-card { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); display: flex; align-items: center; }
    .stat-icon { font-size: 2rem; color: #3498db; margin-right: 1rem; }
    .stat-info h3 { margin: 0; font-size: 2rem; color: #2c3e50; }
    .stat-info p { margin: 0; color: #7f8c8d; }
    .reports-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 2rem; }
    .admin-section { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    .admin-section h2 { margin-top: 0; color: #2c3e50; }
    .monthly-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; }
    .stat-item { background: #f8f9fa; padding: 1rem; border-radius: 4px; text-align: center; }
    .stat-item strong { display: block; color: #2c3e50; }
    .table-responsive { overflow-x: auto; }
    .admin-table { width: 100%; border-collapse: collapse; }
    .admin-table th, .admin-table td { padding: 0.75rem; text-align: left; border-bottom: 1px solid #ecf0f1; }
    .admin-table th { background: #f8f9fa; font-weight: bold; }
    </style>
</body>
</html>