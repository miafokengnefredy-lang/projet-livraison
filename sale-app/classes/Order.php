<?php
require_once '../config.php';

class Order {
    private $conn;
    private $id;
    private $order_number;
    private $business_id;
    private $driver_id;
    private $customer_name;
    private $customer_phone;
    private $customer_address;
    private $customer_latitude;
    private $customer_longitude;
    private $customer_instructions;
    private $items;
    private $subtotal;
    private $delivery_fee;
    private $total_amount;
    private $delivery_type;
    private $scheduled_time;
    private $status;
    private $created_at;
    private $confirmed_at;
    private $picked_up_at;
    private $delivered_at;
    private $proof_image;
    private $signature;

    public function __construct($conn = null) {
        $this->conn = $conn ?: getDBConnection();
    }

    // Getters
    public function getId() { return $this->id; }
    public function getOrderNumber() { return $this->order_number; }
    public function getBusinessId() { return $this->business_id; }
    public function getDriverId() { return $this->driver_id; }
    public function getCustomerName() { return $this->customer_name; }
    public function getCustomerPhone() { return $this->customer_phone; }
    public function getCustomerAddress() { return $this->customer_address; }
    public function getCustomerLatitude() { return $this->customer_latitude; }
    public function getCustomerLongitude() { return $this->customer_longitude; }
    public function getCustomerInstructions() { return $this->customer_instructions; }
    public function getItems() { return json_decode($this->items, true); }
    public function getSubtotal() { return $this->subtotal; }
    public function getDeliveryFee() { return $this->delivery_fee; }
    public function getTotalAmount() { return $this->total_amount; }
    public function getDeliveryType() { return $this->delivery_type; }
    public function getScheduledTime() { return $this->scheduled_time; }
    public function getStatus() { return $this->status; }
    public function getCreatedAt() { return $this->created_at; }
    public function getConfirmedAt() { return $this->confirmed_at; }
    public function getPickedUpAt() { return $this->picked_up_at; }
    public function getDeliveredAt() { return $this->delivered_at; }
    public function getProofImage() { return $this->proof_image; }
    public function getSignature() { return $this->signature; }

    // Setters
    public function setId($id) { $this->id = $id; }
    public function setOrderNumber($order_number) { $this->order_number = $order_number; }
    public function setBusinessId($business_id) { $this->business_id = $business_id; }
    public function setDriverId($driver_id) { $this->driver_id = $driver_id; }
    public function setCustomerName($customer_name) { $this->customer_name = $customer_name; }
    public function setCustomerPhone($customer_phone) { $this->customer_phone = $customer_phone; }
    public function setCustomerAddress($customer_address) { $this->customer_address = $customer_address; }
    public function setCustomerLatitude($customer_latitude) { $this->customer_latitude = $customer_latitude; }
    public function setCustomerLongitude($customer_longitude) { $this->customer_longitude = $customer_longitude; }
    public function setCustomerInstructions($customer_instructions) { $this->customer_instructions = $customer_instructions; }
    public function setItems($items) { $this->items = is_array($items) ? json_encode($items) : $items; }
    public function setSubtotal($subtotal) { $this->subtotal = $subtotal; }
    public function setDeliveryFee($delivery_fee) { $this->delivery_fee = $delivery_fee; }
    public function setTotalAmount($total_amount) { $this->total_amount = $total_amount; }
    public function setDeliveryType($delivery_type) { $this->delivery_type = $delivery_type; }
    public function setScheduledTime($scheduled_time) { $this->scheduled_time = $scheduled_time; }
    public function setStatus($status) { $this->status = $status; }
    public function setCreatedAt($created_at) { $this->created_at = $created_at; }
    public function setConfirmedAt($confirmed_at) { $this->confirmed_at = $confirmed_at; }
    public function setPickedUpAt($picked_up_at) { $this->picked_up_at = $picked_up_at; }
    public function setDeliveredAt($delivered_at) { $this->delivered_at = $delivered_at; }
    public function setProofImage($proof_image) { $this->proof_image = $proof_image; }
    public function setSignature($signature) { $this->signature = $signature; }

