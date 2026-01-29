<?php
// model/HorarioCorteModel.php

require_once '../model/conexao.php';

class HorarioCorteModel
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = Conexao::getConnection();
    }

    /**
     * Busca todos os horários de corte de um usuário, opcionalmente filtrando por loja.
     *
     * @param int $usuarioId ID do usuário
     * @param string|null $loja Nome da loja (opcional)
     * @return array Lista de horários de corte
     */
    public function getHorariosPorUsuario(int $usuarioId, ?string $loja = null): array
    {
        $sql = "SELECT id, loja, forma_envio, horario_corte, ativo, 
                       data_criacao, data_atualizacao 
                FROM horarios_corte 
                WHERE usuario_id = :usuario_id ";
        
        if ($loja !== null) {
            $sql .= " AND loja = :loja ";
        }
        
        $sql .= " ORDER BY loja ASC, forma_envio ASC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(":usuario_id", $usuarioId, PDO::PARAM_INT);
        if ($loja !== null) {
            $stmt->bindParam(":loja", $loja, PDO::PARAM_STR);
        }
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Busca horário de corte específico por loja e forma de envio
     *
     * @param int $usuarioId ID do usuário
     * @param string $loja Nome da loja
     * @param string $formaEnvio Nome da forma de envio
     * @return array|null Dados do horário ou null se não encontrado
     */
    public function getHorarioPorLojaEFormaEnvio(int $usuarioId, string $loja, string $formaEnvio): ?array
    {
        $sql = "SELECT id, loja, forma_envio, horario_corte, ativo, 
                       data_criacao, data_atualizacao 
                FROM horarios_corte 
                WHERE usuario_id = :usuario_id AND loja = :loja AND forma_envio = :forma_envio 
                LIMIT 1";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ":usuario_id" => $usuarioId,
            ":loja" => $loja,
            ":forma_envio" => $formaEnvio
        ]);
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /**
     * Cria um novo horário de corte
     *
     * @param int $usuarioId ID do usuário
     * @param string $loja Nome da loja
     * @param string $formaEnvio Nome da forma de envio
     * @param string $horarioCorte Horário no formato HH:MM:SS
     * @param bool $ativo Se o horário está ativo
     * @return int ID do registro criado
     * @throws PDOException Se houver erro na inserção
     */
    public function criarHorario(int $usuarioId, string $loja, string $formaEnvio, string $horarioCorte, bool $ativo = true): int
    {
        $sql = "INSERT INTO horarios_corte (usuario_id, loja, forma_envio, horario_corte, ativo) 
                VALUES (:usuario_id, :loja, :forma_envio, :horario_corte, :ativo)";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ":usuario_id" => $usuarioId,
            ":loja" => $loja,
            ":forma_envio" => $formaEnvio,
            ":horario_corte" => $horarioCorte,
            ":ativo" => $ativo ? 1 : 0
        ]);
        
        return (int) $this->conn->lastInsertId();
    }

    /**
     * Atualiza um horário de corte existente
     *
     * @param int $id ID do registro
     * @param int $usuarioId ID do usuário (para validação)
     * @param string $horarioCorte Novo horário
     * @param bool $ativo Se o horário está ativo
     * @return bool True se atualizou, false se não encontrou
     * @throws PDOException Se houver erro na atualização
     */
    public function atualizarHorario(int $id, int $usuarioId, string $horarioCorte, bool $ativo = true): bool
    {
        $sql = "UPDATE horarios_corte 
                SET horario_corte = :horario_corte, ativo = :ativo 
                WHERE id = :id AND usuario_id = :usuario_id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ":id" => $id,
            ":usuario_id" => $usuarioId,
            ":horario_corte" => $horarioCorte,
            ":ativo" => $ativo ? 1 : 0
        ]);
        
        return $stmt->rowCount() > 0;
    }

    /**
     * Atualiza ou cria um horário de corte (upsert)
     *
     * @param int $usuarioId ID do usuário
     * @param string $loja Nome da loja
     * @param string $formaEnvio Nome da forma de envio
     * @param string $horarioCorte Horário no formato HH:MM:SS
     * @param bool $ativo Se o horário está ativo
     * @return array Resultado da operação ["action" => "created"|"updated", "id" => int]
     */
    public function salvarHorario(int $usuarioId, string $loja, string $formaEnvio, string $horarioCorte, bool $ativo = true): array
    {
        // Verifica se já existe
        $existente = $this->getHorarioPorLojaEFormaEnvio($usuarioId, $loja, $formaEnvio);
        
        if ($existente) {
            // Atualiza existente
            $sucesso = $this->atualizarHorario($existente["id"], $usuarioId, $horarioCorte, $ativo);
            return [
                "action" => "updated",
                "id" => $existente["id"],
                "success" => $sucesso
            ];
        } else {
            // Cria novo
            $id = $this->criarHorario($usuarioId, $loja, $formaEnvio, $horarioCorte, $ativo);
            return [
                "action" => "created",
                "id" => $id,
                "success" => true
            ];
        }
    }

    /**
     * Remove um horário de corte
     *
     * @param int $id ID do registro
     * @param int $usuarioId ID do usuário (para validação)
     * @return bool True se removeu, false se não encontrou
     */
    public function removerHorario(int $id, int $usuarioId): bool
    {
        $sql = "DELETE FROM horarios_corte WHERE id = :id AND usuario_id = :usuario_id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ":id" => $id,
            ":usuario_id" => $usuarioId
        ]);
        
        return $stmt->rowCount() > 0;
    }

    /**
     * Ativa ou desativa um horário de corte
     *
     * @param int $id ID do registro
     * @param int $usuarioId ID do usuário (para validação)
     * @param bool $ativo Novo status
     * @return bool True se atualizou, false se não encontrou
     */
    public function toggleAtivo(int $id, int $usuarioId, bool $ativo): bool
    {
        $sql = "UPDATE horarios_corte SET ativo = :ativo WHERE id = :id AND usuario_id = :usuario_id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ":id" => $id,
            ":usuario_id" => $usuarioId,
            ":ativo" => $ativo ? 1 : 0
        ]);
        
        return $stmt->rowCount() > 0;
    }

    /**
     * Busca formas de envio únicas no sistema para sugestões
     *
     * @param int $usuarioId ID do usuário
     * @return array Lista de formas de envio únicas
     */
    public function getFormasEnvioDisponiveis(int $usuarioId): array
    {
        $sql = "SELECT DISTINCT formaEnvio as forma_envio 
                FROM separacoes 
                WHERE usuario_id = :usuario_id AND formaEnvio IS NOT NULL AND formaEnvio != ''
                ORDER BY formaEnvio ASC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([":usuario_id" => $usuarioId]);
        
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Busca lojas únicas no sistema para sugestões
     *
     * @param int $usuarioId ID do usuário
     * @return array Lista de lojas únicas
     */
    public function getLojasDisponiveis(int $usuarioId): array
    {
        $sql = "SELECT DISTINCT loja 
                FROM separacoes 
                WHERE usuario_id = :usuario_id AND loja IS NOT NULL AND loja != ''
                ORDER BY loja ASC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([":usuario_id" => $usuarioId]);
        
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Valida formato de horário
     *
     * @param string $horario Horário no formato HH:MM ou HH:MM:SS
     * @return bool True se válido
     */
    public function validarHorario(string $horario): bool
    {
        // Aceita HH:MM ou HH:MM:SS
        return preg_match("/^([01]?[0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/", $horario);
    }

    /**
     * Converte horário para formato TIME do MySQL
     *
     * @param string $horario Horário no formato HH:MM ou HH:MM:SS
     * @return string Horário no formato HH:MM:SS
     */
    public function formatarHorario(string $horario): string
    {
        // Se já tem segundos, retorna como está
        if (preg_match("/^([01]?[0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]$/", $horario)) {
            return $horario;
        }
        
        // Se só tem HH:MM, adiciona :00
        if (preg_match("/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/", $horario)) {
            return $horario . ":00";
        }
        
        throw new InvalidArgumentException("Formato de horário inválido: $horario");
    }
}
?>

