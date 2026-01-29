<?php
// services/SeparacaoModel.php

require_once 'conexao.php';

class SeparacaoModel
{
    private $conn;
    const LOG_DIR = __DIR__ . '/../../log/';

    public function __construct()
    {
        $this->conn = Conexao::getConnection();
    }

    private function ensureLogDirExists()
    {
        if (!is_dir(self::LOG_DIR)) {
            mkdir(self::LOG_DIR, 0755, true);
        }
    }

    public function uploadSeparacoes()
    {
        try {
            $this->conn->beginTransaction();

            $this->conn->exec("DELETE FROM separacoes");

            $sql = "INSERT INTO separacoes (
                usuario_id, loja, id_api, id_separacao, situacao, formaEnvio,
                idOrigem, objOrigem, dataCriacao, dataSeparacao, dataCheckout,
                destinatario, idContato, numero, dataEmissao,
                idFormaEnvio, numeroPedidoEcommerce,
                idOrigemVinc, objOrigemVinc, situacaoVenda
            )
            SELECT 
                usuario_id, loja, id_api, id_separacao, situacao, formaEnvio,
                idOrigem, objOrigem, dataCriacao, dataSeparacao, dataCheckout,
                destinatario, idContato, numero, dataEmissao,
                idFormaEnvio, numeroPedidoEcommerce,
                idOrigemVinc, objOrigemVinc, situacaoVenda
            FROM separacoes_temp";

            $this->conn->exec($sql);
            $this->conn->commit();

            $this->conn->exec("DELETE FROM separacoes_temp");

            $this->ensureLogDirExists();
            file_put_contents(self::LOG_DIR . 'upload_success.log', date('[Y-m-d H:i:s]') . " Upload realizado com sucesso\n", FILE_APPEND);

        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            $this->ensureLogDirExists();
            file_put_contents(self::LOG_DIR . 'upload_erro.log', date('[Y-m-d H:i:s]') . " " . $e->getMessage() . "\n", FILE_APPEND);
            throw $e;
        }
    }

    public function saveBatch(array $allResults, int $userId, int $tokenId): array
    {
        $sql = "INSERT INTO separacoes_temp (
            usuario_id, loja, id_api, id_separacao, situacao, formaEnvio,
            idOrigem, objOrigem,
            dataCriacao, dataSeparacao, dataCheckout,
            destinatario, idContato, numero, dataEmissao,
            idFormaEnvio, numeroPedidoEcommerce,
            idOrigemVinc, objOrigemVinc, situacaoVenda
        ) VALUES (
            :usuario_id, :loja, :id_api, :id_separacao, :situacao, :formaEnvio,
            :idOrigem, :objOrigem,
            :dataCriacao, :dataSeparacao, :dataCheckout,
            :destinatario, :idContato, :numero, :dataEmissao,
            :idFormaEnvio, :numeroPedidoEcommerce,
            :idOrigemVinc, :objOrigemVinc, :situacaoVenda
        )
        ON DUPLICATE KEY UPDATE
            dataSeparacao = VALUES(dataSeparacao),
            dataCheckout = VALUES(dataCheckout),
            situacao = VALUES(situacao),
            formaEnvio = VALUES(formaEnvio)";

        $stmt = $this->conn->prepare($sql);
        $results = [];
        $linha = 0;

        foreach ($allResults as $sep) {
            $linha++;
            try {
                $fmt = 'd/m/Y';
                $dataCriacao   = !empty($sep['dataCriacao']) ? DateTime::createFromFormat($fmt, $sep['dataCriacao'])->format('Y-m-d') : null;
                $dataSeparacao = !empty($sep['dataSeparacao']) ? DateTime::createFromFormat($fmt, $sep['dataSeparacao'])->format('Y-m-d') : null;
                $dataCheckout  = !empty($sep['dataCheckout']) ? DateTime::createFromFormat($fmt, $sep['dataCheckout'])->format('Y-m-d') : null;
                $dataEmissao   = !empty($sep['dataEmissao']) ? DateTime::createFromFormat($fmt, $sep['dataEmissao'])->format('Y-m-d') : null;

                $ok = $stmt->execute([
                    ':usuario_id' => $userId,
                    ':loja' => $sep['loja'] ?? '',
                    ':id_api' => $tokenId,
                    ':id_separacao' => $sep['id'] ?? null,
                    ':situacao' => $sep['situacao'] ?? null,
                    ':formaEnvio' => $sep['formaEnvio'] ?? null,
                    ':idOrigem' => $sep['idOrigem'] ?? null,
                    ':objOrigem' => $sep['objOrigem'] ?? null,
                    ':dataCriacao' => $dataCriacao,
                    ':dataSeparacao' => $dataSeparacao,
                    ':dataCheckout' => $dataCheckout,
                    ':destinatario' => $sep['destinatario'] ?? null,
                    ':idContato' => $sep['idContato'] ?? null,
                    ':numero' => $sep['numero'] ?? null,
                    ':dataEmissao' => $dataEmissao,
                    ':idFormaEnvio' => $sep['idFormaEnvio'] ?? null,
                    ':numeroPedidoEcommerce' => $sep['numeroPedidoEcommerce'] ?? null,
                    ':idOrigemVinc' => $sep['idOrigemVinc'] ?? null,
                    ':objOrigemVinc' => $sep['objOrigemVinc'] ?? null,
                    ':situacaoVenda' => $sep['situacaoVenda'] ?? null,
                ]);

                $results[] = [
                    'success' => $ok,
                    'linha' => $linha,
                    'rowCount' => $stmt->rowCount(),
                ];
            } catch (PDOException $e) {
                $results[] = [
                    'success' => false,
                    'linha' => $linha,
                    'error' => $e->getMessage(),
                    'id_separacao' => $sep['id'] ?? null
                ];
            }
        }

        $this->ensureLogDirExists();
        file_put_contents(self::LOG_DIR . 'save_batch_result.json', json_encode($results, JSON_PRETTY_PRINT));

        return $results;
    }

    public function getSeparacoesPorUsuario(int $usuarioId): array
    {
        $sql = "SELECT * FROM separacoes WHERE usuario_id = :usuario_id ORDER BY dataCriacao DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':usuario_id' => $usuarioId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function getResumoPorLojaESituacao(int $usuarioId): array
    {
        $sql = "SELECT 
                    loja,
                    situacao,
                    COUNT(*) AS total
                FROM separacoes
                WHERE usuario_id = :usuario_id
                GROUP BY loja, situacao
                ORDER BY loja, situacao";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':usuario_id' => $usuarioId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSeparacoesPorSituacao(int $usuarioId, string $situacao): array
    {
        $sql = "SELECT * FROM separacoes 
                WHERE usuario_id = :usuario_id AND situacao = :situacao 
                ORDER BY dataCriacao DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':usuario_id' => $usuarioId,
            ':situacao'   => $situacao
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


}
