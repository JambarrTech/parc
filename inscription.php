<?php
session_start();
require_once 'config/database.php';

$message = "";
$status = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $database = new Database();
    $db = $database->getConnection();
    
    $nom = htmlspecialchars(strip_tags($_POST['nom']));
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Protections de sécurité de base
    if (strtolower($nom) === 'adminparc' || $email === 'admin@fleet.sn') {
        $message = "Identifiant ou email réservé à l'administration.";
        $status = "danger";
    } elseif ($password !== $confirm_password) {
        $message = "Les mots de passe ne correspondent pas.";
        $status = "danger";
    } elseif (strlen($password) < 6) {
        $message = "Le mot de passe doit contenir au moins 6 caractères.";
        $status = "danger";
    } else {
        // Vérification d'existence
        $check = $db->prepare("SELECT id_utilisateur FROM utilisateur WHERE email = :email LIMIT 1");
        $check->bindParam(':email', $email);
        $check->execute();

        if ($check->rowCount() > 0) {
            $message = "Cette adresse email est déjà rattachée à un compte.";
            $status = "danger";
        } else {
            // Hachage et enregistrement forcé en tant qu'agent (gestionnaire)
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $role_agent = 'gestionnaire';

            $insert = $db->prepare("INSERT INTO utilisateur (nom, email, mot_de_pass, role) VALUES (:nom, :email, :password, :role)");
            $insert->bindParam(':nom', $nom);
            $insert->bindParam(':email', $email);
            $insert->bindParam(':password', $hashed_password);
            $insert->bindParam(':role', $role_agent);

            if ($insert->execute()) {
                $message = "Compte Agent créé avec succès. Vous pouvez vous connecter.";
                $status = "success";
            } else {
                $message = "Erreur technique lors de l'inscription.";
                $status = "danger";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enregistrement Agent - FleetTracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; height: 100vh; display: flex; align-items: center; justify-content: center; }
        .register-card { width: 440px; background: white; padding: 35px; border-radius: 16px; box-shadow: 0 4px 25px rgba(0, 0, 0, 0.05); border: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="text-center mb-4">
            <h3 class="fw-bold text-dark mb-1">Nouvel Agent</h3>
            <p class="text-muted small">Création de vos accès d'exploitation de parc</p>
        </div>

        <?php if(!empty($message)): ?>
            <div class="alert alert-<?= $status ?> small" role="alert"><?= $message ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-2.5">
                <label class="form-label text-secondary small fw-medium">Nom Complet</label>
                <input type="text" name="nom" class="form-control" placeholder="Prénom et Nom" required>
            </div>
            <div class="mb-2.5">
                <label class="form-label text-secondary small fw-medium">Email Professionnel</label>
                <input type="email" name="email" class="form-control" placeholder="agent@domaine.sn" required>
            </div>
            <div class="mb-2.5">
                <label class="form-label text-secondary small fw-medium">Mot de passe</label>
                <input type="password" name="password" class="form-control" placeholder="6 caractères minimum" required>
            </div>
            <div class="mb-3">
                <label class="form-label text-secondary small fw-medium">Confirmation du mot de passe</label>
                <input type="password" name="confirm_password" class="form-control" placeholder="Répétez le mot de passe" required>
            </div>
            <button type="submit" class="btn btn-success w-100 py-2.5 mb-3 rounded-3 fw-medium">Enregistrer le profil</button>
            <div class="text-center">
                <a href="index.php" class="text-decoration-none small text-muted">Retour à l'authentification</a>
            </div>
        </form>
    </div>
</body>
</html>