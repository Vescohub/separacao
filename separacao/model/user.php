<?php
require_once 'conexao.php';

class User {
    private $conn;

    public function __construct() {
        $db = new Conexao();
        $this->conn = $db->conectar();
    }

    public function login($username, $password) {}

    public function verifica_api_token($user) {
        
    }


}
