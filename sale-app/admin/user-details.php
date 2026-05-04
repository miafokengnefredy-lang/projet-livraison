<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

if (!isset($_GET['id'])) {
    redirect('users.php');
}

$userId = (int)$_GET['id'];
$conn = getDBConnection();

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    redirect('users.php');
}

// Informations supplémentaires selon le rôle
$additionalInfo = null;
if ($user['role'] === 'business') {
    $stmt = $conn->prepare("SELECT * FROM businesses WHERE user_id = ?");
    $stmt->execute([$userId]);
    $additionalInfo = $stmt->fetch();
} elseif ($user['role'] === 'driver') {
    $stmt = $conn->prepare("SELECT * FROM drivers WHERE user_id = ?");
    $stmt->execute([$userId]);
    $additionalInfo = $stmt->fetch();
}

// Statistiques
$stats = [];
if ($user['role'] === 'business' && $additionalInfo) {
    $stats = $conn->query("SELECT COUNT(*) as total_orders, SUM(total_amount) as total_revenue FROM orders WHERE business_id = {$additionalInfo['id']}")->fetch();
} elseif ($user['role'] === 'driver' && $additionalInfo) {
    $stats = $conn->query("SELECT COUNT(*) as total_deliveries, AVG(rating) as avg_rating FROM orders WHERE driver_id = {$additionalInfo['id']} AND status = 'delivered'")->fetch();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails Utilisateur - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-dashboard">
        <header class="admin-header">
            <h1><i class="fas fa-user"></i> Détails de l'Utilisateur</h1>
            <div class="admin-actions">
                <a href="users.php" class="btn-secondary"><i class="fas fa-arrow-left"></i> Retour</a>
            </div>
        </header>

        <div class="admin-content">
            <div class="user-details-grid">
                <!-- Informations de base -->
                <div class="admin-section">
                    <h2>Informations Personnelles</h2>
                    <div class="info-grid">
                        <div class="info-item">
                            <strong>ID:</strong> <?php echo $user['id']; ?>
                        </div>
                        <div class="info-item">
                            <strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?>
                        </div>
                        <div class="info-item">
                            <strong>Prénom:</strong> <?php echo htmlspecialchars($user['first_name'] ?? 'Non défini'); ?>
                        </div>
                        <div class="info-item">
                            <strong>Nom:</strong> <?php echo htmlspecialchars($user['last_name'] ?? 'Non défini'); ?>
                        </div>
                        <div class="info-item">
                            <strong>Téléphone:</strong> <?php echo htmlspecialchars($user['phone'] ?? 'Non défini'); ?>
                        </div>
                        <div class="info-item">
                            <strong>Rôle:</strong> <?php echo ucfirst($user['role']); ?>
                        </div>
                        <div class="info-item">
                            <strong>Statut:</strong>
                            <span class="status-<?php echo $user['is_active'] ? 'active' : 'inactive'; ?>">
                                <?php echo $user['is_active'] ? 'Actif' : 'Inactif'; ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <strong>Inscription:</strong> <?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?>
                        </div>
                    </div>
                </div>

                <!-- Informations spécifiques au rôle -->
                <?php if ($additionalInfo): ?>
                <div class="admin-section">
                    <h2>Informations <?php echo ucfirst($user['role']); ?></h2>
                    <?php if ($user['role'] === 'business'): ?>
                        <div class="info-grid">
                            <div class="info-item">
                                <strong>Nom entreprise:</strong> <?php echo htmlspecialchars($additionalInfo['business_name']); ?>
                            </div>
                            <div class="info-item">
                                <strong>Type:</strong> <?php echo htmlspecialchars($additionalInfo['business_type']); ?>
                            </div>
                            <div class="info-item">
                                <strong>Adresse:</strong> <?php echo htmlspecialchars($additionalInfo['address']); ?>
                            </div>
                            <div class="info-item">
                                <strong>Téléphone:</strong> <?php echo htmlspecialchars($additionalInfo['phone']); ?>
                            </div>
                            <div class="info-item">
                                <strong>Email:</strong> <?php echo htmlspecialchars($additionalInfo['email']); ?>
                            </div>
                            <div class="info-item">
                                <strong>Approuvée:</strong>
                                <span class="status-<?php echo $additionalInfo['is_approved'] ? 'active' : 'inactive'; ?>">
                                    <?php echo $additionalInfo['is_approved'] ? 'Oui' : 'Non'; ?>
                                </span>
                            </div>
                        </div>
                    <?php elseif ($user['role'] === 'driver'): ?>
                        <div class="info-grid">
                            <div class="info-item">
                                <strong>Type véhicule:</strong> <?php echo htmlspecialchars($additionalInfo['vehicle_type']); ?>
                            </div>
                            <div class="info-item">
                                <strong>Plaque:</strong> <?php echo htmlspecialchars($additionalInfo['vehicle_plate']); ?>
                            </div>
                            <div class="info-item">
                                <strong>Permis:</strong> <?php echo htmlspecialchars($additionalInfo['license_number']); ?>
                            </div>
                            <div class="info-item">
                                <strong>Total livraisons:</strong> <?php echo $additionalInfo['total_deliveries']; ?>
                            </div>
                            <div class="info-item">
                                <strong>Note moyenne:</strong> <?php echo $additionalInfo['rating']; ?>/5
                            </div>
                            <div class="info-item">
                                <strong>Vérifié:</strong>
                                <span class="status-<?php echo $additionalInfo['is_verified'] ? 'active' : 'inactive'; ?>">
                                    <?php echo $additionalInfo['is_verified'] ? 'Oui' : 'Non'; ?>
                                </span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Statistiques -->
                <?php if (!empty($stats)): ?>
                <div class="admin-section">
                    <h2>Statistiques</h2>
                    <div class="stats-grid">
                        <?php foreach ($stats as $key => $value): ?>
                        <div class="stat-item">
                            <strong><?php echo ucfirst(str_replace('_', ' ', $key)); ?>:</strong>
                            <?php
                            if ($key === 'total_revenue' || $key === 'avg_rating') {
                                echo $key === 'total_revenue' ? number_format($value, 2, ',', ' ') . ' €' : number_format($value, 1);
                            } else {
                                echo $value;
                            }
                            ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Actions -->
            <div class="admin-section">
                <h2>Actions</h2>
                <div class="action-buttons">
                    <?php if ($user['is_active']): ?>
                        <a href="toggle-user.php?id=<?php echo $user['id']; ?>&action=deactivate" class="btn-warning">Désactiver le compte</a>
                    <?php else: ?>
                        <a href="toggle-user.php?id=<?php echo $user['id']; ?>&action=activate" class="btn-success">Activer le compte</a>
                    <?php endif; ?>
                    <a href="edit-user.php?id=<?php echo $user['id']; ?>" class="btn-primary">Modifier</a>
                </div>
            </div>
        </div>
    </div>

    <style>
    .admin-dashboard { font-family: Arial, sans-serif; }
    .admin-header { background: #2c3e50; color: white; padding: 1rem; display: flex; justify-content: space-between; align-items: center; }
    .admin-content { padding: 2rem; }
    .user-details-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 2rem; margin-bottom: 2rem; }
    .admin-section { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    .admin-section h2 { margin-top: 0; color: #2c3e50; }
    .info-grid { display: grid; grid-template-columns: 1fr; gap: 0.5rem; }
    .info-item { padding: 0.5rem 0; border-bottom: 1px solid #eee; }
    .info-item:last-child { border-bottom: none; }
    .status-active { color: #27ae60; font-weight: bold; }
    .status-inactive { color: #e74c3c; font-weight: bold; }
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; }
    .stat-item { background: #f8f9fa; padding: 1rem; border-radius: 4px; text-align: center; }
    .stat-item strong { display: block; color: #2c3e50; }
    .action-buttons { display: flex; gap: 1rem; flex-wrap: wrap; }
    .btn-warning { background: #f39c12; color: white; padding: 0.5rem 1rem; text-decoration: none; border-radius: 4px; }
    .btn-success { background: #27ae60; color: white; padding: 0.5rem 1rem; text-decoration: none; border-radius: 4px; }
    .btn-primary { background: #3498db; color: white; padding: 0.5rem 1rem; text-decoration: none; border-radius: 4px; }
    </style>
</body>
</html>