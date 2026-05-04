-- E-Delivery Hub - Données de Test
-- À importer après database.sql

-- Utilisateurs de test
INSERT INTO users (email, password, first_name, last_name, phone, role, is_active) VALUES
('admin@edeliveryhub.com', 'admin123', 'Admin', 'System', '0100000000', 'admin', 1),
('restaurant@test.com', 'test123', 'Pierre', 'Dubois', '0612345678', 'business', 1),
('boutique@test.com', 'test123', 'Marie', 'Martin', '0623456789', 'business', 1),
('pressing@test.com', 'test123', 'Jean', 'Garcia', '0634567890', 'business', 1),
('driver1@test.com', 'test123', 'Ahmed', 'Benali', '0645678901', 'driver', 1),
('driver2@test.com', 'test123', 'Sophie', 'Leroy', '0656789012', 'driver', 1),
('driver3@test.com', 'test123', 'Marc', 'Thomas', '0667890123', 'driver', 1);

-- Entreprises de test
INSERT INTO businesses (user_id, business_name, business_type, address, phone, email, description, is_approved) VALUES
(2, 'Le Gourmet Parisien', 'restaurant', '15 Rue de la Paix, 75002 Paris', '0612345678', 'contact@gourmet-parisien.fr', 'Restaurant français traditionnel proposant des plats faits maison', 1),
(3, 'Couture Élégance', 'couture', '25 Avenue des Champs-Élysées, 75008 Paris', '0623456789', 'info@couture-elegance.fr', 'Atelier de couture sur mesure pour hommes et femmes', 1),
(4, 'Pressing Express', 'pressing', '10 Rue du Faubourg Saint-Honoré, 75008 Paris', '0634567890', 'service@pressing-express.fr', 'Service de pressing et nettoyage à sec rapide et de qualité', 1);

-- Livreurs de test
INSERT INTO drivers (user_id, vehicle_type, vehicle_plate, status, total_deliveries, rating, is_verified) VALUES
(5, 'scooter', 'AB-123-CD', 'available', 45, 4.8, 1),
(6, 'bike', 'EF-456-GH', 'available', 32, 4.6, 1),
(7, 'motorcycle', 'IJ-789-KL', 'busy', 67, 4.9, 1);

-- Commandes de test
INSERT INTO orders (order_number, business_id, driver_id, customer_name, customer_phone, customer_address, customer_latitude, customer_longitude, items, subtotal, delivery_fee, total_amount, status, created_at) VALUES
('CMD-20240330-001', 1, 1, 'Alice Dupont', '0678901234', '45 Rue de Rivoli, 75001 Paris', 48.8606, 2.3376, '[{"name": "Burger Gourmet", "quantity": 2, "price": 15.50, "total": 31.00}, {"name": "Frites Maison", "quantity": 1, "price": 5.00, "total": 5.00}, {"name": "Coca Cola", "quantity": 2, "price": 3.50, "total": 7.00}]', 43.00, 3.00, 46.00, 'delivered', '2024-03-30 12:00:00'),
('CMD-20240330-002', 1, NULL, 'Bob Martin', '0689012345', '12 Place de la Concorde, 75008 Paris', 48.8656, 2.3211, '[{"name": "Salade César", "quantity": 1, "price": 12.00, "total": 12.00}, {"name": "Tiramisu", "quantity": 1, "price": 8.00, "total": 8.00}]', 20.00, 3.00, 23.00, 'confirmed', '2024-03-30 12:30:00'),
('CMD-20240330-003', 2, 2, 'Claire Bernard', '0690123456', '8 Rue Royale, 75008 Paris', 48.8681, 2.3230, '[{"name": "Costume sur mesure", "quantity": 1, "price": 250.00, "total": 250.00}]', 250.00, 5.00, 255.00, 'in_transit', '2024-03-30 13:00:00'),
('CMD-20240330-004', 3, NULL, 'David Petit', '0601234567', '22 Boulevard Haussmann, 75009 Paris', 48.8758, 2.3000, '[{"name": "Nettoyage complet", "quantity": 3, "price": 15.00, "total": 45.00}, {"name": "Repassage chemise", "quantity": 5, "price": 3.50, "total": 17.50}]', 62.50, 4.00, 66.50, 'pending', '2024-03-30 13:30:00'),
('CMD-20240330-005', 1, 3, 'Emma Moreau', '0612345678', '5 Avenue de l\'Opéra, 75009 Paris', 48.8718, 2.3319, '[{"name": "Pizza Margherita", "quantity": 1, "price": 14.00, "total": 14.00}, {"name": "Tarte au citron", "quantity": 1, "price": 7.00, "total": 7.00}]', 21.00, 3.00, 24.00, 'picked_up', '2024-03-30 14:00:00');

