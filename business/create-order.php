<?php
require_once '../config.php';
require_once '../classes/Order.php';

// Vérifier si l'utilisateur est connecté et est une entreprise
if (!isLoggedIn() || !hasRole('business')) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();

// Récupérer les informations de l'entreprise
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT * FROM businesses WHERE user_id = ?");
$stmt->execute([$user['id']]);
$business = $stmt->fetch();

if (!$business) {
    redirect('setup.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération des données du formulaire
    $customer_name = sanitize($_POST['customer_name'] ?? '');
    $customer_phone = sanitize($_POST['customer_phone'] ?? '');
    $customer_address = sanitize($_POST['customer_address'] ?? '');
    $customer_instructions = sanitize($_POST['customer_instructions'] ?? '');
    $delivery_type = sanitize($_POST['delivery_type'] ?? 'standard');
    $scheduled_time = !empty($_POST['scheduled_time']) ? $_POST['scheduled_time'] : null;

    // Récupération des articles
    $items = [];
    $subtotal = 0;

    if (isset($_POST['item_name']) && is_array($_POST['item_name'])) {
        foreach ($_POST['item_name'] as $index => $item_name) {
            if (!empty($item_name)) {
                $quantity = (int)($_POST['item_quantity'][$index] ?? 1);
                $price = (float)($_POST['item_price'][$index] ?? 0);

                $items[] = [
                    'name' => sanitize($item_name),
                    'quantity' => $quantity,
                    'price' => $price,
                    'total' => $quantity * $price
                ];

                $subtotal += $quantity * $price;
            }
        }
    }

    // Calcul des frais de livraison
    $delivery_fee = 3.00; // Frais par défaut
    if ($delivery_type === 'express') {
        $delivery_fee += 2.00; // Supplément express
    }

    $total_amount = $subtotal + $delivery_fee;

    // Validation
    if (empty($customer_name) || empty($customer_phone) || empty($customer_address)) {
        $error = 'Veuillez remplir tous les champs obligatoires du client.';
    } elseif (empty($items)) {
        $error = 'Veuillez ajouter au moins un article à la commande.';
    } elseif ($subtotal <= 0) {
        $error = 'Le sous-total doit être supérieur à 0.';
    } else {
        try {
            // Créer la commande
            $order = new Order();
            $order->setBusinessId($business['id']);
            $order->setCustomerName($customer_name);
            $order->setCustomerPhone($customer_phone);
            $order->setCustomerAddress($customer_address);
            $order->setCustomerInstructions($customer_instructions);
            $order->setItems($items);
            $order->setSubtotal($subtotal);
            $order->setDeliveryFee($delivery_fee);
            $order->setTotalAmount($total_amount);
            $order->setDeliveryType($delivery_type);
            $order->setScheduledTime($scheduled_time);
            $order->setStatus('pending');

            $order_id = $order->create();

            $success = 'Commande créée avec succès ! Numéro de commande : ' . $order->getOrderNumber();

            // Rediriger vers les détails de la commande
            header("refresh:2;url=order-details.php?id=" . $order_id);

        } catch (Exception $e) {
            $error = 'Erreur lors de la création de la commande : ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle commande - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <h1><?php echo htmlspecialchars($business['business_name'] ?? 'Mon Entreprise'); ?></h1>
            </div>
            
        <!-- Main content -->
        <main class="main-content">
            <header class="content-header">
                <div>
                    <h1>Nouvelle commande</h1>
                    <p>Créer une nouvelle commande de livraison</p>
                </div>
                <div class="user-info">
                    <span><?php echo htmlspecialchars($user['first_name']); ?></span>
                    <a href="../auth/logout.php" class="btn-secondary">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </a>
                    <a href="dashboard.php" class="btn-secondary">Retour</a>
                </div>
            </header>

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

            <form method="POST" class="order-form">
                <!-- Informations client -->
                <div class="form-section">
                    <h3><i class="fas fa-user"></i> Informations client</h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="customer_name">Nom complet *</label>
                            <input type="text" id="customer_name" name="customer_name" required
                                   value="<?php echo htmlspecialchars($_POST['customer_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="customer_phone">Téléphone *</label>
                            <input type="tel" id="customer_phone" name="customer_phone" required
                                   value="<?php echo htmlspecialchars($_POST['customer_phone'] ?? ''); ?>">
                        </div>
                        <div class="form-group full-width">
                            <label for="customer_address">Adresse de livraison *</label>
                            <textarea id="customer_address" name="customer_address" required rows="3"><?php echo htmlspecialchars($_POST['customer_address'] ?? ''); ?></textarea>
                        </div>
                        <div class="form-group full-width">
                            <label for="customer_instructions">Instructions de livraison</label>
                            <textarea id="customer_instructions" name="customer_instructions" rows="2"
                                      placeholder="Ex: Sonnette rouge, 3ème étage, code porte 1234"><?php echo htmlspecialchars($_POST['customer_instructions'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Articles commandés -->
                <div class="form-section">
                    <h3><i class="fas fa-shopping-cart"></i> Articles commandés</h3>
                    <div id="items-container">
                        <div class="item-row">
                            <div class="form-group">
                                <label>Article</label>
                                <input type="text" name="item_name[]" placeholder="Nom de l'article" required>
                            </div>
                            <div class="form-group">
                                <label>Quantité</label>
                                <input type="number" name="item_quantity[]" value="1" min="1" required>
                            </div>
                            <div class="form-group">
                                <label>Prix unitaire (€)</label>
                                <input type="number" name="item_price[]" step="0.01" min="0" required>
                            </div>
                            <div class="form-group">
                                <label>Total</label>
                                <input type="text" class="item-total" readonly value="0.00€">
                            </div>
                            <div class="form-group">
                                <button type="button" class="btn-remove-item" style="margin-top: 25px;">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <button type="button" id="add-item" class="btn-secondary">
                        <i class="fas fa-plus"></i> Ajouter un article
                    </button>
                </div>

                <!-- Type de livraison -->
                <div class="form-section">
                    <h3><i class="fas fa-truck"></i> Type de livraison</h3>
                    <div class="delivery-options">
                        <label class="delivery-option">
                            <input type="radio" name="delivery_type" value="standard" checked>
                            <span class="option-content">
                                <strong>Standard</strong><br>
                                <small>Livraison en 30-45 minutes</small>
                            </span>
                        </label>
                        <label class="delivery-option">
                            <input type="radio" name="delivery_type" value="express">
                            <span class="option-content">
                                <strong>Express (+2€)</strong><br>
                                <small>Livraison en 15-20 minutes</small>
                            </span>
                        </label>
                        <label class="delivery-option">
                            <input type="radio" name="delivery_type" value="scheduled">
                            <span class="option-content">
                                <strong>Programmée</strong><br>
                                <small>Choisir l'heure de livraison</small>
                            </span>
                        </label>
                    </div>
                    <div class="form-group" id="scheduled-time-group" style="display: none;">
                        <label for="scheduled_time">Heure de livraison programmée</label>
                        <input type="datetime-local" id="scheduled_time" name="scheduled_time">
                    </div>
                </div>

                <!-- Récapitulatif -->
                <div class="form-section">
                    <h3><i class="fas fa-calculator"></i> Récapitulatif</h3>
                    <div class="order-summary">
                        <div class="summary-row">
                            <span>Sous-total:</span>
                            <span id="subtotal">0.00€</span>
                        </div>
                        <div class="summary-row">
                            <span>Frais de livraison:</span>
                            <span id="delivery-fee">3.00€</span>
                        </div>
                        <div class="summary-row total">
                            <span><strong>Total:</strong></span>
                            <span id="total"><strong>3.00€</strong></span>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="form-actions">
                    <a href="dashboard.php" class="btn-secondary">Annuler</a>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-save"></i> Créer la commande
                    </button>
                </div>
            </form>
        </main>
    </div>

    <style>
/* ============================================
   STYLE POUR LE FORMULAIRE DE COMMANDE
   Palette: Bleu dominant | Violet accent | Blanc
   VERSION CORRIGÉE - STRUCTURE PROPRE
   ============================================ */

/* Reset et styles de base */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
    background: linear-gradient(135deg, #eef2ff 0%, #ffffff 100%);
    color: #1e293b;
    min-height: 100vh;
}

/* ========== DASHBOARD CONTAINER ========== */
.dashboard-container {
    width: 100%;
    min-height: 100vh;
    background: linear-gradient(135deg, #f5f7ff 0%, #ffffff 100%);
}

/* ========== MAIN CONTENT - SEUL CONTENU VISIBLE ========== */
.main-content {
    max-width: 1400px;
    margin: 0 auto;
    padding: 32px 40px;
}

/* ========== CONTENT HEADER ========== */
.content-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 32px;
    flex-wrap: wrap;
    gap: 16px;
    padding-bottom: 20px;
    border-bottom: 2px solid #e0e7ff;
}

.content-header h1 {
    font-size: 1.8rem;
    font-weight: 700;
    background: linear-gradient(135deg, #1e4a8a 0%, #3b82f6 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    margin-bottom: 6px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.content-header h1::before {
    content: "📦";
    background: none;
    -webkit-background-clip: unset;
    background-clip: unset;
    color: #3b82f6;
}

.content-header p {
    color: #5b21b6;
    font-size: 0.9rem;
    font-weight: 500;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 20px;
    background: white;
    padding: 10px 24px;
    border-radius: 50px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    border: 1px solid #e2e8f0;
}

.user-info span {
    font-weight: 600;
    color: #1e4a8a;
}

.user-info span::before {
    content: "👤";
    margin-right: 8px;
}

/* ========== ALERTES ========== */
.alert {
    padding: 16px 20px;
    border-radius: 16px;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    gap: 12px;
    animation: slideDown 0.3s ease;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.alert-error {
    background: #fee2e2;
    color: #991b1b;
    border-left: 4px solid #ef4444;
}

.alert-success {
    background: #d1fae5;
    color: #065f46;
    border-left: 4px solid #10b981;
}

.alert i {
    font-size: 1.2rem;
}

/* ========== FORMULAIRE ========== */
.order-form {
    display: flex;
    flex-direction: column;
    gap: 28px;
}

/* Sections du formulaire */
.form-section {
    background: white;
    border-radius: 24px;
    padding: 28px 32px;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.05);
    border: 1px solid #e2e8f0;
    transition: all 0.3s ease;
}

.form-section:hover {
    box-shadow: 0 12px 40px rgba(30, 74, 138, 0.1);
    border-color: #c4b5fd;
}

.form-section h3 {
    font-size: 1.2rem;
    font-weight: 600;
    color: #1e4a8a;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    gap: 10px;
    padding-bottom: 12px;
    border-bottom: 2px solid #e0e7ff;
}

.form-section h3 i {
    color: #7c3aed;
    font-size: 1.2rem;
}

/* Grille du formulaire */
.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-group.full-width {
    grid-column: span 2;
}

.form-group label {
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #5b21b6;
}

.form-group input,
.form-group textarea,
.form-group select {
    padding: 12px 16px;
    border: 1.5px solid #e2e8f0;
    border-radius: 14px;
    font-size: 0.95rem;
    font-family: inherit;
    transition: all 0.2s ease;
    background: white;
    width: 100%;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.form-group input:hover,
.form-group textarea:hover,
.form-group select:hover {
    border-color: #7c3aed;
}

/* ========== ARTICLES ========== */
#items-container {
    display: flex;
    flex-direction: column;
    gap: 20px;
    margin-bottom: 20px;
}

.item-row {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr auto;
    gap: 16px;
    align-items: start;
    background: #fafbff;
    padding: 16px;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    transition: all 0.2s ease;
}

.item-row:hover {
    background: #ffffff;
    border-color: #c4b5fd;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}

.item-row .form-group {
    margin-bottom: 0;
}

.item-row .form-group label {
    font-size: 0.7rem;
    margin-bottom: 4px;
}

.item-total {
    background: #f1f5f9;
    font-weight: 600;
    color: #1e4a8a;
    text-align: center;
}

.btn-remove-item {
    background: #fee2e2;
    color: #ef4444;
    border: none;
    padding: 10px;
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.2s ease;
    margin-top: 25px;
    width: 42px;
    height: 42px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-remove-item:hover {
    background: #fecaca;
    transform: scale(1.05);
}

#add-item {
    background: white;
    color: #1e4a8a;
    border: 2px dashed #3b82f6;
    padding: 12px 24px;
    border-radius: 40px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

#add-item:hover {
    background: #eff6ff;
    border-color: #7c3aed;
    transform: translateY(-2px);
}

/* ========== OPTIONS DE LIVRAISON ========== */
.delivery-options {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.delivery-option {
    flex: 1;
    min-width: 140px;
    cursor: pointer;
}

.delivery-option input {
    display: none;
}

.delivery-option .option-content {
    display: block;
    padding: 16px;
    border: 2px solid #e2e8f0;
    border-radius: 16px;
    text-align: center;
    transition: all 0.2s ease;
    background: white;
}

.delivery-option input:checked + .option-content {
    border-color: #3b82f6;
    background: linear-gradient(135deg, #eff6ff 0%, #faf5ff 100%);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.2);
}

.delivery-option .option-content strong {
    color: #1e4a8a;
    font-size: 1rem;
}

.delivery-option .option-content small {
    color: #6b7280;
    font-size: 0.7rem;
}

#scheduled-time-group {
    margin-top: 16px;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* ========== RÉCAPITULATIF ========== */
.order-summary {
    background: linear-gradient(135deg, #f8fafc 0%, #fef9ff 100%);
    padding: 20px 24px;
    border-radius: 20px;
    border: 1px solid #e0e7ff;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    font-size: 1rem;
    border-bottom: 1px solid #e2e8f0;
}

.summary-row:last-child {
    border-bottom: none;
}

.summary-row.total {
    margin-top: 8px;
    padding-top: 16px;
    border-top: 2px solid #c4b5fd;
    font-size: 1.2rem;
}

.summary-row.total span:first-child {
    color: #1e4a8a;
}

.summary-row.total span:last-child {
    color: #7c3aed;
    font-size: 1.3rem;
}

/* ========== ACTIONS ========== */
.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 16px;
    margin-top: 16px;
    padding-top: 16px;
    border-top: 1px solid #e2e8f0;
}

.btn-primary {
    background: linear-gradient(135deg, #1e4a8a 0%, #3b82f6 100%);
    color: white;
    padding: 14px 32px;
    border-radius: 40px;
    font-weight: 600;
    font-size: 0.95rem;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    box-shadow: 0 4px 12px rgba(30, 74, 138, 0.3);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(30, 74, 138, 0.4);
    background: linear-gradient(135deg, #0f3a6b 0%, #2563eb 100%);
}

.btn-secondary {
    background: white;
    color: #1e4a8a;
    padding: 14px 28px;
    border-radius: 40px;
    font-weight: 600;
    font-size: 0.95rem;
    border: 1.5px solid #cbd5e1;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}

.btn-secondary:hover {
    background: #eff6ff;
    border-color: #3b82f6;
    transform: translateY(-2px);
}

/* ========== RESPONSIVE ========== */
@media (max-width: 1024px) {
    .main-content {
        padding: 24px 32px;
    }
    
    .item-row {
        grid-template-columns: 1fr 0.8fr 0.8fr 0.8fr auto;
        gap: 12px;
    }
}

@media (max-width: 768px) {
    .main-content {
        padding: 20px 16px;
    }
    
    .content-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .form-group.full-width {
        grid-column: span 1;
    }
    
    .item-row {
        grid-template-columns: 1fr;
        gap: 12px;
    }
    
    .item-row .form-group {
        width: 100%;
    }
    
    .btn-remove-item {
        margin-top: 0;
        width: 100%;
    }
    
    .delivery-options {
        flex-direction: column;
    }
    
    .form-actions {
        flex-direction: column-reverse;
    }
    
    .form-actions .btn-primary,
    .form-actions .btn-secondary {
        width: 100%;
        justify-content: center;
    }
}

@media (max-width: 480px) {
    .form-section {
        padding: 20px;
    }
    
    .content-header h1 {
        font-size: 1.4rem;
    }
    
    .user-info {
        width: 100%;
        justify-content: space-between;
    }
}

/* ========== ANIMATIONS ========== */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.form-section {
    animation: fadeInUp 0.4s ease-out;
}

.form-section:nth-child(1) { animation-delay: 0s; }
.form-section:nth-child(2) { animation-delay: 0.1s; }
.form-section:nth-child(3) { animation-delay: 0.2s; }
.form-section:nth-child(4) { animation-delay: 0.3s; }

/* ========== SCROLLBAR ========== */
::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 10px;
}

::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, #3b82f6 0%, #7c3aed 100%);
    border-radius: 10px;
}

::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(135deg, #2563eb 0%, #6d28d9 100%);
}

/* ========== CHAMPS OBLIGATOIRES ========== */
.form-group label[for]::after {
    content: "*";
    color: #ef4444;
    margin-left: 4px;
}

.form-group label[for="customer_instructions"]::after {
    content: none;
}

/* ========== INPUT NUMBER STYLES ========== */
input[type="number"] {
    -moz-appearance: textfield;
}

input[type="number"]::-webkit-inner-spin-button,
input[type="number"]::-webkit-outer-spin-button {
    opacity: 0.5;
}

/* ========== FOCUS VISIBLE ========== */
:focus-visible {
    outline: 2px solid #3b82f6;
    outline-offset: 2px;
}

/* ========== GESTION DU DÉBORDEMENT ========== */
textarea {
    resize: vertical;
}

/* ========== STYLE POUR LES LIENS DE DÉCONNEXION ========== */
.btn-secondary i {
    font-size: 0.9rem;
} 
</style>

    <script src="../assets/js/main.js"></script>
    <script>
    let itemCount = 1;

    // Ajouter un article
    document.getElementById('add-item').addEventListener('click', function() {
        itemCount++;
        const container = document.getElementById('items-container');
        const newItem = document.createElement('div');
        newItem.className = 'item-row';
        newItem.innerHTML = `
            <div class="form-group">
                <label>Article</label>
                <input type="text" name="item_name[]" placeholder="Nom de l'article" required>
            </div>
            <div class="form-group">
                <label>Quantité</label>
                <input type="number" name="item_quantity[]" value="1" min="1" required>
            </div>
            <div class="form-group">
                <label>Prix unitaire (€)</label>
                <input type="number" name="item_price[]" step="0.01" min="0" required>
            </div>
            <div class="form-group">
                <label>Total</label>
                <input type="text" class="item-total" readonly value="0.00€">
            </div>
            <div class="form-group">
                <button type="button" class="btn-remove-item" style="margin-top: 25px;">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        `;
        container.appendChild(newItem);
        attachItemEvents(newItem);
        updateTotals();
    });

    // Supprimer un article
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('btn-remove-item') || e.target.closest('.btn-remove-item')) {
            const itemRow = e.target.closest('.item-row');
            if (document.querySelectorAll('.item-row').length > 1) {
                itemRow.remove();
                updateTotals();
            } else {
                showNotification('Vous devez avoir au moins un article.', 'warning');
            }
        }
    });

    // Attacher les événements aux articles existants
    function attachItemEvents(itemRow) {
        const quantityInput = itemRow.querySelector('input[name="item_quantity[]"]');
        const priceInput = itemRow.querySelector('input[name="item_price[]"]');
        const totalInput = itemRow.querySelector('.item-total');

        function updateItemTotal() {
            const quantity = parseFloat(quantityInput.value) || 0;
            const price = parseFloat(priceInput.value) || 0;
            const total = quantity * price;
            totalInput.value = total.toFixed(2) + '€';
            updateTotals();
        }

        quantityInput.addEventListener('input', updateItemTotal);
        priceInput.addEventListener('input', updateItemTotal);
    }

    // Attacher les événements au premier article
    document.querySelectorAll('.item-row').forEach(attachItemEvents);

    // Mettre à jour les totaux
    function updateTotals() {
        let subtotal = 0;
        document.querySelectorAll('.item-row').forEach(row => {
            const totalText = row.querySelector('.item-total').value;
            const total = parseFloat(totalText.replace('€', '')) || 0;
            subtotal += total;
        });

        const deliveryType = document.querySelector('input[name="delivery_type"]:checked').value;
        let deliveryFee = 3.00;
        if (deliveryType === 'express') {
            deliveryFee += 2.00;
        }

        const total = subtotal + deliveryFee;

        document.getElementById('subtotal').textContent = subtotal.toFixed(2) + '€';
        document.getElementById('delivery-fee').textContent = deliveryFee.toFixed(2) + '€';
        document.getElementById('total').innerHTML = '<strong>' + total.toFixed(2) + '€</strong>';
    }

    // Gestion du type de livraison
    document.querySelectorAll('input[name="delivery_type"]').forEach(radio => {
        radio.addEventListener('change', function() {
            const scheduledGroup = document.getElementById('scheduled-time-group');
            if (this.value === 'scheduled') {
                scheduledGroup.style.display = 'block';
                document.getElementById('scheduled_time').required = true;
            } else {
                scheduledGroup.style.display = 'none';
                document.getElementById('scheduled_time').required = false;
            }
            updateTotals();
        });
    });

    // Calcul initial
    updateTotals();
    </script>
</body>
</html>