    // Créer une nouvelle commande
    public function create() {
        try {
            $this->order_number = generateOrderNumber();

            $stmt = $this->conn->prepare("
                INSERT INTO orders (
                    order_number, business_id, driver_id, customer_name, customer_phone,
                    customer_address, customer_latitude, customer_longitude, customer_instructions,
                    items, subtotal, delivery_fee, total_amount, delivery_type, scheduled_time, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $this->order_number,
                $this->business_id,
                $this->driver_id,
                $this->customer_name,
                $this->customer_phone,
                $this->customer_address,
                $this->customer_latitude,
                $this->customer_longitude,
                $this->customer_instructions,
                $this->items,
                $this->subtotal,
                $this->delivery_fee,
                $this->total_amount,
                $this->delivery_type,
                $this->scheduled_time,
                $this->status ?: 'pending'
            ]);

            $this->id = $this->conn->lastInsertId();

            // Ajouter l'entrée dans l'historique
            $this->addStatusHistory('pending', 'Commande créée');

            return $this->id;
        } catch (PDOException $e) {
            throw new Exception("Erreur lors de la création de la commande: " . $e->getMessage());
        }
    }

    // Charger une commande par ID
    public function load($id) {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM orders WHERE id = ?");
            $stmt->execute([$id]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($data) {
                foreach ($data as $key => $value) {
                    if (property_exists($this, $key)) {
                        $this->$key = $value;
                    }
                }
                return true;
            }
            return false;
        } catch (PDOException $e) {
            throw new Exception("Erreur lors du chargement de la commande: " . $e->getMessage());
        }
    }

    // Mettre à jour le statut
    public function updateStatus($status, $comment = null) {
        try {
            $stmt = $this->conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$status, $this->id]);

            $this->status = $status;

            // Mettre à jour les timestamps selon le statut
            $timestampField = null;
            switch ($status) {
                case 'confirmed':
                    $timestampField = 'confirmed_at';
                    break;
                case 'picked_up':
                    $timestampField = 'picked_up_at';
                    break;
                case 'delivered':
                    $timestampField = 'delivered_at';
                    break;
            }

            if ($timestampField) {
                $stmt = $this->conn->prepare("UPDATE orders SET {$timestampField} = NOW() WHERE id = ?");
                $stmt->execute([$this->id]);
            }

            // Ajouter à l'historique
            $this->addStatusHistory($status, $comment);

