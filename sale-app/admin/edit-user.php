<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

if (!isset($_GET['id'])) {
    redirect('users.php');
}

$userId = (int) $_GET['id'];
$conn = getDBConnection();
$error = '';

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    redirect('users.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = sanitize($_POST['first_name'] ?? '');
    $lastName = sanitize($_POST['last_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Veuillez saisir un email valide.';
    } else {
        try {
            $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, phone = ?, email = ? WHERE id = ?");
            $stmt->execute([$firstName, $lastName, $phone, $email, $userId]);
            redirect('user-details.php?id=' . $userId . '&success=' . urlencode('Utilisateur mis à jour.'));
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
    <title>Modifier utilisateur - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="page-wrap">
        <header class="page-header">
            <h1>Modifier l'utilisateur</h1>
            <a href="user-details.php?id=<?php echo $userId; ?>" class="btn-secondary">Retour</a>
        </header>

        <div class="card">
            <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <form method="POST" class="form-stack">
                <label>Prénom <input type="text" name="first_name" value="<?php echo htmlspecialchars($_POST['first_name'] ?? $user['first_name']); ?>"></label>
                <label>Nom <input type="text" name="last_name" value="<?php echo htmlspecialchars($_POST['last_name'] ?? $user['last_name']); ?>"></label>
                <label>Téléphone <input type="text" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? $user['phone']); ?>"></label>
                <label>Email <input type="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? $user['email']); ?>"></label>
                <button type="submit" class="btn-primary">Enregistrer</button>
            </form>
        </div>
    </div>
</body>
</html>
