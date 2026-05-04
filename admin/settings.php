<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

$conn = getDBConnection();

// Récupérer tous les paramètres
$settings = $conn->query("SELECT setting_key, setting_value FROM settings ORDER BY setting_key")->fetchAll(PDO::FETCH_KEY_PAIR);

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'setting_') === 0) {
            $settingKey = substr($key, 8);
            $stmt = $conn->prepare("
                INSERT INTO settings (setting_key, setting_value)
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
            ");
            $stmt->execute([$settingKey, sanitize($value)]);
        }
    }
    $success = true;
    // Recharger les paramètres
    $settings = $conn->query("SELECT setting_key, setting_value FROM settings ORDER BY setting_key")->fetchAll(PDO::FETCH_KEY_PAIR);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres Système - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-dashboard">
        <header class="admin-header">
            <h1><i class="fas fa-cog"></i> Paramètres Système</h1>
            <div class="admin-actions">
                <a href="dashboard.php" class="btn-secondary"><i class="fas fa-arrow-left"></i> Retour</a>
            </div>
        </header>

        <div class="admin-content">
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Paramètres mis à jour avec succès !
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

            <form method="POST" class="settings-form">
                <div class="settings-grid">
                    <!-- Paramètres généraux -->
                    <div class="admin-section">
                        <h2>Paramètres Généraux</h2>

                        <div class="form-group">
                            <label for="platform_name">Nom de la plateforme</label>
                            <input type="text" id="platform_name" name="setting_platform_name" value="<?php echo htmlspecialchars($settings['platform_name'] ?? 'E-Delivery Hub'); ?>">
                        </div>

                        <div class="form-group">
                            <label for="support_email">Email de support</label>
                            <input type="email" id="support_email" name="setting_support_email" value="<?php echo htmlspecialchars($settings['support_email'] ?? 'support@edeliveryhub.com'); ?>">
                        </div>

                        <div class="form-group">
                            <label for="max_delivery_radius">Rayon de livraison maximum (km)</label>
                            <input type="number" id="max_delivery_radius" name="setting_max_delivery_radius" value="<?php echo htmlspecialchars($settings['max_delivery_radius'] ?? '20'); ?>" min="1" max="100">
                        </div>
                    </div>

                    <!-- Paramètres financiers -->
                    <div class="admin-section">
                        <h2>Paramètres Financiers</h2>

                        <div class="form-group">
                            <label for="default_delivery_fee">Frais de livraison par défaut (€)</label>
                            <input type="number" id="default_delivery_fee" name="setting_default_delivery_fee" value="<?php echo htmlspecialchars($settings['default_delivery_fee'] ?? '3.00'); ?>" step="0.01" min="0">
                        </div>

                        <div class="form-group">
                            <label for="express_fee">Supplément livraison express (€)</label>
                            <input type="number" id="express_fee" name="setting_express_fee" value="<?php echo htmlspecialchars($settings['express_fee'] ?? '2.00'); ?>" step="0.01" min="0">
                        </div>

                        <div class="form-group">
                            <label for="commission_rate">Taux de commission (%)</label>
                            <input type="number" id="commission_rate" name="setting_commission_rate" value="<?php echo htmlspecialchars(($settings['commission_rate'] ?? '0.10') * 100); ?>" step="0.01" min="0" max="100">
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary btn-large">
                        <i class="fas fa-save"></i> Enregistrer les paramètres
                    </button>
                </div>
            </form>
        </div>
    </div>

    <style>
    .admin-dashboard { font-family: Arial, sans-serif; }
    .admin-header { background: #2c3e50; color: white; padding: 1rem; display: flex; justify-content: space-between; align-items: center; }
    .admin-content { padding: 2rem; }
    .alert { padding: 1rem; border-radius: 4px; margin-bottom: 1rem; }
    .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    .settings-form { }
    .settings-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 2rem; margin-bottom: 2rem; }
    .admin-section { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    .admin-section h2 { margin-top: 0; color: #2c3e50; }
    .form-group { margin-bottom: 1rem; }
    .form-group label { display: block; margin-bottom: 0.5rem; font-weight: bold; }
    .form-group input { width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; font-size: 1rem; }
    .form-actions { text-align: center; padding-top: 2rem; border-top: 1px solid #eee; }
    .btn-large { padding: 0.75rem 2rem; font-size: 1.1rem; }
    .btn-primary { background: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer; }
    </style>
</body>
</html>