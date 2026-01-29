<?php
// install_horarios_corte.php - Script para instalar o sistema de horários de corte

echo "<h1>Instalação do Sistema de Horários de Corte</h1>";

try {
    require_once '../model/conexao.php';
    $conn = Conexao::getConnection();
    echo "✅ Conexão com banco estabelecida<br>";
    
    // Ler e executar o schema SQ    
    $sqlFile = '../services/horarios_corte_schema_v2.sql';  
    if (!file_exists($sqlFile)) {
        throw new Exception("Arquivo horarios_corte_schema.sql não encontrado");
    }
    
    $sql = file_get_contents($sqlFile);
    
    // Dividir em comandos individuais
    $commands = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($commands as $command) {
        if (empty($command) || strpos($command, '--') === 0) {
            continue; // Pular comentários e linhas vazias
        }
        
        try {
            $conn->exec($command);
        } catch (PDOException $e) {
            // Ignorar erros de "tabela já existe" ou "registro já existe"
            if (strpos($e->getMessage(), 'already exists') === false && 
                strpos($e->getMessage(), 'Duplicate entry') === false) {
                throw $e;
            }
        }
    }
    
    echo "✅ Schema executado com sucesso<br>";
    
    // Verificar se a tabela foi criada
    $stmt = $conn->query("DESCRIBE horarios_corte");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "✅ Tabela 'horarios_corte' criada com " . count($columns) . " colunas<br>";
    
    // Verificar se há dados de exemplo
    $stmt = $conn->query("SELECT COUNT(*) as total FROM horarios_corte");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "📊 Total de horários cadastrados: $total<br>";
    
    echo "<br><h2>✅ Instalação Concluída com Sucesso!</h2>";
    echo "O sistema de horários de corte está pronto para uso.<br>";
    echo "<br>";
    echo "<strong>Próximos passos:</strong><br>";
    echo "1. Acesse <a href='horarios_corte.php'>horarios_corte.php</a> para gerenciar horários<br>";
    echo "2. Configure os horários de corte para suas formas de envio<br>";
    echo "3. Verifique se os horários aparecem no <a href='dashboard.php'>dashboard principal</a><br>";
    
} catch (Exception $e) {
    echo "❌ Erro durante a instalação: " . $e->getMessage() . "<br>";
    echo "<br>";
    echo "Verifique se:<br>";
    echo "- O arquivo horarios_corte_schema.sql existe<br>";
    echo "- As configurações do banco de dados estão corretas<br>";
    echo "- O usuário do banco tem permissões para criar tabelas<br>";
}
?>

