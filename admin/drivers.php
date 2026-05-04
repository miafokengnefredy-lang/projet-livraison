<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

$conn = getDBConnection();

// Récupérer tous les livreurs
$drivers = $conn->query("
    SELECT d.*, u.email, u.first_name, u.last_name, u.phone as user_phone,
           COUNT(o.id) as total_deliveries,
           AVG(o.total_amount) as avg_delivery_value
    FROM drivers d
    JOIN users u ON d.user_id = u.id
    LEFT JOIN orders o ON d.id = o.driver_id AND o.status = 'delivered'
    GROUP BY d.id
    ORDER BY d.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Livreurs - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-dashboard">
        <header class="admin-header">
            <h1><i class="fas fa-truck"></i> Gestion des Livreurs</h1>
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
                                <th>Véhicule</th>
                                <th>Plaque</th>
                                <th>Statut</th>
                                <th>Livraisons</th>
                                <th>Note</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($drivers as $driver): ?>
                            <tr>
                                <td><?php echo $driver['id']; ?></td>
                                <td><?php echo htmlspecialchars($driver['first_name'] . ' ' . $driver['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($driver['vehicle_type']); ?></td>
                                <td><?php echo htmlspecialchars($driver['vehicle_plate']); ?></td>
                                <td>
                                    <span class="status-<?php echo $driver['status']; ?>">
                                        <?php
                                        $statusLabels = [
                                            'available' => 'Disponible',
                                            'busy' => 'Occupé',
                                            'offline' => 'Hors ligne'
                                        ];
                                        echo $statusLabels[$driver['status']] ?? ucfirst($driver['status']);
                                        ?>
                                    </span>
                                </td>
                                <td><?php echo $driver['total_deliveries'] ?? 0; ?></td>
                                <td><?php echo number_format($driver['rating'], 1); ?>/5</td>
                                <td>
                                    <a href="driver-details.php?id=<?php echo $driver['id']; ?>" class="btn-small">Voir</a>
                                    <?php if (!$driver['is_verified']): ?>
                                        <a href="verify-driver.php?id=<?php echo $driver['id']; ?>" class="btn-small btn-success">Vérifier</a>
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
    .status-available { color: #27ae60; font-weight: bold; }
    .status-busy { color: #f39c12; font-weight: bold; }
    .status-offline { color: #7f8c8d; font-weight: bold; }
    .btn-small { padding: 0.25rem 0.5rem; font-size: 0.8rem; text-decoration: none; border-radius: 4px; margin-right: 0.25rem; }
    .btn-success { background: #27ae60; color: white; }
    </style>
</body>
</html>