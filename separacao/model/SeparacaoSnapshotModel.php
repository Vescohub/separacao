<?php
// model/SeparacaoSnapshotModel.php

require_once __DIR__ . '/../model/conexao.php';

class SeparacaoSnapshotModel
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = Conexao::getConnection();
    }

    /**
     * Insere um snapshot de totais para um usuário.
     * @param int   $userId
     * @param array $totais  ['aguardando'=>int, 'em_separacao'=>int, 'separada'=>int, 'embaladas'=>int]
     */
    public function saveSnapshot(int $userId, array $totais): void
    {
        $sql = "INSERT INTO separacoes_snapshot
                  (usuario_id, snapshot_time, aguardando, em_separacao, separada, embaladas, total)
                VALUES
                  (:uid, NOW(), :a, :e, :s, :m, :t)";
        $stmt = $this->conn->prepare($sql);
        $total = array_sum($totais);
        $stmt->execute([
            ':uid' => $userId,
            ':a'   => $totais['aguardando'],
            ':e'   => $totais['em_separacao'],
            ':s'   => $totais['separada'],
            ':m'   => $totais['embaladas'],
            ':t'   => $total,
        ]);
        
    }
}
