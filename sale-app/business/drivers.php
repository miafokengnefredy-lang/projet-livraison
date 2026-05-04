<?php
require_once '../config.php';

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

// Évite les erreurs fatales si les tables n'ont pas encore été créées dans la DB.
$conn->exec("
    CREATE TABLE IF NOT EXISTS business_favorite_drivers (
        id INT(11) PRIMARY KEY AUTO_INCREMENT,
        business_id INT(11) NOT NULL,
        driver_id INT(11) NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_fav (business_id, driver_id),
        FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
        FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE
    )
");

$conn->exec("
    CREATE TABLE IF NOT EXISTS driver_ratings (
        id INT(11) PRIMARY KEY AUTO_INCREMENT,
        business_id INT(11) NOT NULL,
        driver_id INT(11) NOT NULL,
        rating TINYINT NOT NULL,
        comment LONGTEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_rating (business_id, driver_id),
        FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
        FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE
    )
");

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');
    $driverId = (int) ($_POST['driver_id'] ?? 0);

    if ($driverId <= 0) {
        $error = 'Livreur invalide.';
    } else {
        try {
            if ($action === 'toggle_favorite') {
                $stmt = $conn->prepare("SELECT id FROM business_favorite_drivers WHERE business_id = ? AND driver_id = ?");
                $stmt->execute([(int) $business['id'], $driverId]);
                $exists = $stmt->fetchColumn();

                if ($exists) {
                    $stmt = $conn->prepare("DELETE FROM business_favorite_drivers WHERE business_id = ? AND driver_id = ?");
                    $stmt->execute([(int) $business['id'], $driverId]);
                    $success = 'Livreur retiré des favoris.';
                } else {
                    $stmt = $conn->prepare("INSERT INTO business_favorite_drivers (business_id, driver_id) VALUES (?, ?)");
                    $stmt->execute([(int) $business['id'], $driverId]);
                    $success = 'Livreur ajouté aux favoris.';
                }
            } elseif ($action === 'rate_driver') {
                $rating = (int) ($_POST['rating'] ?? 0);
                $comment = sanitize($_POST['comment'] ?? '');

                if ($rating < 1 || $rating > 5) {
                    $error = 'La note doit être entre 1 et 5.';
                } else {
                    $stmt = $conn->prepare("
                        INSERT INTO driver_ratings (business_id, driver_id, rating, comment)
                        VALUES (?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)
                    ");
                    $stmt->execute([(int) $business['id'], $driverId, $rating, $comment]);

                    // Mettre à jour la note moyenne du livreur
                    $stmt = $conn->prepare("UPDATE drivers SET rating = (SELECT AVG(rating) FROM driver_ratings WHERE driver_id = ?) WHERE id = ?");
                    $stmt->execute([$driverId, $driverId]);

                    $success = 'Note enregistrée.';
                }
            }
        } catch (Exception $e) {
            $error = 'Erreur lors de l\'enregistrement.';
        }
    }
}

$drivers = $conn->query("
    SELECT d.*, u.first_name, u.last_name, u.phone,
    (
        SELECT COUNT(*)
        FROM orders o
        WHERE o.driver_id = d.id AND o.business_id = " . (int) $business['id'] . "
    ) as deliveries_for_business
    FROM drivers d
    JOIN users u ON u.id = d.user_id
    WHERE d.is_verified = TRUE
    ORDER BY d.status = 'available' DESC, d.rating DESC
")->fetchAll();

$stmt = $conn->prepare("SELECT driver_id FROM business_favorite_drivers WHERE business_id = ?");
$stmt->execute([(int) $business['id']]);
$favoriteIds = array_map('intval', array_column($stmt->fetchAll(), 'driver_id'));
$favoriteMap = array_fill_keys($favoriteIds, true);

$stmt = $conn->prepare("SELECT driver_id, rating, comment FROM driver_ratings WHERE business_id = ?");
$stmt->execute([(int) $business['id']]);
$myRatings = [];
foreach ($stmt->fetchAll() as $row) {
    $myRatings[(int) $row['driver_id']] = $row;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Livreurs - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    
</head>
<body>
    <div class="page-wrap">
        <header class="page-header">
            <h1>Livreurs disponibles</h1>
            <a href="dashboard.php" class="btn-secondary">Retour</a>
        </header>

        <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <div class="card">
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Téléphone</th>
                            <th>Véhicule</th>
                            <th>Statut</th>
                            <th>Note</th>
                            <th>Livraisons pour moi</th>
                            <th>Favori</th>
                            <th>Noter</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($drivers)): ?>
                            <tr><td colspan="8">Aucun livreur vérifié.</td></tr>
                        <?php else: ?>
                            <?php foreach ($drivers as $driver): ?>
                                <?php $did = (int) $driver['id']; ?>
                                <?php $isFav = !empty($favoriteMap[$did]); ?>
                                <?php $myRate = $myRatings[$did]['rating'] ?? null; ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($driver['first_name'] . ' ' . $driver['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($driver['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($driver['vehicle_type']); ?></td>
                                    <td><?php echo htmlspecialchars($driver['status']); ?></td>
                                    <td><?php echo number_format((float) $driver['rating'], 1); ?>/5</td>
                                    <td><?php echo (int) $driver['deliveries_for_business']; ?></td>
                                    <td>
                                        <form method="POST" style="display:inline">
                                            <input type="hidden" name="action" value="toggle_favorite">
                                            <input type="hidden" name="driver_id" value="<?php echo $did; ?>">
                                            <button type="submit" class="<?php echo $isFav ? 'btn-success' : 'btn-secondary'; ?>">
                                                <?php echo $isFav ? '★' : '☆'; ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td>
                                        <form method="POST" class="driver-rate-form">
                                            <input type="hidden" name="action" value="rate_driver">
                                            <input type="hidden" name="driver_id" value="<?php echo $did; ?>">
                                            <select name="rating">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <option value="<?php echo $i; ?>" <?php echo ((int)$myRate === $i) ? 'selected' : ''; ?>><?php echo $i; ?> ★</option>
                                                <?php endfor; ?>
                                            </select>
                                            <button type="submit" class="btn-primary">OK</button>
                                        </form>
                                    </td>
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
