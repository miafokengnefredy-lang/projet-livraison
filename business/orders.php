<?php
require_once '../config.php';
require_once '../classes/Order.php';

if (!isLoggedIn() || !hasRole('business')) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();
$conn = getDBConnection();

$stmt = $conn->prepare("SELECT * FROM businesses WHERE user_id = ?");
$stmt->execute([$user['id']]);
$business = $stmt->fetch();

if (!$business) {
    redirect('setup.php');
}

$status = sanitize($_GET['status'] ?? '');
$q = sanitize($_GET['q'] ?? '');

$query = "SELECT * FROM orders WHERE business_id = ?";
$params = [(int) $business['id']];

if ($status !== '') {
    $query .= " AND status = ?";
    $params[] = $status;
}

if ($q !== '') {
    $query .= " AND (order_number LIKE ? OR customer_name LIKE ? OR customer_phone LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$query .= " ORDER BY created_at DESC LIMIT 100";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();
$statusOptions = Order::getStatusOptions();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commandes - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    
</head>
<body>
    <div class="page-wrap">
        <header class="page-header">
            <h1>Mes commandes</h1>
            <div>
                <a href="create-order.php" class="btn-primary">Nouvelle commande</a>
                <a href="dashboard.php" class="btn-secondary">Retour</a>
            </div>
        </header>

        <div class="card">
            <form method="GET" class="filter-row">
                <label>Recherche
                    <input type="text" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="N° commande, client, téléphone">
                </label>
                <label>Filtrer par statut
                    <select name="status">
                        <option value="">Tous</option>
                        <?php foreach ($statusOptions as $key => $label): ?>
                            <option value="<?php echo $key; ?>" <?php echo $status === $key ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" class="btn-primary">Appliquer</button>
                <a href="orders.php" class="btn-secondary">Réinitialiser</a>
            </form>
        </div>

        <div class="card">
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>N°</th>
                            <th>Client</th>
                            <th>Montant</th>
                            <th>Statut</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr><td colspan="6">Aucune commande trouvée.</td></tr>
                        <?php else: ?>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                    <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                    <td><?php echo number_format((float) $order['total_amount'], 2, ',', ' '); ?> €</td>
                                    <td>
                                        <span class="order-status-badge status-<?php echo htmlspecialchars($order['status']); ?>">
                                            <?php echo htmlspecialchars($statusOptions[$order['status']] ?? $order['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                                    <td><a class="btn-small" href="order-details.php?id=<?php echo (int) $order['id']; ?>">Voir</a></td>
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
