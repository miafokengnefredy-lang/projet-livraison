<?php
require_once '../config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Veuillez remplir tous les champs.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresse email invalide.';
    } else {
        try {
            $conn = getDBConnection();
            $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND is_active = TRUE");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            $passwordOk = false;
            if ($user) {
                // Support des comptes hérités (mot de passe en clair) + comptes sécurisés (hash)
                $stored = (string) ($user['password'] ?? '');
                if ($stored !== '' && substr($stored, 0, 2) === '$2') {
                    $passwordOk = password_verify($password, $stored);
                } else {
                    $passwordOk = ($password === $stored);
                }
            }

            if ($user && $passwordOk) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];

                // Redirection selon le rôle
                switch ($user['role']) {
                    case 'admin':
                        redirect('../admin/dashboard.php');
                        break;
                    case 'business':
                        redirect('../business/dashboard.php');
                        break;
                    case 'driver':
                        redirect('../driver/dashboard.php');
                        break;
                    default:
                        redirect('../index.php');
                }
            } else {
                $error = 'Email ou mot de passe incorrect.';
            }
        } catch (PDOException $e) {
            $error = 'Erreur de connexion. Veuillez réessayer.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h2><i class="fas fa-sign-in-alt"></i> Connexion</h2>
                <p>Accédez à votre compte <?php echo APP_NAME; ?></p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="auth-form">
                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i> Email
                    </label>
                    <input type="email" id="email" name="email" required
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Mot de passe
                    </label>
                    <input type="password" id="password" name="password" required>
                </div>

                <div class="form-group">
                    <label class="checkbox-label">
                        Se souvenir de moi<input type="checkbox" name="remember" id="remember" style="width:13px; height: 13px;">
                        
                    </label>
                </div>

                <button type="submit" class="btn-primary btn-full">
                    <i class="fas fa-sign-in-alt"></i> Se connecter
                </button>
            </form>

            <div class="auth-links">
                <a href="forgot-password.php">Mot de passe oublié ?</a>
                <a href="register.php">Pas encore de compte ? S'inscrire</a>
            </div>

            <div class="auth-back">
                <a href="../index.php">
                    <i class="fas fa-arrow-left"></i> Retour à l'accueil
                </a>
            </div>
        </div>
    </div>

    <style>
    .auth-container {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        padding: 20px;
    }

    .auth-card {
        background: white;
        border-radius: 10px;
        box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        width: 100%;
        max-width: 400px;
        padding: 40px;
    }

    .auth-header {
        text-align: center;
        margin-bottom: 30px;
    }

    .auth-header h2 {
        color: #333;
        margin-bottom: 10px;
        font-size: 1.8rem;
    }

    .auth-header p {
        color: #666;
    }

    .auth-form {
        margin-bottom: 20px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: 500;
        color: #333;
    }

    .form-group label i {
        margin-right: 5px;
        color: #007bff;
    }

    .form-group input[type="email"],
    .form-group input[type="password"] {
        width: 100%;
        padding: 12px 15px;
        border: 2px solid #e1e5e9;
        border-radius: 5px;
        font-size: 16px;
        transition: border-color 0.3s;
    }

    .form-group input:focus {
        outline: none;
        border-color: #007bff;
    }

    .checkbox-label {
        display: flex;
        align-items: center;
        cursor: pointer;
        font-weight: normal;
    }

    .checkbox-label input {
        margin-right: 10px;
    }

    .btn-full {
        width: 100%;
        padding: 12px;
        font-size: 16px;
    }

    .auth-links {
        text-align: center;
        margin-bottom: 20px;
    }

    .auth-links a {
        display: block;
        color: #007bff;
        text-decoration: none;
        margin-bottom: 10px;
        font-size: 14px;
    }

    .auth-links a:hover {
        text-decoration: underline;
    }

    .auth-back {
        text-align: center;
        padding-top: 20px;
        border-top: 1px solid #e1e5e9;
    }

    .auth-back a {
        color: #666;
        text-decoration: none;
        font-size: 14px;
    }

    .auth-back a:hover {
        color: #333;
    }

    .alert {
        padding: 12px 15px;
        border-radius: 5px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
    }

    .alert i {
        margin-right: 10px;
    }

    .alert-error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .alert-success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    </style>

    <script src="../assets/js/main.js"></script>
</body>
</html>