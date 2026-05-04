<?php
require_once '../config.php';
require_once '../classes/Order.php';

if (!isLoggedIn() || !hasRole('driver')) {
    redirect('../auth/login.php');
}

$availableOrders = Order::getAvailableOrders(50);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commandes disponibles - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="page-wrap">
        <header class="page-header">
            <h1>Commandes disponibles</h1>
            <a href="dashboard.php" class="btn-secondary">Retour</a>
        </header>

        <div class="card">
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>N°</th>
                            <th>Entreprise</th>
                            <th>Client</th>
                            <th>Adresse</th>
                            <th>Montant</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($availableOrders)): ?>
                            <tr><td colspan="5">Aucune commande disponible.</td></tr>
                        <?php else: ?>
                            <?php foreach ($availableOrders as $order): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                    <td><?php echo htmlspecialchars($order['business_name']); ?></td>
                                    <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                    <td><?php echo htmlspecialchars($order['customer_address']); ?></td>
                                    <td><?php echo number_format((float) $order['total_amount'], 2, ',', ' '); ?> €</td>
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

