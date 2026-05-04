<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

$conn = getDBConnection();

// Récupérer toutes les commandes
$orders = $conn->query("
    SELECT o.*, b.business_name, u.first_name as driver_first_name, u.last_name as driver_last_name
    FROM orders o
    JOIN businesses b ON o.business_id = b.id
    LEFT JOIN drivers d ON o.driver_id = d.id
    LEFT JOIN users u ON d.user_id = u.id
    ORDER BY o.created_at DESC
    LIMIT 100
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Commandes - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-dashboard">
        <header class="admin-header">
            <h1><i class="fas fa-shopping-cart"></i> Gestion des Commandes</h1>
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
                                <th>N° Commande</th>
                                <th>Entreprise</th>
                                <th>Client</th>
                                <th>Livreur</th>
                                <th>Statut</th>
                                <th>Montant</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                <td><?php echo htmlspecialchars($order['business_name']); ?></td>
                                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                <td><?php echo $order['driver_first_name'] ? htmlspecialchars($order['driver_first_name'] . ' ' . $order['driver_last_name']) : 'Non assigné'; ?></td>
                                <td><span class="status-<?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span></td>
                                <td><?php echo number_format($order['total_amount'], 2, ',', ' '); ?> €</td>
                                <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn-small">Voir</a>
                                    <?php if ($order['status'] === 'pending'): ?>
                                        <a href="update-order.php?id=<?php echo $order['id']; ?>&status=confirmed" class="btn-small btn-success">Confirmer</a>
                                    <?php endif; ?>
                                    <?php if (in_array($order['status'], ['confirmed', 'preparing', 'ready'])): ?>
                                        <a href="update-order.php?id=<?php echo $order['id']; ?>&status=cancelled" class="btn-small btn-danger">Annuler</a>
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
    .status-pending { color: #f39c12; }
    .status-confirmed { color: #3498db; }
    .status-delivered { color: #27ae60; }
    .status-cancelled { color: #e74c3c; }
    .btn-small { padding: 0.25rem 0.5rem; font-size: 0.8rem; text-decoration: none; border-radius: 4px; margin-right: 0.25rem; }
    .btn-success { background: #27ae60; color: white; }
    .btn-danger { background: #e74c3c; color: white; }
    </style>
</body>
</html>