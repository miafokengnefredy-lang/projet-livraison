<?php
require_once '../config.php';
require_once '../classes/Order.php';

if (!isLoggedIn() || !hasRole('business')) {
    redirect('../auth/login.php');
}

if (!isset($_GET['id'])) {
    redirect('orders.php');
}

$user = getCurrentUser();
$conn = getDBConnection();
$orderId = (int) $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM businesses WHERE user_id = ?");
$stmt->execute([$user['id']]);
$business = $stmt->fetch();

if (!$business) {
    redirect('setup.php');
}

$stmt = $conn->prepare("
    SELECT o.*, d.id as driver_ref, u.first_name as driver_first_name, u.last_name as driver_last_name
    FROM orders o
    LEFT JOIN drivers d ON d.id = o.driver_id
    LEFT JOIN users u ON u.id = d.user_id
    WHERE o.id = ? AND o.business_id = ?
");
$stmt->execute([$orderId, $business['id']]);
$order = $stmt->fetch();

if (!$order) {
    redirect('orders.php');
}

$items = json_decode($order['items'], true) ?: [];
$statusOptions = Order::getStatusOptions();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails commande - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* ============================================
   STYLE POUR LA PAGE DÉTAILS COMMANDE
   Palette: Bleu | Violet | Blanc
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

/* ========== PAGE WRAP ========== */
.page-wrap {
    max-width: 1200px;
    margin: 0 auto;
    padding: 32px 24px;
}

/* ========== EN-TÊTE ========== */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 32px;
    flex-wrap: wrap;
    gap: 16px;
    padding-bottom: 16px;
    border-bottom: 2px solid #e0e7ff;
}

