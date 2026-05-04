<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('business')) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();
$conn = getDBConnection();
$error = '';
$success = '';

$stmt = $conn->prepare("SELECT * FROM businesses WHERE user_id = ?");
$stmt->execute([$user['id']]);
$business = $stmt->fetch();

if (!$business) {
    redirect('setup.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['business_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $description = sanitize($_POST['description'] ?? '');

    if ($name === '') {
        $error = 'Le nom de l\'entreprise est requis.';
    } else {
        try {
            $stmt = $conn->prepare("
                UPDATE businesses
                SET business_name = ?, phone = ?, email = ?, address = ?, description = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $phone, $email, $address, $description, $business['id']]);
            $success = 'Paramètres enregistrés.';

            $stmt = $conn->prepare("SELECT * FROM businesses WHERE user_id = ?");
            $stmt->execute([$user['id']]);
            $business = $stmt->fetch();
        } catch (Exception $e) {
            $error = 'Impossible de sauvegarder les paramètres.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres - <?php echo APP_NAME; ?></title>
    <style>
 /* ============================================
   BUSINESS SETTINGS FORM - VERSION OPTIMISÉE
   Design Bleu & Blanc Moderne
   ============================================ */

/* Reset et styles de base */
.business-settings-form {
    margin: 0 auto;
    font-family: 'Segoe UI', 'Inter', system-ui, -apple-system, sans-serif;
}

/* Style du fieldset - Correction du centrage et dimensions */
.business-settings-form fieldset {
    width: 100%;
    max-width: 600px;
    margin: 0 auto;
    background: #ffffff;
    border: none !important;
    border-radius: 28px;
    padding: 32px 28px !important;
    box-shadow: 0 20px 40px -12px rgba(0, 50, 100, 0.12);
    transition: all 0.3s ease;
}

/* Style du tableau - Structure correcte */
.business-settings-form table {
    width: 100%;
    border-collapse: collapse;
}

.business-settings-form tr {
    margin-bottom: 0;
}

/* Cellules du tableau */
.business-settings-form td {
    padding: 12px 0;
    vertical-align: top;
    border: none;
}

/* Labels - Première colonne */
.business-settings-form td:first-child {
    font-weight: 600;
    color: #1e3a6f;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    width: 130px;
    padding-right: 20px;
    padding-top: 14px;
}

/* Deuxième colonne - Champs */
.business-settings-form td:last-child {
    width: calc(100% - 130px);
}

/* Style pour les lignes pleine largeur */
.business-settings-form tr.field-full td {
    display: table-cell;
    width: auto;
}

.business-settings-form tr.field-full td:first-child {
    width: 130px;
}

.business-settings-form tr.field-full td:last-child {
    width: calc(100% - 130px);
}

/* Champs de saisie */
.business-settings-form input[type="text"],
.business-settings-form input[type="email"],
.business-settings-form textarea {
    width: 100%;
    padding: 12px 16px;
    border: 1.5px solid #e2e8f0;
    border-radius: 16px;
    font-size: 0.95rem;
    font-family: inherit;
    background-color: #ffffff;
    color: #1a2c3e;
    transition: all 0.2s ease;
    box-sizing: border-box;
}

.business-settings-form input[type="text"]:focus,
.business-settings-form input[type="email"]:focus,
.business-settings-form textarea:focus {
    outline: none;
    border-color: #2b6ef0;
    box-shadow: 0 0 0 3px rgba(43, 110, 240, 0.08);
}

.business-settings-form input[type="text"]:hover,
.business-settings-form input[type="email"]:hover,
.business-settings-form textarea:hover {
    border-color: #90cdf4;
}

/* Textarea */
.business-settings-form textarea {
    resize: vertical;
    min-height: 80px;
    line-height: 1.5;
}

/* Champs en lecture seule (readonly) */
.business-settings-form input[readonly],
.business-settings-form textarea[readonly] {
    background-color: #f8fafc;
    border-color: #e2e8f0;
    color: #64748b;
    cursor: default;
}

.business-settings-form input[readonly]:hover,
.business-settings-form textarea[readonly]:hover {
    border-color: #e2e8f0;
}

/* Section des valeurs affichées */
.info-display {
    background: #f8fafc;
    padding: 12px 16px;
    border-radius: 16px;
    color: #1e293b;
    font-size: 0.95rem;
    border: 1px solid #e2e8f0;
    width: 100%;
    box-sizing: border-box;
}

/* Bouton d'enregistrement */
.business-settings-form .form-actions-inline {
    margin-top: 32px;
    text-align: center;
    padding-top: 8px;
}

.business-settings-form .btn-primary {
    background: linear-gradient(135deg, #1e4a8a 0%, #2b6ef0 100%);
    color: white;
    border: none;
    padding: 14px 36px;
    font-size: 0.95rem;
    font-weight: 600;
    border-radius: 40px;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(43, 110, 240, 0.25);
    font-family: inherit;
    letter-spacing: 0.3px;
}

.business-settings-form .btn-primary:hover {
    background: linear-gradient(135deg, #0f3a6b 0%, #1a5be0 100%);
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(43, 110, 240, 0.35);
}

.business-settings-form .btn-primary:active {
    transform: translateY(0);
}

/* Titre/legend */
.business-settings-form legend {
    display: none;
}

/* En-tête du formulaire (optionnel) */
.form-header {
    text-align: center;
    margin-bottom: 28px;
    padding-bottom: 20px;
    border-bottom: 2px solidrgb(79, 109, 206);
}

.form-header h3 {
    color: #1e4a8a;
    font-size: 1.5rem;
    font-weight: 700;
    margin: 0 0 8px 0;
}

.form-header p {
    color: #64748b;
    font-size: 0.85rem;
    margin: 0;
}

/* Badge de type d'entreprise */
.business-type-badge {
    display: inline-block;
    background: linear-gradient(135deg, #eef2ff, #e0e7ff);
    color: #1e4a8a;
    padding: 6px 14px;
    border-radius: 30px;
    font-size: 0.75rem;
    font-weight: 600;
    margin-top: 8px;
}

/* Responsive */
@media (max-width: 640px) {
    .business-settings-form fieldset {
        padding: 20px !important;
        margin: 0 12px;
    }
    
    .business-settings-form td:first-child {
        width: 100%;
        display: block;
        padding-bottom: 4px;
        padding-top: 12px;
    }
    
    .business-settings-form td:last-child {
        width: 100%;
        display: block;
    }
    
    .business-settings-form tr {
        display: block;
        margin-bottom: 8px;
    }
    
    .business-settings-form tr.field-full td:first-child,
    .business-settings-form tr.field-full td:last-child {
        width: 100%;
        display: block;
    }
    
    .business-settings-form .btn-primary {
        width: 100%;
        padding: 14px 20px;
    }
}

/* Animation de chargement */
.business-settings-form .btn-primary.loading {
    position: relative;
    pointer-events: none;
    opacity: 0.8;
}

.business-settings-form .btn-primary.loading::after {
    content: "";
    position: absolute;
    width: 18px;
    height: 18px;
    top: 50%;
    right: 20px;
    margin-top: -9px;
    border: 2px solid white;
    border-radius: 50%;
    border-top-color: transparent;
    animation: spin 0.6s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Message de notification */
.form-message {
    padding: 14px 20px;
    border-radius: 16px;
    margin-bottom: 24px;
    font-size: 0.85rem;
    animation: fadeIn 0.3s ease;
    font-weight: 500;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(-8px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.form-message.success {
    background: #e6f7e6;
    color: #2e7d32;
    border-left: 4px solid #2e7d32;
}

.form-message.error {
    background: #fee2e2;
    color: #c62828;
    border-left: 4px solid #c62828;
}

.form-message.info {
    background: #e8f0fe;
    color: #1e4a8a;
    border-left: 4px solid #1e4a8a;
}

/* Style pour les champs obligatoires */
.business-settings-form td:first-child label::after {
    content: "*";
    color: #ef4444;
    margin-left: 4px;
}

/* Scrollbar personnalisée */
.business-settings-form textarea::-webkit-scrollbar {
    width: 6px;
}

.business-settings-form textarea::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.business-settings-form textarea::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 10px;
}

.business-settings-form textarea::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
    </style>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="page-wrap">
        <header class="page-header">
        <h1 class="form-header">Paramètres entreprise</h1>
            <a href="dashboard.php" class="btn-secondary">Retour</a>
        </header>

        <div class="card business-settings-card">
            <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

            <form method="POST" class="form-stack business-settings-form">
                <div class="settings-grid-2">
                    
                    <center>
                    <fieldset style="width: 900px; height: 600px; border: 1px solid #ccc; padding: 10px;">
                        
                    <table>
                        <tr>
                            <td>Nom entreprise</td>
                            <td><input type="text" name="business_name" required value="<?php echo htmlspecialchars($business['business_name']); ?>"></td>
                        </tr><br>
                    <tr>
                        <td>Téléphone</td>
                        <td><input type="text" name="phone" value="<?php echo htmlspecialchars($business['phone']); ?>"></td>
                    </tr>
                    <tr>
                        <td>Email</td>
                        <td><input type="email" name="email" value="<?php echo htmlspecialchars($business['email']); ?>"></td>
                        </tr>
                    <tr class="field-full">
                        <td>Adresse</td>
                        <td><textarea name="address" rows="3"><?php echo htmlspecialchars($business['address']); ?></textarea></td>
                        </tr>
                    <tr class="field-full">
                        <td>Description</td>
                        <td><textarea name="description" rows="4"><?php echo htmlspecialchars($business['description']); ?></textarea></td>
                        </tr>
                </div>
                </table>
                
                <div class="form-actions-inline">
                    <button type="submit" class="btn-primary">Enregistrer</button>
                </div>
                </fieldset>
                </center>
            </form>
        </div>
    </div>
</body>
<script>
    // JavaScript pour améliorer l'expérience utilisateur
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('.business-settings-form');
    const submitBtn = form.querySelector('.btn-primary');
    
    // Gestion de la soumission avec animation
    form.addEventListener('submit', function(e) {
        // Ajouter la classe loading au bouton
        submitBtn.classList.add('loading');
        submitBtn.textContent = 'Enregistrement en cours...';
        
        // Le formulaire sera soumis normalement
        // Si vous voulez faire une soumission AJAX, décommentez le code ci-dessous
        /*
        e.preventDefault();
        
        const formData = new FormData(form);
        
        fetch(form.action, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showMessage('success', 'Paramètres enregistrés avec succès !');
            } else {
                showMessage('error', 'Erreur lors de l\'enregistrement');
            }
        })
        .catch(error => {
            showMessage('error', 'Une erreur est survenue');
        })
        .finally(() => {
            submitBtn.classList.remove('loading');
            submitBtn.textContent = 'Enregistrer';
        });
        */
    });
    
    // Fonction pour afficher les messages
    function showMessage(type, text) {
        // Supprimer les messages existants
        const oldMessage = document.querySelector('.form-message');
        if (oldMessage) oldMessage.remove();
        
        // Créer le nouveau message
        const messageDiv = document.createElement('div');
        messageDiv.className = `form-message ${type}`;
        messageDiv.textContent = text;
        
        // Insérer avant le formulaire
        const formContainer = document.querySelector('.business-settings-form');
        formContainer.insertBefore(messageDiv, formContainer.firstChild);
        
        // Auto-suppression après 5 secondes
        setTimeout(() => {
            messageDiv.style.opacity = '0';
            setTimeout(() => messageDiv.remove(), 300);
        }, 5000);
    }
    
    // Validation en temps réel des champs
    const inputs = form.querySelectorAll('input[required], textarea[required]');
    inputs.forEach(input => {
        input.addEventListener('blur', function() {
            if (this.value.trim() === '') {
                this.style.borderColor = '#ef4444';
            } else {
                this.style.borderColor = '#10b981';
            }
        });
        
        input.addEventListener('focus', function() {
            this.style.borderColor = '#e2e8f0';
        });
    });
    
    // Animation des champs au chargement
    const fields = form.querySelectorAll('input, textarea');
    fields.forEach((field, index) => {
        field.style.opacity = '0';
        field.style.transform = 'translateY(10px)';
        setTimeout(() => {
            field.style.transition = 'all 0.3s ease';
            field.style.opacity = '1';
            field.style.transform = 'translateY(0)';
        }, index * 50);
    });
});
</script>
</html>
