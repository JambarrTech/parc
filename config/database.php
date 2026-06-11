<?php
class Database {
    private $host;
    private $db_name;
    private $username;
    private $password;
    public $conn;

    public function __construct() {
        // Détection automatique de l'environnement (Local vs En ligne)
        if ($_SERVER['HTTP_HOST'] == 'localhost' || $_SERVER['HTTP_HOST'] == '127.0.0.1') {
            $this->host     = "localhost";
            $this->db_name  = "gestion_parc_db";
            $this->username = "root";
            $this->password = ""; 
        } else {
            $this->host     = "mysql-parc.alwaysdata.net";
            $this->db_name  = "parc_auto";
            $this->username = "parc";
            $this->password = "mbow2000";
        }
    }

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            die("Erreur de connexion : " . $exception->getMessage());
        }
        return $this->conn;
    }
}
?>