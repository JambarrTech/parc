<?php
header("Content-Type: application/json");
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();

    // Récupération des données brutes envoyées par l'ESP32
    $data = json_decode(file_get_contents("php://input"), true);

    if (!empty($data['id_boitier']) && isset($data['latitude']) && isset($data['longitude']) && isset($data['vitesse'])) {
        try {
            // 1. Insertion de la position courante
            $query = "INSERT INTO position (id_boitier, latitude, longitude, vitesse) VALUES (:id_boitier, :latitude, :longitude, :vitesse)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id_boitier', $data['id_boitier']);
            $stmt->bindParam(':latitude', $data['latitude']);
            $stmt->bindParam(':longitude', $data['longitude']);
            $stmt->bindParam(':vitesse', $data['vitesse']);
            $stmt->execute();

            // Update du statut de connexion du boitier
            $db->query("UPDATE boitier_iot SET statut_boitier = 'connecte' WHERE id_boitier = '".$data['id_boitier']."'");

            // 2. Traitement des Alertes de dépassement de vitesse (Seuil : 90 km/h)
            if ($data['vitesse'] > 90) {
                // Trouver le véhicule associé au boîtier IoT
                $vQuery = "SELECT id_vehicule FROM boitier_iot WHERE id_boitier = :id_boitier LIMIT 1";
                $vStmt = $db->prepare($vQuery);
                $vStmt->bindParam(':id_boitier', $data['id_boitier']);
                $vStmt->execute();
                $vehicule = $vStmt->fetch(PDO::FETCH_ASSOC);

                if ($vehicule) {
                    $alertQuery = "INSERT INTO alerte (id_vehicule, type_alerte, seuil_defini, valeur_mesuree) VALUES (:id_vehicule, 'Vitesse', '90 km/h', :valeur)";
                    $alertStmt = $db->prepare($alertQuery);
                    $alertStmt->bindParam(':id_vehicule', $vehicule['id_vehicule']);
                    $vString = $data['vitesse'] . " km/h";
                    $alertStmt->bindParam(':valeur', $vString);
                    $alertStmt->execute();
                }
            }

            echo json_encode(["status" => "success", "message" => "Données IoT enregistrées avec succès."]);
        } catch(Exception $e) {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Erreur SQL : " . $e->getMessage()]);
        }
    } else {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Données IoT incomplètes."]);
    }
} else {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Méthode non autorisée."]);
}
?>