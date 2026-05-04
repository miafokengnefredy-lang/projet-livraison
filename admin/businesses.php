<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

$conn = getDBConnection();

// Récupérer toutes les entreprises
$businesses = $conn->query("
    SELECT b.*, u.email, u.first_name, u.last_name, u.phone as user_phone,
           COUNT(o.id) as total_orders,
           SUM(o.total_amount) as total_revenue
    FROM businesses b
    JOIN users u ON b.user_id = u.id
    LEFT JOIN orders o ON b.id = o.business_id
    GROUP BY b.id
    ORDER BY b.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Entreprises - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-dashboard">
        <header class="admin-header">
            <h1><i class="fas fa-building"></i> Gestion des Entreprises</h1>
            <div class="admin-actions">
                <a href="dashboard.php" class="btn-secondary"><i class="fas fa-arrow-left"></i> Retour</a>
            </div>
        </header>

        <div class="admin-content">
            <div class="admin-section">
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom</th>
                                <th>Type</th>
                                <th>Propriétaire</th>
                                <th>Statut</th>
                                <th>Commandes</th>
                                <th>Revenus</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($businesses as $business): ?>
                            <tr>
                                <td><?php echo $business['id']; ?></td>
                                <td><?php echo htmlspecialchars($business['business_name']); ?></td>
                                <td><?php echo htmlspecialchars($business['business_type']); ?></td>
                                <td><?php echo htmlspecialchars($business['first_name'] . ' ' . $business['last_name']); ?></td>
                                <td>
                                    <span class="status-<?php echo $business['is_approved'] ? 'active' : 'inactive'; ?>">
                                        <?php echo $business['is_approved'] ? 'Approuvée' : 'En attente'; ?>
                                    </span>
                                </td>
                                <td><?php echo $business['total_orders'] ?? 0; ?></td>
                                <td><?php echo number_format($business['total_revenue'] ?? 0, 2, ',', ' '); ?> €</td>
                                <td>
                                    <a href="business-details.php?id=<?php echo $business['id']; ?>" class="btn-small">Voir</a>
                                    <?php if (!$business['is_approved']): ?>
                                        <a href="approve-business.php?id=<?php echo $business['id']; ?>" class="btn-small btn-success">Approuver</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <style>
    .admin-dashboard { font-family: Arial, sans-serif; }
    .admin-header { background: #2c3e50; color: white; padding: 1rem; display: flex; justify-content: space-between; align-items: center; }
    .admin-content { padding: 2rem; }
    .admin-section { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    .table-responsive { overflow-x: auto; }
    .admin-table { width: 100%; border-collapse: collapse; }
    .admin-table th, .admin-table td { padding: 0.75rem; text-align: left; border-bottom: 1px solid #ecf0f1; }
    .admin-table th { background: #f8f9fa; font-weight: bold; }
    .status-active { color: #27ae60; font-weight: bold; }
    .status-inactive { color: #e74c3c; font-weight: bold; }
    .btn-small { padding: 0.25rem 0.5rem; font-size: 0.8rem; text-decoration: none; border-radius: 4px; margin-right: 0.25rem; }
    .btn-success { background: #27ae60; color: white; }
    </style>
</body>
</html>