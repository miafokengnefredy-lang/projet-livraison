<?php
require_once '../config.php';
require_once '../classes/Order.php';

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

$deliveries = Order::getByDriver($driver['id'], 'delivered');
$deliveries = array_slice($deliveries, 0, 100);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes livraisons - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="page-wrap">
        <header class="page-header">
            <h1>Mes livraisons</h1>
            <a href="dashboard.php" class="btn-secondary">Retour</a>
        </header>

        <div class="card">
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>N°</th>
                            <th>Client</th>
                            <th>Adresse</th>
                            <th>Montant</th>
                            <th>Livrée le</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($deliveries)): ?>
                            <tr><td colspan="5">Aucune livraison.</td></tr>
                        <?php else: ?>
                            <?php foreach ($deliveries as $d): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($d['order_number']); ?></td>
                                    <td><?php echo htmlspecialchars($d['customer_name']); ?></td>
                                    <td><?php echo htmlspecialchars($d['customer_address']); ?></td>
                                    <td><?php echo number_format((float) $d['total_amount'], 2, ',', ' '); ?> €</td>
                                    <td><?php echo !empty($d['delivered_at']) ? date('d/m/Y H:i', strtotime($d['delivered_at'])) : 'N/A'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>

