<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

if (!isset($_GET['id'])) {
    redirect('businesses.php');
}

$businessId = (int) $_GET['id'];
$conn = getDBConnection();
$error = '';

$stmt = $conn->prepare("SELECT * FROM businesses WHERE id = ?");
$stmt->execute([$businessId]);
$business = $stmt->fetch();

if (!$business) {
    redirect('businesses.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $businessName = sanitize($_POST['business_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $description = sanitize($_POST['description'] ?? '');

    if (empty($businessName)) {
        $error = 'Le nom de l\'entreprise est obligatoire.';
    } else {
        try {
            $stmt = $conn->prepare("UPDATE businesses SET business_name = ?, phone = ?, email = ?, address = ?, description = ? WHERE id = ?");
            $stmt->execute([$businessName, $phone, $email, $address, $description, $businessId]);
            redirect('business-details.php?id=' . $businessId . '&success=' . urlencode('Entreprise mise à jour.'));
        } catch (Exception $e) {
            $error = 'Erreur lors de la mise à jour.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier entreprise - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="page-wrap">
        <header class="page-header">
            <h1>Modifier l'entreprise</h1>
            <a href="business-details.php?id=<?php echo $businessId; ?>" class="btn-secondary">Retour</a>
        </header>

        <div class="card">
            <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <form method="POST" class="form-stack">
                <label>Nom entreprise <input type="text" name="business_name" required value="<?php echo htmlspecialchars($_POST['business_name'] ?? $business['business_name']); ?>"></label>
                <label>Téléphone <input type="text" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? $business['phone']); ?>"></label>
                <label>Email <input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? $business['email']); ?>"></label>
                <label>Adresse <textarea name="address" rows="3"><?php echo htmlspecialchars($_POST['address'] ?? $business['address']); ?></textarea></label>
                <label>Description <textarea name="description" rows="4"><?php echo htmlspecialchars($_POST['description'] ?? $business['description']); ?></textarea></label>
                <button type="submit" class="btn-primary">Enregistrer</button>
            </form>
        </div>
    </div>
</body>
</html>
