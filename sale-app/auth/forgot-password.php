<?php
require_once '../config.php';

$sent = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Veuillez entrer un email valide.';
    } else {
        // Placeholder: aucun système de token/email implémenté dans ce projet.
        $sent = true;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublié - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
   <style>
    /* Style général du conteneur */
    .auth-container {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    /* Style de la carte d'authentification */
    .auth-card {
        width: 100%;
        max-width: 500px;
        padding: 20px;
    }

    /* Style du fieldset */
    .auth-card fieldset {
        border-radius: 20px;
        border: none;
        background: white;
        padding: 30px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        transition: transform 0.3s ease;
    }

    .auth-card fieldset:hover {
        transform: translateY(-5px);
    }

    /* Style du titre */
    .auth-card h2 {
        color: #333;
        font-size: 28px;
        margin-bottom: 25px;
        font-weight: 600;
    }

    /* Style des labels */
    .form-stack label {
        display: block;
        text-align: left;
        margin-bottom: 20px;
        color: #555;
        font-weight: 500;
    }

    /* Style des inputs */
    .form-stack input[type="email"] {
        width: 100%;
        padding: 12px;
        margin-top: 8px;
        border: 2px solid #e0e0e0;
        border-radius: 8px;
        font-size: 14px;
        transition: border-color 0.3s ease;
        box-sizing: border-box;
    }

    .form-stack input[type="email"]:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    /* Style du bouton */
    .btn-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 25px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        width: auto;
        min-width: 120px;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }

    .btn-primary:active {
        transform: translateY(0);
    }

    /* Style des alertes */
    .alert {
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 14px;
    }

    .alert-error {
        background-color: #fee;
        color: #c33;
        border-left: 4px solid #c33;
    }

    .alert-success {
        background-color: #efe;
        color: #3c3;
        border-left: 4px solid #3c3;
    }

    /* Style du lien */
    .auth-card p {
        margin-top: 20px;
    }

    .auth-card a {
        color: #667eea;
        text-decoration: none;
        font-weight: 500;
        transition: color 0.3s ease;
    }

    .auth-card a:hover {
        color: #764ba2;
        text-decoration: underline;
    }

    /* Responsive design */
    @media (max-width: 768px) {
        .auth-card fieldset {
            padding: 20px;
            margin: 20px;
        }
        
        .auth-card h2 {
            font-size: 24px;
        }
        
        .btn-primary {
            width: 100% !important;
            margin-left: 0 !important;
        }
    }
</style>

<div class="auth-container">
    <div class="auth-card">
        <center>
            <fieldset>
                <h2>Mot de passe oublié</h2>
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($sent): ?>
                    <div class="alert alert-success">Si ce compte existe, un email de réinitialisation sera envoyé.</div>
                <?php endif; ?>
                <form method="POST" class="form-stack">
                    <label>Email 
                        <input type="email" name="email" required placeholder="exemple@email.com">
                    </label>
                    <button type="submit" class="btn-primary">Envoyer</button>
                </form>
            </fieldset>
            <p style="margin-top: 15px;"><a href="login.php">Retour à la connexion</a></p>
        </center>
    </div>
</div>
</body>
</html>
