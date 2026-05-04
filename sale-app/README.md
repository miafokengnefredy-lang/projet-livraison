# E-Delivery Hub - Plateforme Universelle de Gestion de Livraisons

## 📋 Description du Projet

E-Delivery Hub est une plateforme web complète de gestion de livraisons qui permet à n'importe quelle entreprise (restaurant, boutique de couture, pressing, e-commerce, marché, laverie, etc.) de gérer ses livraisons de manière simple et centralisée.

## 🎯 Fonctionnalités Principales

### Pour les Entreprises
- Inscription personnalisée selon le type d'activité
- Création et gestion des commandes
- Suivi des livraisons en temps réel
- Tableau de bord avec statistiques
- Gestion des livreurs favoris

### Pour les Livreurs
- Interface mobile-friendly
- Acceptation des commandes disponibles
- Suivi GPS des livraisons
- Gestion des statuts de livraison
- Historique des gains

### Pour les Administrateurs
- Gestion des entreprises inscrites
- Gestion des livreurs
- Définition des tarifs
- Statistiques globales

### Pour les Clients
- Suivi de commande en temps réel
- Notifications push
- Contact avec le livreur

## 🛠️ Technologies Utilisées

- **Backend**: PHP 7.4+
- **Base de données**: MySQL
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Frameworks/Libraries**:
  - Bootstrap (CSS Framework)
  - jQuery (JavaScript)
  - Chart.js (Graphiques)
  - Leaflet (Cartes)
  - Font Awesome (Icônes)

## 📁 Structure du Projet

```
delivery-system/
│
├── index.php                    # Page d'accueil
├── config.php                   # Configuration base de données
├── .htaccess                    # Sécurité et réécriture URL
│
├── assets/                      # Ressources statiques
│   ├── css/
│   │   ├── style.css           # Styles principaux
│   │   ├── dashboard.css       # Styles tableaux de bord
│   │   └── responsive.css      # Version mobile
│   ├── js/
│   │   ├── main.js             # Scripts généraux
│   │   ├── map.js              # Cartes Google Maps/Leaflet
│   │   ├── tracking.js         # Suivi temps réel
│   │   └── ajax.js             # Requêtes AJAX
│   └── images/                 # Images et médias
│
├── classes/                     # Classes PHP
│   ├── Order.php               # Gestion des commandes
│   ├── User.php                # Gestion des utilisateurs
│   └── ...
│
├── auth/                        # Authentification
│   ├── login.php               # Connexion
│   ├── register.php            # Inscription
│   ├── logout.php              # Déconnexion
│   └── verify.php              # Vérification email
│
├── admin/                       # Interface administrateur
│   ├── dashboard.php           # Tableau de bord admin
│   ├── businesses.php          # Gestion entreprises
│   ├── drivers.php             # Gestion livreurs
│   ├── settings.php            # Paramètres
│   └── reports.php             # Rapports
│
├── business/                    # Interface entreprise
│   ├── dashboard.php           # Tableau de bord entreprise
│   ├── orders.php              # Liste commandes
│   ├── create-order.php        # Créer commande
│   ├── order-details.php       # Détail commande
│   └── settings.php            # Paramètres entreprise
│
├── driver/                      # Interface livreur
│   ├── dashboard.php           # Tableau de bord livreur
│   ├── available-orders.php    # Commandes disponibles
│   ├── my-deliveries.php       # Mes livraisons
│   └── earnings.php            # Mes gains
│
├── tracking/                    # Suivi client
│   ├── track.php               # Page de suivi
│   └── get-location.php        # API position GPS
│
├── api/                         # API AJAX
│   ├── get-orders.php          # Récupérer commandes
│   ├── update-location.php     # Mettre à jour position
│   └── get-notifications.php   # Notifications
│
├── sql/                         # Base de données
│   ├── database.sql            # Script création tables
│   └── sample-data.sql         # Données de test
│
└── docs/                        # Documentation
    ├── guide-utilisation.pdf   # Guide utilisateur
    └── manuel-technique.pdf    # Documentation technique
```

## 🚀 Installation et Configuration

### Prérequis
- PHP 7.4 ou supérieur
- MySQL 5.7 ou supérieur
- Serveur web (Apache/Nginx)
- Composer (optionnel pour les dépendances PHP)

### Étapes d'installation

1. **Cloner ou télécharger le projet**
   ```bash
   git clone https://github.com/votre-repo/e-delivery-hub.git
   cd e-delivery-hub
   ```

