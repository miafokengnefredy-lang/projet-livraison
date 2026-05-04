<?php
require_once '../config.php';
require_once '../classes/Order.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

if (!isset($_GET['id'])) {
    redirect('orders.php');
}

$orderId = (int)$_GET['id'];
$conn = getDBConnection();

// Récupérer la commande
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    redirect('orders.php');
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $driverId = (int)$_POST['driver_id'];

    if ($driverId) {
        try {
            // Assigner le livreur : la commande reste en statut "confirmée"
            // et apparaîtra dans les commandes disponibles uniquement pour ce livreur.
            $orderObj = new Order();
            $orderObj->load($orderId);
            $orderObj->assignDriver($driverId);
            $orderObj->updateStatus('confirmed', 'Livreur assigné par l\'administrateur');

            // Notification au livreur
            $stmt = $conn->prepare("INSERT INTO notifications (user_id, order_id, title, message) VALUES ((SELECT user_id FROM drivers WHERE id = ?), ?, 'Nouvelle commande', 'Une nouvelle commande vous a été assignée.')");
            $stmt->execute([$driverId, $orderId]);

            $success = true;
            redirect('order-details.php?id=' . $orderId . '&success=assigned');
        } catch (Exception $e) {
            $errors[] = "Erreur lors de l'assignation: " . $e->getMessage();
        }
    } else {
        $errors[] = "Veuillez sélectionner un livreur.";
    }
}

// Récupérer les livreurs disponibles
$availableDrivers = $conn->query("
    SELECT d.id, u.first_name, u.last_name, d.vehicle_type, d.status
    FROM drivers d
    JOIN users u ON d.user_id = u.id
    WHERE d.is_verified = 1 AND d.status = 'available'
    ORDER BY u.first_name, u.last_name
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assigner Livreur - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-dashboard">
        <header class="admin-header">
            <h1><i class="fas fa-user-plus"></i> Assigner un livreur</h1>
            <div class="admin-actions">
                <a href="order-details.php?id=<?php echo $orderId; ?>" class="btn-secondary"><i class="fas fa-arrow-left"></i> Retour</a>
            </div>
        </header>

        <div class="admin-content">
            <!-- Détails de la commande -->
            <div class="admin-section">
                <h2>Commande #<?php echo htmlspecialchars($order['order_number']); ?></h2>
                <div class="order-summary">
                    <div class="summary-item">
                        <strong>Client:</strong> <?php echo htmlspecialchars($order['customer_name']); ?>
                    </div>
                    <div class="summary-item">
                        <strong>Adresse:</strong> <?php echo htmlspecialchars($order['customer_address']); ?>
                    </div>
                    <div class="summary-item">
                        <strong>Montant:</strong> <?php echo number_format($order['total_amount'], 2, ',', ' '); ?> €
                    </div>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Livreur assigné avec succès !
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" class="assign-form">
                <div class="admin-section">
                    <h2>Sélectionner un livreur</h2>

                    <?php if (!empty($availableDrivers)): ?>
                        <div class="drivers-list">
                            <?php foreach ($availableDrivers as $driver): ?>
                            <div class="driver-card">
                                <div class="driver-info">
                                    <div class="driver-name">
                                        <input type="radio" id="driver_<?php echo $driver['id']; ?>" name="driver_id" value="<?php echo $driver['id']; ?>" required>
                                        <label for="driver_<?php echo $driver['id']; ?>">
                                            <?php echo htmlspecialchars($driver['first_name'] . ' ' . $driver['last_name']); ?>
                                        </label>
                                    </div>
                                    <div class="driver-details">
                                        <span class="vehicle-type">
                                            <i class="fas fa-<?php echo $driver['vehicle_type'] === 'bike' ? 'bicycle' : ($driver['vehicle_type'] === 'motorcycle' ? 'motorcycle' : 'car'); ?>"></i>
                                            <?php echo ucfirst($driver['vehicle_type']); ?>
                                        </span>
                                        <span class="status status-<?php echo $driver['status']; ?>">
                                            <?php echo ucfirst($driver['status']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn-primary btn-large">
                                <i class="fas fa-user-plus"></i> Assigner ce livreur
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i> Aucun livreur disponible actuellement.
                        </div>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <style>
    .admin-dashboard { font-family: Arial, sans-serif; }
    .admin-header { background: #2c3e50; color: white; padding: 1rem; display: flex; justify-content: space-between; align-items: center; }
    .admin-content { padding: 2rem; }
    .admin-section { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 2rem; }
    .admin-section h2 { margin-top: 0; color: #2c3e50; }
    .order-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; }
    .summary-item { padding: 0.5rem 0; border-bottom: 1px solid #eee; }
    .summary-item:last-child { border-bottom: none; }
    .alert { padding: 1rem; border-radius: 4px; margin-bottom: 1rem; }
    .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    .alert-warning { background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
    .assign-form { }
    .drivers-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
    .driver-card { border: 2px solid #eee; border-radius: 8px; padding: 1rem; transition: all 0.3s; }
    .driver-card:hover { border-color: #3498db; }
    .driver-info { }
    .driver-name { margin-bottom: 0.5rem; }
    .driver-name input[type="radio"] { margin-right: 0.5rem; }
    .driver-name label { font-weight: bold; cursor: pointer; }
    .driver-details { display: flex; justify-content: space-between; align-items: center; }
    .vehicle-type { color: #7f8c8d; }
    .vehicle-type i { margin-right: 0.25rem; }
    .status-available { color: #27ae60; font-weight: bold; }
    .status-busy { color: #f39c12; font-weight: bold; }
    .status-offline { color: #e74c3c; font-weight: bold; }
    .form-actions { text-align: center; padding-top: 2rem; border-top: 1px solid #eee; }
    .btn-large { padding: 0.75rem 2rem; font-size: 1.1rem; }
    .btn-primary { background: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer; }
    </style>
</body>
</html>