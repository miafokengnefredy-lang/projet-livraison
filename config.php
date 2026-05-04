<?php
// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'e_delivery_hub');
define('DB_USER', 'root');
define('DB_PASS', '');

// Configuration de l'application
define('APP_NAME', 'E-Delivery Hub');
define('APP_URL', 'http://localhost/Projet%20Prés/sale-app/');
define('UPLOAD_PATH', __DIR__ . '/../assets/images/');

// Connexion à la base de données
function getDBConnection() {
    static $conn = null;
    if ($conn === null) {
        try {
            $conn = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            die("Erreur de connexion à la base de données: " . $e->getMessage());
        }
    }
    return $conn;
}

// Fonction utilitaire pour nettoyer les entrées
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Fonction pour vérifier si l'utilisateur est connecté
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Fonction pour obtenir l'utilisateur actuel
function getCurrentUser() {
    if (!isLoggedIn()) return null;

    static $user = null;
    if ($user === null) {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
    }
    return $user;
}

// Fonction pour vérifier le rôle
function hasRole($role) {
    $user = getCurrentUser();
    return $user && $user['role'] === $role;
}

// Fonction pour rediriger
function redirect($url) {
    header("Location: $url");
    exit;
}

// Fonction pour générer un numéro de commande unique
function generateOrderNumber() {
    return 'CMD-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 6));
}

function getSettingValue($key, $default = null) {
    try {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return $val !== false ? $val : $default;
    } catch (Exception $e) {
        return $default;
    }
}

function getCommissionRate() {
    $raw = getSettingValue('commission_rate', '0.10');
    $rate = (float) $raw;
    if ($rate < 0) $rate = 0;
    if ($rate > 1) $rate = $rate / 100;
    return $rate;
}

function calculateDriverCommission($subtotal) {
    $subtotal = (float) $subtotal;
    if ($subtotal < 0) $subtotal = 0;
    return $subtotal * getCommissionRate();
}

// Démarrer la session si pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>