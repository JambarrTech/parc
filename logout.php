<?php
// 1. Initialiser la session
session_start();

// 2. Désactiver toutes les variables de session
$_SESSION = array();

// 3. Détruire le cookie de session si présent (bonne pratique de sécurité)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 4. Détruire complètement la session côté serveur
session_destroy();

// 5. Rediriger l'utilisateur vers la page de connexion
header("Location: index.php");
exit;
?>