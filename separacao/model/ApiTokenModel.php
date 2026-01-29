<?php
// model/ApiTokenModel.php

require_once 'conexao.php';

class ApiTokenModel {

    private $conn;

    public function __construct() {
        $this->conn = Conexao::getConnection();
    }

    public function getTokensByUserId(int $userId): array {
        $sql = "SELECT id, token, nome_loja FROM tokens_tiny WHERE usuario_id = :user_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
    
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    
}
