<?php
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}
require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Récupération des utilisateurs et des boîtiers connectés
$utilisateurs = $db->query("SELECT id_utilisateur, nom, email, role FROM utilisateur")->fetchAll(PDO::FETCH_ASSOC);
$boitiers = $db->query("SELECT b.*, v.immatriculation FROM boitier_iot b LEFT JOIN vehicule v ON b.id_vehicule = v.id_vehicule")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Administration Système - FleetTracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <nav class="col-md-2 d-none d-md-block sidebar shadow-sm">
                <div class="px-3">
                    <h5 class="text-center py-3 border-bottom border-secondary">Console Admin</h5>
                    <ul class="nav flex-column mt-4">
                        <li class="nav-item"><a class="nav-link active" href="#"><i class="bi bi-sliders me-2"></i> Configuration</a></li>
                        <li class="nav-item"><a class="nav-link" href="#"><i class="bi bi-people me-2"></i> Gérer les utilisateurs</a></li>
                        <li class="nav-item"><a class="nav-link" href="#"><i class="bi bi-cpu me-2"></i> Gérer les boîtiers IoT</a></li>
                        <li class="nav-item"><a class="nav-link" href="#"><i class="bi bi-file-earmark-bar-graph me-2"></i> Exporter rapports</a></li>
                        <li class="nav-item mt-5"><a class="nav-link text-danger" href="../logout.php"><i class="bi bi-box-arrow-left me-2"></i> Déconnexion</a></li>
                    </ul>
                </div>
            </nav>

            <main class="col-md-10 ms-sm-auto px-md-4 py-4">
                <h2>Administration Globale du Système</h2>
                <p class="text-muted">Gestion des capteurs matériels et des habilitations.</p>

                <div class="row mt-4">
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm p-4">
                            <h5><i class="bi bi-people me-2"></i> Comptes Utilisateurs</h5>
                            <table class="table table-hover mt-3">
                                <thead><tr><th>Nom</th><th>Email</th><th>Rôle</th></tr></thead>
                                <tbody>
                                    <?php foreach($utilisateurs as $user): ?>
                                    <tr><td><?= $user['nom'] ?></td><td><?= $user['email'] ?></td><td><span class="badge bg-secondary"><?= $user['role'] ?></span></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm p-4">
                            <h5><i class="bi bi-cpu me-2"></i> Statut du Matériel IoT (ESP32)</h5>
                            <table class="table table-hover mt-3">
                                <thead><tr><th>ID Boîtier (MAC)</th><th>Véhicule Associé</th><th>Statut Réseau</th></tr></thead>
                                <tbody>
                                    <?php foreach($boitiers as $b): ?>
                                    <tr>
                                        <td><code><?= $b['id_boitier'] ?></code></td>
                                        <td><?= $b['immatriculation'] ?? 'Non affecté' ?></td>
                                        <td><span class="badge bg-success"><?= $b['statut_boitier'] ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>