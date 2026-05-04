<?php
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Plateforme Universelle de Gestion de Livraisons</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* E-Delivery Hub - Styles principaux améliorés */
/* Palette: Bleu | Violet | Blanc */

/* Reset et base */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', 'Inter', Tahoma, Geneva, Verdana, sans-serif;
    line-height: 1.6;
    color: #1e293b;
    background: linear-gradient(135deg, #f8faff 0%, #ffffff 100%);
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 24px;
}

/* ========== NAVIGATION CORRIGÉE ========== */
.navbar {
    background: #ffffff;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
    position: fixed;
    top: 0;
    width: 100%;
    z-index: 1000;
}

.nav-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    height: 80px;
}

.nav-logo h1 {
    background: linear-gradient(135deg, #1e4a8a 0%, #3b82f6 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    font-size: 1.6rem;
    font-weight: 700;
}

.nav-logo i {
    background: linear-gradient(135deg, #1e4a8a 0%, #7c3aed 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    margin-right: 10px;
}

.nav-links {
    display: flex;
    gap: 16px;
    align-items: center;
}

/* ========== BOUTONS CORRIGÉS ========== */
.btn-primary {
    background: linear-gradient(135deg, #1e4a8a 0%, #3b82f6 100%);
    color: white;
    padding: 10px 24px;
    text-decoration: none;
    border-radius: 40px;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    font-size: 0.9rem;
    box-shadow: 0 4px 12px rgba(30, 74, 138, 0.2);
    border: none;
    cursor: pointer;
}

.btn-primary:hover {
    background: linear-gradient(135deg, #0f3a6b 0%, #2563eb 100%);
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(30, 74, 138, 0.3);
    color: white;
    text-decoration: none;
}

.btn-secondary {
    background: transparent;
    color: #1e4a8a;
    padding: 10px 22px;
    text-decoration: none;
    border-radius: 40px;
    border: 1.5px solid #e2e8f0;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    font-size: 0.9rem;
    /* SUPPRESSION DU margin-top: 100px */
}

.btn-secondary:hover {
    background: #eff6ff;
    border-color: #3b82f6;
    transform: translateY(-2px);
    color: #1e4a8a;
    text-decoration: none;
}

.btn-large {
    padding: 14px 36px;
    font-size: 1rem;
}

/* ========== HERO SECTION ========== */
.hero {
    background: linear-gradient(135deg, #0f2b4d 0%, #1e4a8a 50%, #7c3aed 100%);
    color: white;
    padding: 140px 0 100px;
    margin-top: 0;
}

.hero-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 24px;
    display: flex;
    align-items: center;
    gap: 60px;
}

.hero-content {
    flex: 1;
}

.hero-content h2 {
    font-size: 2.5rem;
    margin-bottom: 20px;
    font-weight: 700;
    line-height: 1.2;
}

.hero-content p {
    font-size: 1.1rem;
    margin-bottom: 35px;
    opacity: 0.9;
}

.hero-image {
    flex: 1;
    text-align: center;
}

.hero-image img {
    filter: drop-shadow(0 20px 30px rgba(0, 0, 0, 0.2));
    max-width: 100%;
    height: auto;
}

/* ========== BUSINESS TYPES ========== */
.business-types {
    padding: 80px 0;
    background: white;
}

.business-types h3 {
    text-align: center;
    font-size: 2rem;
    margin-bottom: 50px;
    color: #1e293b;
    font-weight: 700;
}

.business-types h3::after {
    content: '';
    display: block;
    width: 80px;
    height: 4px;
    background: linear-gradient(135deg, #1e4a8a 0%, #7c3aed 100%);
    margin: 15px auto 0;
    border-radius: 2px;
}

.business-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 30px;
}

.business-card {
    background: white;
    padding: 30px 20px;
    border-radius: 20px;
    text-align: center;
    transition: all 0.3s ease;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
}

.business-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 35px rgba(91, 33, 182, 0.1);
    border-color: #c4b5fd;
}

.business-icon {
    font-size: 3rem;
    margin-bottom: 15px;
}

.business-card h4 {
    font-size: 1.2rem;
    margin-bottom: 10px;
    color: #1e4a8a;
    font-weight: 600;
}

.business-card p {
    color: #64748b;
    font-size: 0.85rem;
}

/* ========== FEATURES ========== */
.features {
    padding: 80px 0;
    background: #f8faff;
}

.features h3 {
    text-align: center;
    font-size: 2rem;
    margin-bottom: 50px;
    color: #1e293b;
    font-weight: 700;
}

.features h3::after {
    content: '';
    display: block;
    width: 80px;
    height: 4px;
    background: linear-gradient(135deg, #1e4a8a 0%, #7c3aed 100%);
    margin: 15px auto 0;
    border-radius: 2px;
}

.features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 30px;
}

.feature-card {
    background: white;
    padding: 30px 20px;
    border-radius: 20px;
    text-align: center;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
    border: 1px solid #e2e8f0;
}

.feature-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(91, 33, 182, 0.1);
    border-color: #c4b5fd;
}

.feature-number {
    width: 55px;
    height: 55px;
    background: linear-gradient(135deg, #1e4a8a 0%, #7c3aed 100%);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    font-weight: bold;
    margin: 0 auto 20px;
    box-shadow: 0 8px 20px rgba(30, 74, 138, 0.2);
}

.feature-card h4 {
    font-size: 1.1rem;
    margin-bottom: 12px;
    color: #1e4a8a;
    font-weight: 600;
}

.feature-card p {
    color: #64748b;
    font-size: 0.85rem;
}

/* ========== CTA SECTION ========== */
.cta {
    padding: 80px 0;
    background: linear-gradient(135deg, #1e4a8a 0%, #7c3aed 100%);
    color: white;
    text-align: center;
}

.cta h3 {
    font-size: 2rem;
    margin-bottom: 20px;
    font-weight: 700;
}

.cta p {
    font-size: 1.1rem;
    margin-bottom: 30px;
    opacity: 0.9;
}

.cta .btn-primary {
    background: white;
    color: #1e4a8a;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
}

.cta .btn-primary:hover {
    background: #f8fafc;
    transform: translateY(-2px);
    color: #0f3a6b;
}

/* ========== FOOTER ========== */
footer {
    background: #0f172a;
    color: white;
    padding: 50px 0 20px;
}

.footer-content {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 40px;
    margin-bottom: 40px;
}

.footer-section h4 {
    margin-bottom: 20px;
    color: #7c3aed;
    font-size: 1.1rem;
    font-weight: 600;
}

.footer-section p {
    color: #cbd5e1;
    font-size: 0.85rem;
    line-height: 1.6;
}

.footer-section ul {
    list-style: none;
}

.footer-section ul li {
    margin-bottom: 10px;
}

.footer-section ul li a {
    color: #cbd5e1;
    text-decoration: none;
    transition: color 0.3s;
    font-size: 0.85rem;
}

.footer-section ul li a:hover {
    color: #7c3aed;
}

.footer-section i {
    margin-right: 10px;
    color: #7c3aed;
    width: 20px;
}

.footer-bottom {
    border-top: 1px solid #1e293b;
    padding-top: 20px;
    text-align: center;
    color: #94a3b8;
    font-size: 0.8rem;
}

/* ========== RESPONSIVE ========== */
@media (max-width: 968px) {
    .hero-container {
        flex-direction: column;
        text-align: center;
        gap: 40px;
    }
    
    .hero-content h2 {
        font-size: 2rem;
    }
    
    .hero-image img {
        width: 220px;
    }
}

@media (max-width: 768px) {
    .nav-container {
        flex-direction: column;
        height: auto;
        padding: 15px 20px;
        gap: 15px;
    }
    
    .nav-links {
        width: 100%;
        justify-content: center;
        flex-wrap: wrap;
    }
    
    .hero {
        padding: 120px 0 60px;
    }
    
    .hero-content h2 {
        font-size: 1.6rem;
    }
    
    .hero-content p {
        font-size: 0.95rem;
    }
    
    .business-grid,
    .features-grid {
        grid-template-columns: 1fr;
    }
    
    .footer-content {
        grid-template-columns: 1fr;
        text-align: center;
    }
    
    .btn-primary, .btn-secondary {
        padding: 8px 18px;
        font-size: 0.85rem;
    }
}

@media (max-width: 480px) {
    .container {
        padding: 0 16px;
    }
    
    .nav-links {
        flex-direction: column;
        width: 100%;
        gap: 10px;
    }
    
    .nav-links .btn-primary,
    .nav-links .btn-secondary {
        width: 100%;
        text-align: center;
        justify-content: center;
    }
    
    .hero-content h2 {
        font-size: 1.3rem;
    }
    
    .business-card,
    .feature-card {
        padding: 20px 15px;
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

.business-card, .feature-card {
    animation: fadeInUp 0.5s ease-out forwards;
    opacity: 0;
}

.business-card:nth-child(1) { animation-delay: 0.05s; }
.business-card:nth-child(2) { animation-delay: 0.1s; }
.business-card:nth-child(3) { animation-delay: 0.15s; }
.business-card:nth-child(4) { animation-delay: 0.2s; }
.business-card:nth-child(5) { animation-delay: 0.25s; }
.business-card:nth-child(6) { animation-delay: 0.3s; }

.feature-card:nth-child(1) { animation-delay: 0.05s; }
.feature-card:nth-child(2) { animation-delay: 0.1s; }
.feature-card:nth-child(3) { animation-delay: 0.15s; }
.feature-card:nth-child(4) { animation-delay: 0.2s; }

/* ========== SCROLLBAR ========== */
::-webkit-scrollbar {
    width: 8px;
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
    </style>
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="nav-container">
                <div class="nav-logo">
                    <h1><i class="fas fa-truck"></i> <?php echo APP_NAME; ?></h1>
                </div>
                <div class="nav-links">
                    <?php if (isLoggedIn()): ?>
                        <?php if (hasRole('admin')): ?>
                            <a href="admin/dashboard.php" class="btn-secondary">Admin</a>
                        <?php elseif (hasRole('business')): ?>
                            <a href="business/dashboard.php" class="btn-secondary">Tableau de bord</a>
                        <?php elseif (hasRole('driver')): ?>
                            <a href="driver/dashboard.php" class="btn-secondary">Tableau de bord</a>
                        <?php endif; ?>
                        <a href="auth/logout.php" class="btn-secondary">Déconnexion</a>
                    <?php else: ?>
                        <a href="auth/login.php" class="btn-primary">Connexion</a>
                        <a href="auth/register.php" class="btn-primary">Inscription</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <section class="hero">
            <div class="hero-container">
                <div class="hero-content">
                    <h2>SOLUTION UNIVERSELLE DE LIVRAISON</h2>
                    <p>Pour toutes vos entreprises - Restaurant, Boutique, Pressing, E-commerce...</p>
                    <a href="auth/register.php" class="btn-primary btn-large">Commencer maintenant</a>
                </div>
                <div class="hero-image"> 
                    <img src="assets/images/delivery-hero.png" alt="Livraison" style="width: 250px; height: auto;">
                </div>
            </div>
        </section>

        <section class="business-types">
            <div class="container">
                <h3>Types d'entreprises supportés</h3>
                <div class="business-grid">
                    <div class="business-card">
                        <div class="business-icon">🍕</div>
                        <h4>Restaurant</h4>
                        <p>Livraison de repas et plats préparés</p>
                    </div>
                    <div class="business-card">
                        <div class="business-icon">👗</div>
                        <h4>Couture</h4>
                        <p>Livraison de vêtements et accessoires</p>
                    </div>
                    <div class="business-card">
                        <div class="business-icon">🧺</div>
                        <h4>Pressing</h4>
                        <p>Livraison de vêtements nettoyés</p>
                    </div>
                    <div class="business-card">
                        <div class="business-icon">📦</div>
                        <h4>E-commerce</h4>
                        <p>Livraison de produits en ligne</p>
                    </div>
                    <div class="business-card">
                        <div class="business-icon">🛒</div>
                        <h4>Marché</h4>
                        <p>Livraison de produits frais</p>
                    </div>
                    <div class="business-card">
                        <div class="business-icon">🧼</div>
                        <h4>Laverie</h4>
                        <p>Livraison de linge lavé</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="features">
            <div class="container">
                <h3>Comment ça marche ?</h3>
                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-number">1</div>
                        <h4>Inscrivez-vous</h4>
                        <p>Créez votre compte entreprise en quelques minutes</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-number">2</div>
                        <h4>Créez vos commandes</h4>
                        <p>Ajoutez les détails de livraison et les articles</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-number">3</div>
                        <h4>Les livreurs interviennent</h4>
                        <p>Nos livreurs partenaires assurent la livraison</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-number">4</div>
                        <h4>Suivez en temps réel</h4>
                        <p>Vous et vos clients pouvez suivre la livraison</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="cta">
            <div class="container">
                <h3>Prêt à digitaliser vos livraisons ?</h3>
                <p>Rejoignez des centaines d'entreprises qui nous font confiance</p>
                <a href="auth/register.php" class="btn-primary btn-large">Créer mon compte</a>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4><?php echo APP_NAME; ?></h4>
                    <p>La plateforme universelle de gestion de livraisons</p>
                </div>
                <div class="footer-section">
                    <h4>Liens utiles</h4>
                    <ul>
                        <li><a href="#">À propos</a></li>
                        <li><a href="#">Contact</a></li>
                        <li><a href="#">Support</a></li>
                        <li><a href="#">Conditions d'utilisation</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Contact</h4>
                    <p><i class="fas fa-envelope"></i> support@edeliveryhub.com</p>
                    <p><i class="fas fa-phone"></i> 01 23 45 67 89</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 <?php echo APP_NAME; ?>. Tous droits réservés.</p>
            </div>
        </div>
    </footer>

    <script src="assets/js/main.js"></script>
</body>
</html>