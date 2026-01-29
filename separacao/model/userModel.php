<?php
// model/userModel.php

require_once __DIR__ . '/conexao.php';

class UserModel
{
    private \PDO $conn;

    public function __construct()
    {
        $this->conn = Conexao::getConnection();
    }

    /**
     * Retorna todos os usuários cadastrados.
     *
     * @return array<int, array{ id: string, nome: string, email: string }>
     */
    public function getAllUsers(): array
    {
        $sql  = "SELECT id, nome, email FROM usuarios";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Busca um usuário pelo nome exato.
     *
     * @param string $name  Nome do usuário
     * @return array{ id: string, nome: string, email: string }|null
     */
    public function findByName(string $name): ?array
    {
        $sql  = "SELECT id, nome, email FROM usuarios WHERE nome = :nome LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':nome', $name, PDO::PARAM_STR);
        $stmt->execute();

        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    public function insereUser($nomeUser, $senha, $email) {
        try {
            $senhaHash = password_hash($senha, PASSWORD_BCRYPT);
            $insere = $this->conn->prepare("INSERT INTO usuarios (nome, email, senha_hash) VALUES (:n, :e, :s)");
            $insere->bindValue(":n", $nomeUser);
            $insere->bindValue(":e", $email);
            $insere->bindValue(":s", $senhaHash);
            $insere->execute();
        } catch (PDOException $e) {
            // Retorna um erro de forma apropriada ou loga o erro
            return "Erro na consulta: " . $e->getMessage();
        }
    }

    public function validaNomeUser($nomeUser, $senha, $email) {
        try {
            $valida = $this->conn->prepare("SELECT id FROM usuarios WHERE nome = :u");
            $valida->bindValue(":u", $nomeUser);
            $valida->execute();
    
            if ($valida->rowCount() > 0) {
                return false; // Usuário já existe
            } else {
                $this->insereUser($nomeUser, $senha, $email);
                return true; // Usuário inserido com sucesso
            }
        } catch (PDOException $e) {
            // Retorna um erro de forma apropriada ou loga o erro
            return "Erro ao executar a consulta: " . $e->getMessage();
        }
    }

    public function verificaLogin($nomeUser, $senha){
        try{
            $consulta = $this->conn->prepare("SELECT id, senha_hash FROM usuarios WHERE nome = :u");
            $consulta->bindValue(":u", $nomeUser);
            $consulta->execute();
        
            if($consulta->rowCount() > 0){
                $dados = $consulta->fetch(PDO::FETCH_ASSOC);
                $bdSenha = $dados['senha_hash'];
                $codUsuario = $dados['id'];
        
                if(password_verify($senha, $bdSenha)){
                 
                    $_SESSION['user_id'] = $codUsuario;
                    $_SESSION['usuario'] = $nomeUser;
                    $_SESSION['logged_in'] = true;
                   
                    return true;
                }
                else {
                    return false;
                }
            } else {
                return false;
            }
        } catch(PDOException $e){
            echo "Error: " . $e->getMessage();
        }
    }

    public function verificaSenha($senha, $user){
        try{
            $consulta = $this->conn->prepare('SELECT senha_hash FROM usuarios WHERE id = :id');
            $consulta->bindValue(":id", $user);
            $consulta->execute();
            $dados = $consulta->fetch(PDO::FETCH_ASSOC);
            if ($consulta->rowCount() > 0){
                $bdSenha = $dados['senha_hash'];
                if(password_verify($senha, $bdSenha)){
                    return true;
                } else{
                    return false;
                }
            }
        } catch(PDOException $e){
            echo 'Error: ' . $e->getMessage();
        }
    }
}