2. **Configuration de la base de données**
   - Créer une base de données MySQL nommée `e_delivery_hub`
   - Importer le fichier `sql/database.sql`
   - Optionnel: Importer `sql/sample-data.sql` pour des données de test

3. **Configuration PHP**
   - Modifier `config.php` avec vos paramètres de base de données:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'e_delivery_hub');
   define('DB_USER', 'votre_utilisateur');
   define('DB_PASS', 'votre_mot_de_passe');
   ```

4. **Configuration du serveur web**
   - S'assurer que le dossier racine pointe vers le dossier du projet
   - Activer `mod_rewrite` pour Apache si vous utilisez `.htaccess`

5. **Permissions**
   ```bash
   chmod 755 -R .
   chmod 777 assets/images/  # Pour l'upload d'images
   ```

## 🔐 Comptes de Test

Après l'import des données de test, vous pouvez utiliser:

### Administrateur
- Email: admin@edeliveryhub.com
- Mot de passe: admin123

### Entreprise (Restaurant)
- Email: restaurant@test.com
- Mot de passe: test123

### Livreur
- Email: driver@test.com
- Mot de passe: test123

## 📊 Base de Données

Le schéma de base de données comprend 8 tables principales:

- `users` - Tous les utilisateurs (admin, business, driver)
- `businesses` - Informations des entreprises
- `drivers` - Informations des livreurs
- `orders` - Commandes de livraison
- `order_status_history` - Historique des statuts
- `notifications` - Système de notifications
- `delivery_zones` - Zones de livraison
- `settings` - Paramètres système

## 🎨 Interface Utilisateur

### Design System
- **Couleurs principales**: Bleu (#007bff), Vert (#28a745), Rouge (#dc3545)
- **Typographie**: Segoe UI, responsive
- **Composants**: Cards, boutons, formulaires, tableaux

### Responsive Design
- Mobile-first approach
- Breakpoints: 768px, 1024px
- Interfaces adaptées pour mobile (livreurs)

## 🔧 API et Intégrations

### APIs Internes
- `/api/get-orders.php` - Récupération des commandes
- `/api/update-location.php` - Mise à jour GPS
- `/api/accept-order.php` - Acceptation de commande
- `/api/update-driver-status.php` - Changement de statut

### Intégrations Externes
- **Cartes**: Leaflet.js (open source) ou Google Maps
- **Notifications**: Browser notifications + email
- **Paiement**: Stripe ou PayPal (optionnel)

## 📈 Fonctionnalités Avancées

### Suivi GPS
- Mise à jour en temps réel de la position des livreurs
- Affichage sur carte pour les clients
- Calcul d'itinéraires optimisés

### Notifications
- Notifications push dans le navigateur
- SMS/email pour les mises à jour importantes
- Alertes sonores pour les livreurs

### Analytics
- Graphiques de performance
- Statistiques de livraison
- Rapports d'activité

## 🔒 Sécurité

- Hashage des mots de passe (password_hash)
- Protection CSRF
- Validation des entrées
- Sessions sécurisées
- Upload d'images sécurisé

## 🧪 Tests

### Tests Fonctionnels
- Création de comptes utilisateur
- Processus de commande complet
- Suivi de livraison
- Interfaces administrateur

### Tests de Performance
- Chargement des pages (< 2s)
- Requêtes AJAX (< 500ms)
- Gestion de 1000+ commandes simultanées

## 📚 Documentation

- **Guide utilisateur**: `docs/guide-utilisation.pdf`
- **Documentation technique**: `docs/manuel-technique.pdf`
- **API documentation**: Dans le code avec commentaires PHPDoc

## 🤝 Contribution

1. Fork le projet
2. Créer une branche feature (`git checkout -b feature/nouvelle-fonctionnalite`)
3. Commit les changements (`git commit -am 'Ajout nouvelle fonctionnalité'`)
4. Push la branche (`git push origin feature/nouvelle-fonctionnalite`)
5. Créer une Pull Request

## 📝 Licence

Ce projet est sous licence MIT. Voir le fichier `LICENSE` pour plus de détails.

## 📞 Support

Pour toute question ou problème:
- Email: support@edeliveryhub.com
- Documentation: `/docs/`
- Issues GitHub: Pour les bugs et demandes de fonctionnalités

---

**Développé avec ❤️ pour simplifier les livraisons**