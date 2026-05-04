<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

if (!isset($_GET['id'])) {
    redirect('dashboard.php');
}

$businessId = (int)$_GET['id'];
$conn = getDBConnection();

$stmt = $conn->prepare("SELECT b.*, u.email FROM businesses b JOIN users u ON b.user_id = u.id WHERE b.id = ?");
$stmt->execute([$businessId]);
$business = $stmt->fetch();

if (!$business) {
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'approve') {
        $stmt = $conn->prepare("UPDATE businesses SET is_approved = TRUE WHERE id = ?");
        $stmt->execute([$businessId]);

        // Notification
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)");
        $stmt->execute([$business['user_id'], 'Entreprise approuvée', 'Votre entreprise a été approuvée et est maintenant active sur la plateforme.']);

        $success = "Entreprise approuvée avec succès.";
    } elseif ($action === 'reject') {
        $reason = sanitize($_POST['reason'] ?? '');
        $stmt = $conn->prepare("DELETE FROM businesses WHERE id = ?");
        $stmt->execute([$businessId]);

        // Notification
        $message = "Votre demande d'inscription d'entreprise a été rejetée.";
        if ($reason) $message .= " Raison: " . $reason;
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)");
        $stmt->execute([$business['user_id'], 'Demande rejetée', $message]);

        $success = "Entreprise rejetée.";
    }

    redirect('dashboard.php?success=' . urlencode($success));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($_GET['action']) && $_GET['action'] === 'reject' ? 'Rejeter' : 'Approuver'; ?> Entreprise - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-container">
        <h1><?php echo isset($_GET['action']) && $_GET['action'] === 'reject' ? 'Rejeter' : 'Approuver'; ?> l'entreprise</h1>

        <div class="business-details">
            <h2><?php echo htmlspecialchars($business['business_name']); ?></h2>
            <p><strong>Type:</strong> <?php echo htmlspecialchars($business['business_type']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($business['email']); ?></p>
            <p><strong>Adresse:</strong> <?php echo htmlspecialchars($business['address']); ?></p>
            <p><strong>Téléphone:</strong> <?php echo htmlspecialchars($business['phone']); ?></p>
            <?php if ($business['description']): ?>
                <p><strong>Description:</strong> <?php echo htmlspecialchars($business['description']); ?></p>
            <?php endif; ?>
        </div>

        <?php if (isset($_GET['action']) && $_GET['action'] === 'reject'): ?>
            <form method="POST">
                <input type="hidden" name="action" value="reject">
                <div class="form-group">
                    <label for="reason">Raison du rejet (optionnel):</label>
                    <textarea id="reason" name="reason" rows="3"></textarea>
                </div>
                <button type="submit" class="btn-danger">Rejeter l'entreprise</button>
            </form>
        <?php else: ?>
            <form method="POST">
                <input type="hidden" name="action" value="approve">
                <p>Êtes-vous sûr de vouloir approuver cette entreprise ?</p>
                <button type="submit" class="btn-success">Approuver l'entreprise</button>
            </form>
        <?php endif; ?>

        <a href="dashboard.php" class="btn-secondary">Retour</a>
    </div>
</body>
</html>