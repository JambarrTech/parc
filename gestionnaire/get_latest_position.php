<?php
session_start();
require_once '../config/database.php';

// Protection de la session
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'gestionnaire') {
    echo json_encode(["error" => "Non autorisé"]);
    exit;
}

header('Content-Type: application/json');

$database = new Database();
$db = $database->getConnection();

// On récupère la toute dernière position enregistrée avec les données des capteurs associés
// Ajustez les noms des colonnes selon votre table (ex: latitude, longitude, vitesse, temperature_moteur, etc.)
$query = "SELECT latitude, longitude, vitesse, date_heure, capteur_temp, capteur_carburant 
          FROM donnees_vehicule 
          ORDER BY id_donnee DESC LIMIT 1";

$stmt = $db->prepare($query);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode($row);
} else {
    // Coordonnées par défaut (ex: Centre de Bambey / Tivaouane) si la table est vide
    echo json_encode([
        "latitude" => 14.6937,
        "longitude" => -16.4522,
        "vitesse" => 0,
        "capteur_temp" => 0,
        "capteur_carburant" => 100,
        "date_heure" => date('Y-m-d H:i:s')
    ]);
}
?>