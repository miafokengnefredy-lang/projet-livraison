<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

if (!isset($_GET['id'])) {
    redirect('drivers.php');
}

$driverId = (int) $_GET['id'];
$conn = getDBConnection();

$stmt = $conn->prepare("
    SELECT d.*, u.email, u.first_name, u.last_name, u.phone
    FROM drivers d
    JOIN users u ON d.user_id = u.id
    WHERE d.id = ?
");
$stmt->execute([$driverId]);
$driver = $stmt->fetch();

if (!$driver) {
    redirect('drivers.php');
}

$statsStmt = $conn->prepare("
    SELECT
        COUNT(*) as total_orders,
        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders
    FROM orders
    WHERE driver_id = ?
");
$statsStmt->execute([$driverId]);
$stats = $statsStmt->fetch();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails Livreur - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="page-wrap">
        <header class="page-header">
            <h1><i class="fas fa-id-card"></i> Détails du livreur</h1>
            <a href="drivers.php" class="btn-secondary">Retour</a>
        </header>

        <div class="card">
            <h2>Informations du livreur</h2>
            <div class="table-responsive">
                <table class="admin-table">
                    <tbody>
                        <tr>
                            <th style="width: 260px;">Nom</th>
                            <td><?php echo htmlspecialchars($driver['first_name'] . ' ' . $driver['last_name']); ?></td>
                        </tr>
                        <tr>
                            <th>Email</th>
                            <td><?php echo htmlspecialchars($driver['email']); ?></td>
                        </tr>
                        <tr>
                            <th>Téléphone</th>
                            <td><?php echo htmlspecialchars($driver['phone']); ?></td>
                        </tr>
                        <tr>
                            <th>Type de véhicule</th>
                            <td><?php echo htmlspecialchars($driver['vehicle_type']); ?></td>
                        </tr>
                        <tr>
                            <th>Plaque</th>
                            <td><?php echo htmlspecialchars((string) ($driver['vehicle_plate'] ?? 'N/A')); ?></td>
                        </tr>
                        <tr>
                            <th>Permis</th>
                            <td><?php echo htmlspecialchars((string) ($driver['license_number'] ?? 'N/A')); ?></td>
                        </tr>
                        <tr>
                            <th>Statut</th>
                            <td><?php echo htmlspecialchars($driver['status']); ?></td>
                        </tr>
                        <tr>
                            <th>Compte vérifié</th>
                            <td><?php echo $driver['is_verified'] ? 'Oui' : 'Non'; ?></td>
                        </tr>
                        <tr>
                            <th>Note moyenne</th>
                            <td><?php echo number_format((float) $driver['rating'], 1); ?>/5</td>
                        </tr>
                        <tr>
                            <th>Date d'inscription</th>
                            <td><?php echo date('d/m/Y H:i', strtotime($driver['created_at'])); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h2>Statistiques</h2>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Total commandes</th>
                            <th>Livrées</th>
                            <th>Annulées</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><?php echo (int) ($stats['total_orders'] ?? 0); ?></td>
                            <td><?php echo (int) ($stats['delivered_orders'] ?? 0); ?></td>
                            <td><?php echo (int) ($stats['cancelled_orders'] ?? 0); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
