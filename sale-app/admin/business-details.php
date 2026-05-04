<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

if (!isset($_GET['id'])) {
    redirect('businesses.php');
}

$businessId = (int)$_GET['id'];
$conn = getDBConnection();

$stmt = $conn->prepare("
    SELECT b.*, u.email, u.first_name, u.last_name, u.phone as user_phone
    FROM businesses b
    JOIN users u ON b.user_id = u.id
    WHERE b.id = ?
");
$stmt->execute([$businessId]);
$business = $stmt->fetch();

if (!$business) {
    redirect('businesses.php');
}

// Statistiques de l'entreprise
$stmt = $conn->prepare("
    SELECT
        COUNT(*) as total_orders,
        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
        SUM(total_amount) as total_revenue,
        AVG(total_amount) as avg_order_value
    FROM orders
    WHERE business_id = ?
");
$stmt->execute([$businessId]);
$stats = $stmt->fetch();

// Commandes récentes
$stmt = $conn->prepare("
    SELECT * FROM orders
    WHERE business_id = ?
    ORDER BY created_at DESC
    LIMIT 5
");
$stmt->execute([$businessId]);
$recentOrders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails Entreprise - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-dashboard">
        <header class="admin-header">
            <h1><i class="fas fa-building"></i> Détails de l'Entreprise</h1>
            <div class="admin-actions">
                <a href="businesses.php" class="btn-secondary"><i class="fas fa-arrow-left"></i> Retour</a>
            </div>
        </header>

        <div class="admin-content">
            <div class="business-details-grid">
                <!-- Informations générales -->
                <div class="admin-section">
                    <h2><?php echo htmlspecialchars($business['business_name']); ?></h2>
                    <div class="info-grid">
                        <div class="info-item">
                            <strong>ID:</strong> <?php echo $business['id']; ?>
                        </div>
                        <div class="info-item">
                            <strong>Type:</strong> <?php echo htmlspecialchars($business['business_type']); ?>
                        </div>
                        <div class="info-item">
                            <strong>Statut:</strong>
                            <span class="status-<?php echo $business['is_approved'] ? 'active' : 'inactive'; ?>">
                                <?php echo $business['is_approved'] ? 'Approuvée' : 'En attente'; ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <strong>Inscription:</strong> <?php echo date('d/m/Y', strtotime($business['created_at'])); ?>
                        </div>
                    </div>
                </div>

                <!-- Propriétaire -->
                <div class="admin-section">
                    <h2>Propriétaire</h2>
                    <div class="info-grid">
                        <div class="info-item">
                            <strong>Nom:</strong> <?php echo htmlspecialchars($business['first_name'] . ' ' . $business['last_name']); ?>
                        </div>
                        <div class="info-item">
                            <strong>Email:</strong> <?php echo htmlspecialchars($business['email']); ?>
                        </div>
                        <div class="info-item">
                            <strong>Téléphone:</strong> <?php echo htmlspecialchars($business['user_phone']); ?>
                        </div>
                    </div>
                </div>

                <!-- Contact et localisation -->
                <div class="admin-section">
                    <h2>Contact et Localisation</h2>
                    <div class="info-grid">
                        <div class="info-item">
                            <strong>Adresse:</strong> <?php echo htmlspecialchars($business['address']); ?>
                        </div>
                        <div class="info-item">
                            <strong>Téléphone entreprise:</strong> <?php echo htmlspecialchars($business['phone']); ?>
                        </div>
                        <div class="info-item">
                            <strong>Email entreprise:</strong> <?php echo htmlspecialchars($business['email']); ?>
                        </div>
                        <?php if ($business['description']): ?>
                        <div class="info-item">
                            <strong>Description:</strong> <?php echo htmlspecialchars($business['description']); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Statistiques -->
                <div class="admin-section">
                    <h2>Statistiques</h2>
                    <div class="stats-grid">
                        <div class="stat-item">
                            <strong>Total commandes:</strong> <?php echo number_format($stats['total_orders'] ?? 0); ?>
                        </div>
                        <div class="stat-item">
                            <strong>Commandes livrées:</strong> <?php echo number_format($stats['delivered_orders'] ?? 0); ?>
                        </div>
                        <div class="stat-item">
                            <strong>Revenus totaux:</strong> <?php echo number_format($stats['total_revenue'] ?? 0, 2, ',', ' '); ?> €
                        </div>
                        <div class="stat-item">
                            <strong>Valeur moyenne:</strong> <?php echo number_format($stats['avg_order_value'] ?? 0, 2, ',', ' '); ?> €
                        </div>
                    </div>
                </div>

                <!-- Commandes récentes -->
                <div class="admin-section">
                    <h2>Commandes Récentes</h2>
                    <?php if (!empty($recentOrders)): ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>N° Commande</th>
                                        <th>Statut</th>
                                        <th>Montant</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentOrders as $order): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                        <td><span class="status-<?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span></td>
                                        <td><?php echo number_format($order['total_amount'], 2, ',', ' '); ?> €</td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p>Aucune commande trouvée.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Actions -->
            <div class="admin-section">
                <h2>Actions</h2>
                <div class="action-buttons">
                    <?php if (!$business['is_approved']): ?>
                        <a href="approve-business.php?id=<?php echo $business['id']; ?>" class="btn-success">Approuver l'entreprise</a>
                    <?php endif; ?>
                    <a href="edit-business.php?id=<?php echo $business['id']; ?>" class="btn-primary">Modifier</a>
                </div>
            </div>
        </div>
    </div>

    <style>
    .admin-dashboard { font-family: Arial, sans-serif; }
    .admin-header { background: #2c3e50; color: white; padding: 1rem; display: flex; justify-content: space-between; align-items: center; }
    .admin-content { padding: 2rem; }
    .business-details-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 2rem; margin-bottom: 2rem; }
    .admin-section { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    .admin-section h2 { margin-top: 0; color: #2c3e50; }
    .info-grid { display: grid; grid-template-columns: 1fr; gap: 0.5rem; }
    .info-item { padding: 0.5rem 0; border-bottom: 1px solid #eee; }
    .info-item:last-child { border-bottom: none; }
    .status-active { color: #27ae60; font-weight: bold; }
    .status-inactive { color: #e74c3c; font-weight: bold; }
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; }
    .stat-item { background: #f8f9fa; padding: 1rem; border-radius: 4px; text-align: center; }
    .stat-item strong { display: block; color: #2c3e50; }
    .table-responsive { overflow-x: auto; }
    .admin-table { width: 100%; border-collapse: collapse; }
    .admin-table th, .admin-table td { padding: 0.75rem; text-align: left; border-bottom: 1px solid #ecf0f1; }
    .admin-table th { background: #f8f9fa; font-weight: bold; }
    .status-pending { color: #f39c12; }
    .status-confirmed { color: #3498db; }
    .status-delivered { color: #27ae60; }
    .status-cancelled { color: #e74c3c; }
    .action-buttons { display: flex; gap: 1rem; flex-wrap: wrap; }
    .btn-success { background: #27ae60; color: white; padding: 0.5rem 1rem; text-decoration: none; border-radius: 4px; }
    .btn-primary { background: #3498db; color: white; padding: 0.5rem 1rem; text-decoration: none; border-radius: 4px; }
    </style>
</body>
</html>