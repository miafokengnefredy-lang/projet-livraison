<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('driver')) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();
$conn = getDBConnection();

// Vérifier si le profil livreur existe déjà
$stmt = $conn->prepare("SELECT * FROM drivers WHERE user_id = ?");
$stmt->execute([$user['id']]);
$driver = $stmt->fetch();

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicleType = sanitize($_POST['vehicle_type'] ?? '');
    $vehiclePlate = sanitize($_POST['vehicle_plate'] ?? '');
    $licenseNumber = sanitize($_POST['license_number'] ?? '');

    // Validation
    if (empty($vehicleType)) $errors[] = "Le type de véhicule est requis.";
    if (empty($vehiclePlate)) $errors[] = "La plaque d'immatriculation est requise.";
    if (empty($licenseNumber)) $errors[] = "Le numéro de permis est requis.";

    if (empty($errors)) {
        if ($driver) {
            // Mise à jour
            $stmt = $conn->prepare("
                UPDATE drivers SET
                    vehicle_type = ?, vehicle_plate = ?, license_number = ?
                WHERE user_id = ?
            ");
            $stmt->execute([$vehicleType, $vehiclePlate, $licenseNumber, $user['id']]);
        } else {
            // Création
            $stmt = $conn->prepare("
                INSERT INTO drivers (user_id, vehicle_type, vehicle_plate, license_number)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$user['id'], $vehicleType, $vehiclePlate, $licenseNumber]);
        }

        $success = true;
        // Recharger les données
        $stmt = $conn->prepare("SELECT * FROM drivers WHERE user_id = ?");
        $stmt->execute([$user['id']]);
        $driver = $stmt->fetch();
    }
}

// Valeurs par défaut
$driver = $driver ?: [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuration Livreur - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="setup-container">
        <header class="setup-header">
            <h1><i class="fas fa-truck"></i> Configuration de votre profil livreur</h1>
            <p>Complétez vos informations pour commencer à livrer des commandes.</p>
        </header>

        <div class="setup-content">
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Profil livreur mis à jour avec succès !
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

            <form method="POST" class="setup-form">
                <div class="form-section">
                    <h2>Informations du véhicule</h2>

                    <div class="form-group">
                        <label for="vehicle_type">Type de véhicule *</label>
                        <select id="vehicle_type" name="vehicle_type" required>
                            <option value="">Sélectionnez un type</option>
                            <option value="bike" <?php echo ($driver['vehicle_type'] ?? '') === 'bike' ? 'selected' : ''; ?>>Vélo</option>
                            <option value="motorcycle" <?php echo ($driver['vehicle_type'] ?? '') === 'motorcycle' ? 'selected' : ''; ?>>Moto</option>
                            <option value="scooter" <?php echo ($driver['vehicle_type'] ?? '') === 'scooter' ? 'selected' : ''; ?>>Scooter</option>
                            <option value="car" <?php echo ($driver['vehicle_type'] ?? '') === 'car' ? 'selected' : ''; ?>>Voiture</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="vehicle_plate">Plaque d'immatriculation *</label>
                        <input type="text" id="vehicle_plate" name="vehicle_plate" value="<?php echo htmlspecialchars($driver['vehicle_plate'] ?? ''); ?>" placeholder="Ex: AB-123-CD" required>
                    </div>

                    <div class="form-group">
                        <label for="license_number">Numéro de permis de conduire *</label>
                        <input type="text" id="license_number" name="license_number" value="<?php echo htmlspecialchars($driver['license_number'] ?? ''); ?>" placeholder="Ex: 123456789" required>
                    </div>
                </div>

                <div class="form-section">
                    <h2>Documents requis</h2>
                    <p>Pour être approuvé en tant que livreur, vous devrez fournir :</p>
                    <ul>
                        <li>Une copie de votre permis de conduire</li>
                        <li>Un certificat d'assurance du véhicule</li>
                        <li>Une photo de votre véhicule</li>
                    </ul>
                    <p><em>Ces documents seront vérifiés par notre équipe avant l'approbation de votre compte.</em></p>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary btn-large">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                    <?php if ($driver): ?>
                        <a href="dashboard.php" class="btn-secondary">Aller au tableau de bord</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <style>
    .setup-container { max-width: 600px; margin: 0 auto; padding: 2rem; }
    .setup-header { text-align: center; margin-bottom: 2rem; }
    .setup-header h1 { color: #2c3e50; margin-bottom: 0.5rem; }
    .setup-content { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    .alert { padding: 1rem; border-radius: 4px; margin-bottom: 1rem; }
    .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    .setup-form { }
    .form-section { margin-bottom: 2rem; padding-bottom: 2rem; border-bottom: 1px solid #eee; }
    .form-section:last-child { border-bottom: none; }
    .form-section h2 { color: #2c3e50; margin-bottom: 1rem; }
    .form-group { margin-bottom: 1rem; }
    .form-group label { display: block; margin-bottom: 0.5rem; font-weight: bold; }
    .form-group input, .form-group select { width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; font-size: 1rem; }
    .form-section ul { margin: 1rem 0; padding-left: 1.5rem; }
    .form-section em { color: #7f8c8d; }
    .form-actions { text-align: center; padding-top: 2rem; border-top: 1px solid #eee; }
    .btn-large { padding: 0.75rem 2rem; font-size: 1.1rem; }
    </style>
</body>
</html>