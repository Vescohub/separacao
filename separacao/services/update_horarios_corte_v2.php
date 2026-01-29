<?php
// update_horarios_corte_v2.php - Script para migrar dados existentes para estrutura granular

echo "<h1>Migração para Sistema Granular de Horários de Corte</h1>";

try {
    require_once '../model/conexao.php';
    $conn = Conexao::getConnection();
    echo "✅ Conexão com banco estabelecida<br>";
    
    // Verificar se a tabela atual tem a coluna 'loja'
    echo "<h2>1. Verificando Estrutura Atual</h2>";
    $stmt = $conn->query("DESCRIBE horarios_corte");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $hasLojaColumn = false;
    foreach ($columns as $column) {
        if ($column['Field'] === 'loja') {
            $hasLojaColumn = true;
            break;
        }
    }
    
    if ($hasLojaColumn) {
        echo "✅ Estrutura granular já existe<br>";
    } else {
        echo "⚠️ Estrutura antiga detectada - iniciando migração<br>";
        
        // Fazer backup dos dados existentes
        echo "<h2>2. Fazendo Backup dos Dados Existentes</h2>";
        $stmt = $conn->query("SELECT * FROM horarios_corte");
        $dadosAntigos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "✅ Backup de " . count($dadosAntigos) . " registros realizado<br>";
        
        // Adicionar coluna 'loja' à tabela existente
        echo "<h2>3. Atualizando Estrutura da Tabela</h2>";
        try {
            // Adicionar coluna loja
            $conn->exec("ALTER TABLE horarios_corte ADD COLUMN loja VARCHAR(255) NOT NULL DEFAULT 'Loja Padrão' AFTER usuario_id");
            echo "✅ Coluna 'loja' adicionada<br>";
            
            // Remover constraint antiga
            $conn->exec("ALTER TABLE horarios_corte DROP INDEX unique_usuario_forma");
            echo "✅ Constraint antiga removida<br>";
            
            // Adicionar nova constraint
            $conn->exec("ALTER TABLE horarios_corte ADD UNIQUE KEY unique_usuario_loja_forma (usuario_id, loja, forma_envio)");
            echo "✅ Nova constraint adicionada<br>";
            
            // Adicionar novo índice
            $conn->exec("ALTER TABLE horarios_corte ADD INDEX idx_usuario_loja_forma (usuario_id, loja, forma_envio)");
            echo "✅ Novo índice adicionado<br>";
            
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
                echo "⚠️ Coluna 'loja' já existe<br>";
            } else {
                throw $e;
            }
        }
        
        // Atualizar dados existentes
        echo "<h2>4. Atualizando Dados Existentes</h2>";
        if (count($dadosAntigos) > 0) {
            // Buscar lojas disponíveis para cada usuário
            require_once '../model/userModel.php';
            $userModel = new UserModel();
            
            foreach ($dadosAntigos as $registro) {
                $userId = $registro['usuario_id'];
                
                // Buscar primeira loja do usuário ou usar "Loja Padrão"
                try {
                    $stmt = $conn->prepare("SELECT DISTINCT loja FROM separacoes WHERE usuario_id = ? AND loja IS NOT NULL AND loja != '' LIMIT 1");
                    $stmt->execute([$userId]);
                    $loja = $stmt->fetchColumn();
                    
                    if (!$loja) {
                        $loja = 'Loja Padrão';
                    }
                    
                    // Atualizar registro
                    $stmt = $conn->prepare("UPDATE horarios_corte SET loja = ? WHERE id = ?");
                    $stmt->execute([$loja, $registro['id']]);
                    
                    echo "✅ Registro {$registro['id']} atualizado para loja: $loja<br>";
                    
                } catch (Exception $e) {
                    echo "⚠️ Erro ao atualizar registro {$registro['id']}: " . $e->getMessage() . "<br>";
                }
            }
        }
    }
    
    // Verificar resultado final
    echo "<h2>5. Verificação Final</h2>";
    $stmt = $conn->query("SELECT COUNT(*) as total FROM horarios_corte");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "✅ Total de horários na tabela: $total<br>";
    
    $stmt = $conn->query("SELECT DISTINCT loja FROM horarios_corte ORDER BY loja");
    $lojas = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "✅ Lojas encontradas: " . implode(', ', $lojas) . "<br>";
    
    echo "<br><h2>✅ Migração Concluída com Sucesso!</h2>";
    echo "O sistema granular de horários de corte está pronto para uso.<br>";
    echo "<br>";
    echo "<strong>Próximos passos:</strong><br>";
    echo "1. Acesse <a href='horarios_corte.php'>horarios_corte.php</a> para gerenciar horários por loja<br>";
    echo "2. Configure horários específicos para cada loja e forma de envio<br>";
    echo "3. Teste no <a href='dashboard.php'>dashboard principal</a><br>";
    echo "4. Execute <a href='test_horarios_corte_v2.php'>test_horarios_corte_v2.php</a> para validar<br>";
    
} catch (Exception $e) {
    echo "❌ Erro durante a migração: " . $e->getMessage() . "<br>";
    echo "<br>";
    echo "Possíveis soluções:<br>";
    echo "- Verifique se o arquivo HorarioCorteModel.php foi atualizado<br>";
    echo "- Execute o arquivo horarios_corte_schema_v2.sql manualmente<br>";
    echo "- Verifique as permissões do banco de dados<br>";
}
?>

