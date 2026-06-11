<?php
session_start();
require_once '../config/database.php'; // On remonte d'un dossier pour chercher config/

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $database = new Database();
    $db = $database->getConnection();
    
    $login = htmlspecialchars(strip_tags($_POST['login']));
    $password = $_POST['password'];

    // Recherche stricte : Uniquement le profil admin par son champ nom
    $query = "SELECT id_utilisateur, nom, mot_de_pass, role FROM utilisateur 
              WHERE nom = :login AND role = 'admin' LIMIT 1";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':login', $login);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (password_verify($password, $row['mot_de_pass'])) {
            $_SESSION['user_id'] = $row['id_utilisateur'];
            $_SESSION['user_name'] = $row['nom'];
            $_SESSION['user_role'] = $row['role'];

            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Accès refusé : Identifiants administrateur invalides.";
        }
    } else {
        $error = "Accès refusé : Identifiants administrateur invalides.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Console Réseau - Administration Centrale</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'JetBrains Mono', monospace; background-color: #0f172a; height: 100vh; display: flex; align-items: center; justify-content: center; }
        .admin-card { width: 400px; background: #1e293b; padding: 40px; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); border: 1px solid #334155; color: #f8fafc; }
        .form-control { background-color: #0f172a; border: 1px solid #334155; color: #38bdf8; font-size: 14px; }
        .form-control:focus { background-color: #0f172a; border-color: #38bdf8; color: #38bdf8; box-shadow: none; }
        .btn-admin { background-color: #0284c7; color: white; border: none; font-weight: 500; }
        .btn-admin:hover { background-color: #0369a1; color: white; }
    </style>
</head>
<body>
    <div class="admin-card">
        <div class="text-center mb-4">
            <div class="text-primary mb-2"><code class="text-info" style="font-size: 24px;">[SYS_ADMIN]</code></div>
            <p class="text-muted small text-uppercase fw-bold m-0" style="letter-spacing: 1px;">Accès Infrastructure IoT</p>
        </div>

        <?php if(!empty($error)): ?>
            <div class="alert alert-danger bg-danger bg-opacity-10 text-danger border-danger border-opacity-20 small py-2" role="alert"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" action="" autocomplete="off">
            <div class="mb-3">
                <label class="form-label text-muted small">ID_ROOT_LOGIN</label>
                <input type="text" name="login" class="form-control text-center" placeholder="adminparc" required>
            </div>
            <div class="mb-4">
                <label class="form-label text-muted small">SECURE_PASSWD</label>
                <input type="password" name="password" class="form-control text-center" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-admin w-100 py-2 rounded-2">INITIALIZE_SESSION</button>
        </form>
    </div>
</body>
</html>