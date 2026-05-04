<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('driver')) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();
$conn = getDBConnection();

$stmt = $conn->prepare("SELECT * FROM drivers WHERE user_id = ?");
$stmt->execute([(int) $user['id']]);
$driver = $stmt->fetch();

if (!$driver) {
    redirect('setup.php');
}

$stmt = $conn->prepare("
    SELECT
        COUNT(*) as delivered_count,
        SUM(subtotal) as subtotal_sum
    FROM orders
    WHERE driver_id = ? AND status = 'delivered'
");
$stmt->execute([(int) $driver['id']]);
$stats = $stmt->fetch();

$commissionTotal = calculateDriverCommission((float) ($stats['subtotal_sum'] ?? 0));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes gains - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="page-wrap">
        <header class="page-header">
            <h1>Mes gains</h1>
            <a href="dashboard.php" class="btn-secondary">Retour</a>
        </header>

        <div class="card">
            <div class="stats-grid-compact">
                <div class="stat-box">
                    <strong><?php echo (int) ($stats['delivered_count'] ?? 0); ?></strong>
                    <span>Livraisons</span>
                </div>
                <div class="stat-box">
                    <strong><?php echo number_format((float) $commissionTotal, 2, ',', ' '); ?> €</strong>
                    <span>Commission totale</span>
                </div>
            </div>
            <p style="margin-top: 12px; color: #666;">
                Les frais de livraison restent dans la recette de l’entreprise.
            </p>
        </div>
    </div>
</body>
</html>