            // Mettre à jour le statut du livreur selon le statut de la commande
            if ($this->driver_id) {
                // Vérifier si le livreur a d'autres commandes en cours
                $stmt = $this->conn->prepare("
                    SELECT COUNT(*) FROM orders 
                    WHERE driver_id = ? AND status IN ('picked_up', 'in_transit') AND id != ?
                ");
                $stmt->execute([$this->driver_id, $this->id]);
                $otherActiveOrders = $stmt->fetchColumn();
                
                $driverStatus = 'available'; // Par défaut
                
                if ($status === 'in_transit' || ($status === 'picked_up' && $otherActiveOrders > 0)) {
                    $driverStatus = 'busy';
                } elseif ($status === 'picked_up') {
                    $driverStatus = 'busy';
                }
                // Pour delivered ou cancelled, vérifier s'il y a d'autres commandes actives
                
                if (in_array($status, ['delivered', 'cancelled'])) {
                    $driverStatus = $otherActiveOrders > 0 ? 'busy' : 'available';
                }
                
                $stmt = $this->conn->prepare("UPDATE drivers SET status = ? WHERE id = ?");
                $stmt->execute([$driverStatus, $this->driver_id]);
            }

            return true;
        } catch (PDOException $e) {
            throw new Exception("Erreur lors de la mise à jour du statut: " . $e->getMessage());
        }
    }

    // Assigner un livreur
    public function assignDriver($driver_id) {
        try {
            $stmt = $this->conn->prepare("UPDATE orders SET driver_id = ? WHERE id = ?");
            $stmt->execute([$driver_id, $this->id]);
            $this->driver_id = $driver_id;
            
            // Mettre le livreur en busy s'il accepte la commande
            $stmt = $this->conn->prepare("UPDATE drivers SET status = 'busy' WHERE id = ?");
            $stmt->execute([$driver_id]);
            
            return true;
        } catch (PDOException $e) {
            throw new Exception("Erreur lors de l'assignation du livreur: " . $e->getMessage());
        }
    }

    // Ajouter une entrée dans l'historique des statuts
    private function addStatusHistory($status, $comment = null) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO order_status_history (order_id, status, comment)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$this->id, $status, $comment]);
        } catch (PDOException $e) {
            // Ne pas interrompre le processus principal si l'historique échoue
            error_log("Erreur lors de l'ajout à l'historique: " . $e->getMessage());
        }
    }

    // Obtenir l'historique des statuts
    public function getStatusHistory() {
        try {
            $stmt = $this->conn->prepare("
                SELECT * FROM order_status_history
                WHERE order_id = ?
                ORDER BY created_at DESC
            ");
            $stmt->execute([$this->id]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Erreur lors de la récupération de l'historique: " . $e->getMessage());
        }
    }

    // Calculer le total
    public function calculateTotal() {
        $this->total_amount = $this->subtotal + $this->delivery_fee;
        return $this->total_amount;
    }

    // Méthodes statiques pour les requêtes
    public static function getByBusiness($business_id, $status = null, $limit = null, $offset = 0) {
        $conn = getDBConnection();
        $query = "SELECT * FROM orders WHERE business_id = ?";
        $params = [$business_id];

        if ($status) {
            $query .= " AND status = ?";
            $params[] = $status;
        }

        $query .= " ORDER BY created_at DESC";

        if ($limit) {
            $query .= " LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
        }

        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getByDriver($driver_id, $status = null) {
        $conn = getDBConnection();
        $query = "SELECT * FROM orders WHERE driver_id = ?";
        $params = [$driver_id];

        if ($status) {
            $query .= " AND status = ?";
            $params[] = $status;
        }

        $query .= " ORDER BY created_at DESC";

        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getAvailableOrders($limit = 50, $driver_id = null) {
        $conn = getDBConnection();

        // Pour le tableau de bord livreur:
        // - commandes confirmées SANS livreur (pool global)
        // - commandes confirmées assignées à CE livreur
        $params = [];
        $sql = "
            SELECT o.*, b.business_name, b.business_type
            FROM orders o
            JOIN businesses b ON o.business_id = b.id
            WHERE o.status = 'confirmed'
        ";

        if ($driver_id !== null) {
            $sql .= " AND (o.driver_id IS NULL OR o.driver_id = ?)";
            $params[] = $driver_id;
        } else {
            $sql .= " AND o.driver_id IS NULL";
        }

        $sql .= " ORDER BY o.created_at ASC LIMIT ?";
        $params[] = $limit;

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getOrderStats($business_id = null) {
        $conn = getDBConnection();
        $where = $business_id ? "WHERE business_id = ?" : "";
        $params = $business_id ? [$business_id] : [];

        $stmt = $conn->prepare("
            SELECT
                COUNT(*) as total_orders,
                SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
                SUM(total_amount) as total_revenue,
                AVG(total_amount) as avg_order_value
            FROM orders
            {$where}
        ");
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Supprimer une commande
    public function delete() {
        try {
            $stmt = $this->conn->prepare("DELETE FROM orders WHERE id = ?");
            return $stmt->execute([$this->id]);
        } catch (PDOException $e) {
            throw new Exception("Erreur lors de la suppression de la commande: " . $e->getMessage());
        }
    }

    // Méthode pour obtenir les statuts possibles
    public static function getStatusOptions() {
        return [
            'pending' => 'En attente',
            'confirmed' => 'Confirmée',
            'preparing' => 'En préparation',
            'ready' => 'Prête',
            'picked_up' => 'Récupérée',
            'in_transit' => 'En cours de livraison',
            'delivered' => 'Livrée',
            'cancelled' => 'Annulée'
        ];
    }

    // Méthode pour obtenir les types de livraison
    public static function getDeliveryTypes() {
        return [
            'standard' => 'Standard',
            'express' => 'Express',
            'scheduled' => 'Programmée'
        ];
    }
}
?>