.page-header h1 {
    font-size: 1.8rem;
    font-weight: 700;
    background: linear-gradient(135deg, #1e4a8a 0%, #3b82f6 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    display: flex;
    align-items: center;
    gap: 12px;
}

.page-header h1::before {
    content: "📋";
    background: none;
    -webkit-background-clip: unset;
    background-clip: unset;
    color: #3b82f6;
}

/* Boutons */
.btn-primary {
    background: linear-gradient(135deg, #1e4a8a 0%, #3b82f6 100%);
    color: white;
    padding: 10px 24px;
    border-radius: 40px;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border: none;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(30, 74, 138, 0.2);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(30, 74, 138, 0.3);
    background: linear-gradient(135deg, #0f3a6b 0%, #2563eb 100%);
}

.btn-secondary {
    background: white;
    color: #1e4a8a;
    padding: 10px 24px;
    border-radius: 40px;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border: 1.5px solid #e2e8f0;
}

.btn-secondary:hover {
    background: #eff6ff;
    border-color: #3b82f6;
    transform: translateY(-2px);
}

.btn-secondary::before {
    content: "←";
    font-size: 1.1rem;
}

/* ========== CARTES ========== */
.card {
    background: white;
    border-radius: 24px;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.05);
    margin-bottom: 28px;
    overflow: hidden;
    transition: all 0.3s ease;
    border: 1px solid rgba(124, 58, 237, 0.08);
    padding: 24px 28px;
}

.card:hover {
    box-shadow: 0 12px 40px rgba(91, 33, 182, 0.12);
}

.card h2 {
    font-size: 1.2rem;
    font-weight: 600;
    color: #1e4a8a;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    padding-bottom: 12px;
    border-bottom: 2px solid #e0e7ff;
}

.card h2::before {
    content: "🛒";
    font-size: 1.2rem;
}

/* ========== TABLEAUX ========== */
.table-responsive {
    overflow-x: auto;
}

.admin-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.95rem;
}

/* Tableau des informations client */
.admin-table:first-of-type {
    margin-bottom: 0;
}

.admin-table tbody tr {
    border-bottom: 1px solid #f1f5f9;
    transition: all 0.2s ease;
}

.admin-table tbody tr:hover {
    background: linear-gradient(90deg, #faf5ff 0%, #ffffff 100%);
}

.admin-table th {
    text-align: left;
    padding: 14px 16px;
    font-weight: 700;
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    color: #5b21b6;
    width: 180px;
    background: #fef9ff;
}

.admin-table td {
    padding: 14px 16px;
    color: #1e293b;
    font-weight: 500;
}

/* Style spécial pour le statut */
.admin-table td:nth-child(2) {
    font-weight: 600;
}

/* Badge de statut dans les détails */
.status-badge {
    display: inline-block;
    padding: 6px 14px;
    border-radius: 40px;
    font-size: 0.75rem;
    font-weight: 700;
}

.status-pending {
    background: #fef3c7;
    color: #b45309;
}

.status-confirmed {
    background: #e0e7ff;
    color: #4338ca;
}

.status-preparing {
    background: #ede9fe;
    color: #6d28d9;
}

.status-ready {
    background: #d9f99d;
    color: #3f6212;
}

.status-in_transit {
    background: #cffafe;
    color: #0e7490;
}

.status-delivered {
    background: #d1fae5;
    color: #065f46;
}

.status-cancelled {
    background: #fee2e2;
    color: #991b1b;
}

/* ========== TABLEAU DES ARTICLES ========== */
.card .admin-table thead tr {
    background: linear-gradient(135deg, #f8fafc 0%, #fef9ff 100%);
    border-bottom: 2px solid #e0e7ff;
}

.card .admin-table th {
    text-align: left;
    padding: 14px 16px;
    font-weight: 700;
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    color: #5b21b6;
    background: transparent;
    width: auto;
}

.card .admin-table td {
    padding: 12px 16px;
    border-bottom: 1px solid #f1f5f9;
}

.card .admin-table tbody tr:last-child td {
    border-bottom: none;
}

/* ========== TOTAL ========== */
.card p {
    margin-top: 20px;
    padding-top: 16px;
    border-top: 2px solid #e0e7ff;
    text-align: right;
    font-size: 1.1rem;
}

.card p strong {
    color: #1e4a8a;
    font-size: 1.2rem;
}

.card p::before {
    content: "💰 ";
    font-size: 1.1rem;
}

/* Style pour le montant total */
.card p {
    background: linear-gradient(135deg, #f8fafc 0%, #fef9ff 100%);
    margin: 20px -28px -24px -28px;
    padding: 16px 28px;
    border-radius: 0 0 24px 24px;
    border-top: 1px solid #e0e7ff;
}

/* ========== LIVREUR NON ASSIGNÉ ========== */
.admin-table td:last-child {
    font-style: italic;
    color: #94a3b8;
}

/* ========== RESPONSIVE ========== */
@media (max-width: 768px) {
    .page-wrap {
        padding: 20px 16px;
    }
    
    .page-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .page-header h1 {
        font-size: 1.4rem;
    }
    
    .card {
        padding: 20px;
    }
    
    .admin-table th {
        width: 120px;
        padding: 12px;
        font-size: 0.7rem;
    }
    
    .admin-table td {
        padding: 12px;
        font-size: 0.85rem;
    }
    
    .card p {
        margin: 20px -20px -20px -20px;
        padding: 16px 20px;
    }
}

@media (max-width: 480px) {
    .page-header h1 {
        font-size: 1.2rem;
    }
    
    .btn-secondary {
        width: 100%;
        justify-content: center;
    }
    
    .admin-table th {
        width: 100px;
        padding: 10px;
    }
    
    .admin-table td {
        padding: 10px;
        font-size: 0.8rem;
        word-break: break-word;
    }
    
    .card .admin-table th,
    .card .admin-table td {
        padding: 10px 12px;
    }
    
    .card .admin-table th {
        font-size: 0.7rem;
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

.card {
    animation: fadeInUp 0.4s ease-out;
}

.card:first-of-type {
    animation-delay: 0s;
}

.card:last-of-type {
    animation-delay: 0.1s;
}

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

/* ========== STYLE POUR LES BADGES DANS LE TABLEAU ========== */
.admin-table td .status-badge {
    margin: -4px 0;
}

/* ========== EN-TÊTE DES CARTES ========== */
.card:first-of-type h2 {
    display: none;
}

/* ========== STYLE POUR LE LIEN DE RETOUR ========== */
.btn-secondary i {
    font-size: 0.9rem;
}
    </style>
</head>
<body>
    <div class="page-wrap">
        <header class="page-header">
            <h1>Commande <?php echo htmlspecialchars($order['order_number']); ?></h1>
            <a href="orders.php" class="btn-secondary">Retour</a>
        </header>

        <div class="card">
            <div class="table-responsive">
                <table class="admin-table">
                    <tbody>
                        <tr>
                            <th>Client</th>
                            <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                        </tr>
                        <tr>
                            <th>Téléphone</th>
                            <td><?php echo htmlspecialchars($order['customer_phone']); ?></td>
                        </tr>
                        <tr>
                            <th>Adresse</th>
                            <td><?php echo htmlspecialchars($order['customer_address']); ?></td>
                        </tr>
                        <tr>
                            <th>Statut</th>
                            <td><?php echo htmlspecialchars($statusOptions[$order['status']] ?? $order['status']); ?></td>
                        </tr>
                        <tr>
                            <th>Type de livraison</th>
                            <td><?php echo htmlspecialchars($order['delivery_type']); ?></td>
                        </tr>
                        <tr>
                            <th>Livreur</th>
                            <td><?php echo $order['driver_ref'] ? htmlspecialchars(trim($order['driver_first_name'] . ' ' . $order['driver_last_name'])) : 'Non assigné'; ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h2>Articles</h2>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr><th>Article</th><th>Qté</th><th>Prix</th><th>Total</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['name'] ?? ''); ?></td>
                                <td><?php echo (int) ($item['quantity'] ?? 0); ?></td>
                                <td><?php echo number_format((float) ($item['price'] ?? 0), 2, ',', ' '); ?> €</td>
                                <td><?php echo number_format((float) ($item['total'] ?? 0), 2, ',', ' '); ?> €</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p style="margin-top: 12px;"><strong>Total:</strong> <?php echo number_format((float) $order['total_amount'], 2, ',', ' '); ?> €</p>
        </div>
    </div>
</body>
</html>
