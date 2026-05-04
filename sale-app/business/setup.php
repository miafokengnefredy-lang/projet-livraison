<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('business')) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();
$conn = getDBConnection();

// Vérifier si l'entreprise existe déjà
$stmt = $conn->prepare("SELECT * FROM businesses WHERE user_id = ?");
$stmt->execute([$user['id']]);
$business = $stmt->fetch();

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $businessName = sanitize($_POST['business_name'] ?? '');
    $businessType = sanitize($_POST['business_type'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $openingHours = $_POST['opening_hours'] ?? '';

    // Validation
    if (empty($businessName)) $errors[] = "Le nom de l'entreprise est requis.";
    if (empty($businessType)) $errors[] = "Le type d'entreprise est requis.";
    if (empty($address)) $errors[] = "L'adresse est requise.";
    if (empty($phone)) $errors[] = "Le téléphone est requis.";

    if (empty($errors)) {
        $openingHoursJson = json_encode($openingHours);

        if ($business) {
            // Mise à jour
            $stmt = $conn->prepare("
                UPDATE businesses SET
                    business_name = ?, business_type = ?, address = ?,
                    phone = ?, email = ?, description = ?, opening_hours = ?
                WHERE user_id = ?
            ");
            $stmt->execute([$businessName, $businessType, $address, $phone, $email, $description, $openingHoursJson, $user['id']]);
        } else {
            // Création
            $stmt = $conn->prepare("
                INSERT INTO businesses (user_id, business_name, business_type, address, phone, email, description, opening_hours)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$user['id'], $businessName, $businessType, $address, $phone, $email, $description, $openingHoursJson]);
        }

        $success = true;
        // Recharger les données
        $stmt = $conn->prepare("SELECT * FROM businesses WHERE user_id = ?");
        $stmt->execute([$user['id']]);
        $business = $stmt->fetch();
    }
}

// Valeurs par défaut
$business = $business ?: [];
$openingHours = isset($business['opening_hours']) ? json_decode($business['opening_hours'], true) : [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuration Entreprise - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="setup-container">
        <header class="setup-header">
            <h1><i class="fas fa-building"></i> Configuration de votre entreprise</h1>
            <p>Complétez les informations de votre entreprise pour commencer à recevoir des commandes.</p>
        </header>

        <div class="setup-content">
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Profil entreprise mis à jour avec succès !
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
                    <h2>Informations générales</h2>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="business_name">Nom de l'entreprise *</label>
                            <input type="text" id="business_name" name="business_name" value="<?php echo htmlspecialchars($business['business_name'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="business_type">Type d'entreprise *</label>
                            <select id="business_type" name="business_type" required>
                                <option value="">Sélectionnez un type</option>
                                <option value="restaurant" <?php echo ($business['business_type'] ?? '') === 'restaurant' ? 'selected' : ''; ?>>Restaurant</option>
                                <option value="ecommerce" <?php echo ($business['business_type'] ?? '') === 'ecommerce' ? 'selected' : ''; ?>>E-commerce</option>
                                <option value="pressing" <?php echo ($business['business_type'] ?? '') === 'pressing' ? 'selected' : ''; ?>>Pressing</option>
                                <option value="couture" <?php echo ($business['business_type'] ?? '') === 'couture' ? 'selected' : ''; ?>>Couture</option>
                                <option value="market" <?php echo ($business['business_type'] ?? '') === 'market' ? 'selected' : ''; ?>>Marché</option>
                                <option value="laundry" <?php echo ($business['business_type'] ?? '') === 'laundry' ? 'selected' : ''; ?>>Laverie</option>
                                <option value="other" <?php echo ($business['business_type'] ?? '') === 'other' ? 'selected' : ''; ?>>Autre</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="3" placeholder="Décrivez votre entreprise..."><?php echo htmlspecialchars($business['description'] ?? ''); ?></textarea>
                    </div>
                </div>

                <div class="form-section">
                    <h2>Contact et localisation</h2>

                    <div class="form-group">
                        <label for="address">Adresse *</label>
                        <textarea id="address" name="address" rows="2" required><?php echo htmlspecialchars($business['address'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Téléphone *</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($business['phone'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($business['email'] ?? $user['email']); ?>">
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h2>Horaires d'ouverture</h2>
                    <p>Définissez vos horaires d'ouverture pour chaque jour de la semaine.</p>

                    <div class="opening-hours">
                        <?php
                        $days = ['monday' => 'Lundi', 'tuesday' => 'Mardi', 'wednesday' => 'Mercredi', 'thursday' => 'Jeudi', 'friday' => 'Vendredi', 'saturday' => 'Samedi', 'sunday' => 'Dimanche'];
                        foreach ($days as $key => $label):
                        ?>
                        <div class="day-hours">
                            <label><?php echo $label; ?></label>
                            <input type="text" name="opening_hours[<?php echo $key; ?>]" value="<?php echo htmlspecialchars($openingHours[$key] ?? ''); ?>" placeholder="Ex: 09:00-18:00">
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary btn-large">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                    <?php if ($business): ?>
                        <a href="dashboard.php" class="btn-secondary">Aller au tableau de bord</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <style>
    .setup-container { max-width: 800px; margin: 0 auto; padding: 2rem; }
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
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    .form-group { margin-bottom: 1rem; }
    .form-group label { display: block; margin-bottom: 0.5rem; font-weight: bold; }
    .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; font-size: 1rem; }
    .opening-hours { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; }
    .day-hours { display: flex; flex-direction: column; }
    .day-hours label { font-weight: bold; margin-bottom: 0.5rem; }
    .day-hours input { padding: 0.5rem; border: 1px solid #ddd; border-radius: 4px; }
    .form-actions { text-align: center; padding-top: 2rem; border-top: 1px solid #eee; }
    .btn-large { padding: 0.75rem 2rem; font-size: 1.1rem; }
    </style>
</body>
</html>