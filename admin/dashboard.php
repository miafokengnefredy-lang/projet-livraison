<?php
require_once '../config.php';

// Vérifier si l'utilisateur est admin
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();
$conn = getDBConnection();

// Statistiques générales
$stats = [
    'total_users' => $conn->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'total_businesses' => $conn->query("SELECT COUNT(*) FROM businesses")->fetchColumn(),
    'total_drivers' => $conn->query("SELECT COUNT(*) FROM drivers")->fetchColumn(),
    'total_orders' => $conn->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'pending_businesses' => $conn->query("SELECT COUNT(*) FROM businesses WHERE is_approved = FALSE")->fetchColumn(),
    'active_orders' => $conn->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending', 'confirmed', 'preparing', 'ready', 'picked_up', 'in_transit')")->fetchColumn(),
];

// Commandes récentes
$recentOrders = $conn->query("
    SELECT o.*, b.business_name, u.first_name, u.last_name
    FROM orders o
    JOIN businesses b ON o.business_id = b.id
    LEFT JOIN users u ON o.driver_id = u.id
    ORDER BY o.created_at DESC LIMIT 10
")->fetchAll();

// Entreprises en attente d'approbation
$pendingBusinesses = $conn->query("
    SELECT b.*, u.email, u.first_name, u.last_name
    FROM businesses b
    JOIN users u ON b.user_id = u.id
    WHERE b.is_approved = FALSE
    ORDER BY b.created_at DESC LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="admin-dashboard">
        <header class="admin-header">
            <h1><i class="fas fa-cog"></i> Panel d'Administration</h1>
            <div class="admin-actions">
                <a href="../auth/logout.php" class="btn-secondary"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </header>

        <div class="admin-content">
            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_users']; ?></h3>
                        <p>Utilisateurs</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-building"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_businesses']; ?></h3>
                        <p>Entreprises</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-truck"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_drivers']; ?></h3>
                        <p>Livreurs</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_orders']; ?></h3>
                        <p>Commandes</p>
                    </div>
                </div>
            </div>

            <div class="admin-grid">
                <!-- Commandes récentes -->
                <div class="admin-section">
                    <h2>Commandes Récentes</h2>
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>N° Commande</th>
                                    <th>Entreprise</th>
                                    <th>Client</th>
                                    <th>Statut</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $order): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                    <td><?php echo htmlspecialchars($order['business_name']); ?></td>
                                    <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                    <td><span class="status-<?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn-small">Voir</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Entreprises en attente -->
                <div class="admin-section">
                    <h2>Entreprises en Attente d'Approbation</h2>
                    <?php if (empty($pendingBusinesses)): ?>
                        <p>Aucune entreprise en attente.</p>
                    <?php else: ?>
                        <div class="pending-list">
                            <?php foreach ($pendingBusinesses as $business): ?>
                            <div class="pending-item">
                                <div class="pending-info">
                                    <h4><?php echo htmlspecialchars($business['business_name']); ?></h4>
                                    <p><?php echo htmlspecialchars($business['business_type']); ?> - <?php echo htmlspecialchars($business['email']); ?></p>
                                </div>
                                <div class="pending-actions">
                                    <a href="approve-business.php?id=<?php echo $business['id']; ?>" class="btn-success btn-small">Approuver</a>
                                    <a href="reject-business.php?id=<?php echo $business['id']; ?>" class="btn-danger btn-small">Rejeter</a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Menu de navigation admin -->
            <div class="admin-menu">
                <h2>Gestion</h2>
                <div class="menu-grid">
                    <a href="users.php" class="menu-item">
                        <i class="fas fa-users"></i>
                        <span>Gérer Utilisateurs</span>
                    </a>
                    <a href="businesses.php" class="menu-item">
                        <i class="fas fa-building"></i>
                        <span>Gérer Entreprises</span>
                    </a>
                    <a href="drivers.php" class="menu-item">
                        <i class="fas fa-truck"></i>
                        <span>Gérer Livreurs</span>
                    </a>
                    <a href="orders.php" class="menu-item">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Gérer Commandes</span>
                    </a>
                    <a href="settings.php" class="menu-item">
                        <i class="fas fa-cog"></i>
                        <span>Paramètres</span>
                    </a>
                    <a href="reports.php" class="menu-item">
                        <i class="fas fa-chart-bar"></i>
                        <span>Rapports</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <style>
    .admin-dashboard { font-family: Arial, sans-serif; }
    .admin-header { background: #2c3e50; color: white; padding: 1rem; display: flex; justify-content: space-between; align-items: center; }
    .admin-content { padding: 2rem; }
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
    .stat-card { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); display: flex; align-items: center; }
    .stat-icon { font-size: 2rem; color: #3498db; margin-right: 1rem; }
    .stat-info h3 { margin: 0; font-size: 2rem; color: #2c3e50; }
    .stat-info p { margin: 0; color: #7f8c8d; }
    .admin-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; margin-bottom: 2rem; }
    .admin-section { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    .admin-section h2 { margin-top: 0; color: #2c3e50; }
    .table-responsive { overflow-x: auto; }
    .admin-table { width: 100%; border-collapse: collapse; }
    .admin-table th, .admin-table td { padding: 0.75rem; text-align: left; border-bottom: 1px solid #ecf0f1; }
    .admin-table th { background: #f8f9fa; font-weight: bold; }
    .status-pending { color: #f39c12; }
    .status-confirmed { color: #3498db; }
    .status-delivered { color: #27ae60; }
    .status-cancelled { color: #e74c3c; }
    .btn-small { padding: 0.25rem 0.5rem; font-size: 0.8rem; text-decoration: none; border-radius: 4px; }
    .pending-list { display: flex; flex-direction: column; gap: 1rem; }
    .pending-item { display: flex; justify-content: space-between; align-items: center; padding: 1rem; background: #f8f9fa; border-radius: 4px; }
    .pending-actions { display: flex; gap: 0.5rem; }
    .admin-menu { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    .menu-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; }
    .menu-item { display: flex; flex-direction: column; align-items: center; padding: 1rem; text-decoration: none; color: #2c3e50; border: 1px solid #ecf0f1; border-radius: 8px; transition: all 0.3s; }
    .menu-item:hover { background: #3498db; color: white; }
    .menu-item i { font-size: 2rem; margin-bottom: 0.5rem; }
    </style>
</body>
</html>