-- Historique des statuts pour les commandes
INSERT INTO order_status_history (order_id, status, comment, created_at) VALUES
(1, 'pending', 'Commande créée', '2024-03-30 12:00:00'),
(1, 'confirmed', 'Commande confirmée par l\'entreprise', '2024-03-30 12:05:00'),
(1, 'picked_up', 'Commande récupérée par Ahmed', '2024-03-30 12:20:00'),
(1, 'in_transit', 'En cours de livraison', '2024-03-30 12:25:00'),
(1, 'delivered', 'Livrée avec succès', '2024-03-30 12:45:00'),
(2, 'pending', 'Commande créée', '2024-03-30 12:30:00'),
(2, 'confirmed', 'Commande confirmée par l\'entreprise', '2024-03-30 12:35:00'),
(3, 'pending', 'Commande créée', '2024-03-30 13:00:00'),
(3, 'confirmed', 'Commande confirmée par l\'entreprise', '2024-03-30 13:05:00'),
(3, 'picked_up', 'Commande récupérée par Sophie', '2024-03-30 13:15:00'),
(3, 'in_transit', 'En cours de livraison', '2024-03-30 13:20:00'),
(4, 'pending', 'Commande créée', '2024-03-30 13:30:00'),
(5, 'pending', 'Commande créée', '2024-03-30 14:00:00'),
(5, 'confirmed', 'Commande confirmée par l\'entreprise', '2024-03-30 14:05:00'),
(5, 'picked_up', 'Commande récupérée par Marc', '2024-03-30 14:10:00');

-- Notifications de test
INSERT INTO notifications (user_id, order_id, title, message, is_read, created_at) VALUES
(2, 1, 'Nouvelle commande', 'Vous avez reçu une nouvelle commande #CMD-20240330-001', 1, '2024-03-30 12:00:00'),
(2, 2, 'Nouvelle commande', 'Vous avez reçu une nouvelle commande #CMD-20240330-002', 0, '2024-03-30 12:30:00'),
(3, 3, 'Nouvelle commande', 'Vous avez reçu une nouvelle commande #CMD-20240330-003', 0, '2024-03-30 13:00:00'),
(4, 4, 'Nouvelle commande', 'Vous avez reçu une nouvelle commande #CMD-20240330-004', 0, '2024-03-30 13:30:00'),
(2, 5, 'Nouvelle commande', 'Vous avez reçu une nouvelle commande #CMD-20240330-005', 0, '2024-03-30 14:00:00'),
(5, 1, 'Livraison assignée', 'Vous avez été assigné à la commande #CMD-20240330-001', 1, '2024-03-30 12:10:00'),
(6, 3, 'Livraison assignée', 'Vous avez été assigné à la commande #CMD-20240330-003', 0, '2024-03-30 13:10:00'),
(7, 5, 'Livraison assignée', 'Vous avez été assigné à la commande #CMD-20240330-005', 0, '2024-03-30 14:05:00');

-- Zones de livraison de test
INSERT INTO delivery_zones (business_id, zone_name, coordinates, fee, estimated_time, is_active) VALUES
(1, 'Centre Paris', '{"type": "circle", "center": [48.8566, 2.3522], "radius": 2000}', 3.00, 30, 1),
(1, 'Paris Nord', '{"type": "circle", "center": [48.8900, 2.3522], "radius": 1500}', 4.00, 45, 1),
(2, 'Paris Centre', '{"type": "circle", "center": [48.8566, 2.3522], "radius": 3000}', 5.00, 60, 1),
(3, 'Paris Ouest', '{"type": "circle", "center": [48.8566, 2.2500], "radius": 2500}', 4.00, 45, 1);

-- Paramètres système par défaut (déjà dans database.sql, mais au cas où)
INSERT IGNORE INTO settings (setting_key, setting_value, description) VALUES
('platform_name', 'E-Delivery Hub', 'Nom de la plateforme'),
('default_delivery_fee', '3.00', 'Frais de livraison par défaut'),
('express_fee', '2.00', 'Supplément livraison express'),
('commission_rate', '0.10', 'Taux de commission (10%)'),
('support_email', 'support@edeliveryhub.com', 'Email de support'),
('max_delivery_radius', '20', 'Rayon de livraison maximum en km'),
('platform_currency', 'EUR', 'Devise utilisée'),
('timezone', 'Europe/Paris', 'Fuseau horaire'),
('maintenance_mode', 'false', 'Mode maintenance activé/désactivé');