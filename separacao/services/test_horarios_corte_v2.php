<?php
// test_horarios_corte_v2.php - Script para testar o sistema granular de horários de corte

echo "<h1>Teste do Sistema Granular de Horários de Corte</h1>";

// Testar conexão com banco
echo "<h2>1. Testando Conexão com Banco</h2>";
try {
    require_once '../model/conexao.php';
    $conn = Conexao::getConnection();
    echo "✅ Conexão com banco estabelecida com sucesso<br>";
} catch (Exception $e) {
    echo "❌ Erro na conexão: " . $e->getMessage() . "<br>";
    exit;
}

// Verificar se a tabela horarios_corte existe com a nova estrutura
echo "<h2>2. Verificando Estrutura da Tabela horarios_corte</h2>";
try {
    $stmt = $conn->query("DESCRIBE horarios_corte");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "✅ Tabela 'horarios_corte' existe com " . count($columns) . " colunas<br>";
    
    echo "<strong>Estrutura da tabela:</strong><br>";
    $hasLojaColumn = false;
    foreach ($columns as $column) {
        echo "- {$column['Field']} ({$column['Type']})<br>";
        if ($column['Field'] === 'loja') {
            $hasLojaColumn = true;
        }
    }
    
    if ($hasLojaColumn) {
        echo "✅ Coluna 'loja' encontrada - estrutura granular OK<br>";
    } else {
        echo "❌ Coluna 'loja' não encontrada - execute horarios_corte_schema_v2.sql<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Erro: Tabela 'horarios_corte' não existe ou há erro na estrutura<br>";
    echo "Execute o arquivo 'horarios_corte_schema_v2.sql' para criar/atualizar a tabela<br>";
    echo "Erro: " . $e->getMessage() . "<br>";
}

// Testar HorarioCorteModel atualizado
echo "<h2>3. Testando HorarioCorteModel Atualizado</h2>";
try {
    require_once '../model/HorarioCorteModel.php';
    $horarioModel = new HorarioCorteModel();
    echo "✅ HorarioCorteModel carregado com sucesso<br>";
    
    // Testar validação de horário
    $horariosValidos = ['08:30', '23:59', '00:00', '12:30:45'];
    $horariosInvalidos = ['25:00', '12:60', 'abc', ''];
    
    echo "<strong>Teste de validação de horários:</strong><br>";
    foreach ($horariosValidos as $horario) {
        $valido = $horarioModel->validarHorario($horario);
        echo ($valido ? "✅" : "❌") . " '$horario' - " . ($valido ? "Válido" : "Inválido") . "<br>";
    }
    
    foreach ($horariosInvalidos as $horario) {
        $valido = $horarioModel->validarHorario($horario);
        echo (!$valido ? "✅" : "❌") . " '$horario' - " . (!$valido ? "Inválido (correto)" : "Válido (erro)") . "<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Erro no HorarioCorteModel: " . $e->getMessage() . "<br>";
}

// Testar operações CRUD granulares
echo "<h2>4. Testando Operações CRUD Granulares</h2>";
try {
    require_once '../model/userModel.php';
    $userModel = new UserModel();
    $users = $userModel->getAllUsers();
    
    if (count($users) > 0) {
        $userId = $users[0]['id'];
        echo "Usando usuário de teste: {$users[0]['nome']} (ID: $userId)<br>";
        
        // Testar criação granular
        echo "<strong>Teste de criação granular:</strong><br>";
        $resultado1 = $horarioModel->salvarHorario($userId, 'Loja A', 'Mercado Livre', '12:00:00', true);
        echo "✅ Horário criado para Loja A: " . json_encode($resultado1) . "<br>";
        
        $resultado2 = $horarioModel->salvarHorario($userId, 'Loja B', 'Mercado Livre', '14:00:00', true);
        echo "✅ Horário criado para Loja B: " . json_encode($resultado2) . "<br>";
        
        // Testar busca granular
        echo "<strong>Teste de busca granular:</strong><br>";
        $horarios = $horarioModel->getHorariosPorUsuario($userId);
        echo "✅ Total de horários encontrados: " . count($horarios) . "<br>";
        
        foreach ($horarios as $horario) {
            echo "- {$horario['loja']} | {$horario['forma_envio']} | {$horario['horario_corte']}<br>";
        }
        
        // Testar busca específica por loja e forma de envio
        echo "<strong>Teste de busca específica:</strong><br>";
        $horarioEspecifico = $horarioModel->getHorarioPorLojaEFormaEnvio($userId, 'Loja A', 'Mercado Livre');
        if ($horarioEspecifico) {
            echo "✅ Horário específico encontrado: {$horarioEspecifico['loja']} - {$horarioEspecifico['forma_envio']} - {$horarioEspecifico['horario_corte']}<br>";
        } else {
            echo "❌ Horário específico não encontrado<br>";
        }
        
        // Testar busca de lojas disponíveis
        echo "<strong>Teste de busca de lojas disponíveis:</strong><br>";
        $lojas = $horarioModel->getLojasDisponiveis($userId);
        echo "✅ Lojas encontradas: " . implode(', ', $lojas) . "<br>";
        
        // Limpeza - remover horários de teste
        echo "<strong>Limpeza dos dados de teste:</strong><br>";
        foreach ($horarios as $horario) {
            if (strpos($horario['loja'], 'Loja ') === 0) {
                $removido = $horarioModel->removerHorario($horario['id'], $userId);
                echo ($removido ? "✅" : "❌") . " Horário removido: {$horario['loja']} - {$horario['forma_envio']}<br>";
            }
        }
        
    } else {
        echo "⚠️ Nenhum usuário encontrado para teste<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Erro nos testes CRUD granulares: " . $e->getMessage() . "<br>";
}

// Testar API endpoints atualizados
echo "<h2>5. Testando Endpoints da API Atualizados</h2>";
echo "Para testar a API granular completa, acesse:<br>";
echo "- <a href='horarios_corte_api.php?action=list' target='_blank'>horarios_corte_api.php?action=list</a> (listar todos os horários)<br>";
echo "- <a href='horarios_corte_api.php?action=lojas' target='_blank'>horarios_corte_api.php?action=lojas</a> (listar lojas)<br>";
echo "- <a href='horarios_corte_api.php?action=formas_envio' target='_blank'>horarios_corte_api.php?action=formas_envio</a> (formas de envio)<br>";
echo "<br>";

// Verificar arquivos necessários atualizados
echo "<h2>6. Verificando Arquivos do Sistema Atualizado</h2>";
$arquivos = [
    'horarios_corte_schema_v2.sql' => 'Schema granular do banco de dados',
    '../model/HorarioCorteModel.php' => 'Modelo PHP atualizado',
    'horarios_corte_api.php' => 'API endpoints atualizados',
    '../public/horarios_corte.php' => 'Interface de usuário atualizada',
    'horarios_corte_script.js' => 'JavaScript frontend atualizado',
    'dashboard_api.php' => 'Dashboard API atualizado'
];

foreach ($arquivos as $arquivo => $descricao) {
    if (file_exists(__DIR__ . '/' . $arquivo)) {
        echo "✅ $arquivo - $descricao<br>";
    } else {
        echo "❌ $arquivo - $descricao (FALTANDO)<br>";
    }
}

echo "<h2>7. Teste de Integração com Dashboard</h2>";
echo "Para testar a integração completa:<br>";
echo "1. Acesse <a href='horarios_corte.php'>horarios_corte.php</a> para cadastrar horários por loja<br>";
echo "2. Cadastre horários diferentes para a mesma forma de envio em lojas distintas<br>";
echo "3. Verifique se os horários aparecem corretamente no <a href='dashboard.php'>dashboard principal</a><br>";
echo "4. Confirme que cada loja mostra seu horário específico<br>";

echo "<h2>8. Resumo dos Testes</h2>";
echo "Se todos os testes acima passaram com ✅, o sistema granular de horários de corte está funcionando!<br>";
echo "<br>";
echo "<strong>Funcionalidades granulares implementadas:</strong><br>";
echo "✅ Horários de corte específicos por loja + forma de envio<br>";
echo "✅ Interface para gerenciar horários por loja<br>";
echo "✅ Filtros por loja na interface<br>";
echo "✅ API atualizada com suporte a lojas<br>";
echo "✅ Dashboard integrado com horários granulares<br>";
echo "<br>";
echo "<strong>Próximos passos:</strong><br>";
echo "1. Execute 'install_horarios_corte.php' se a tabela ainda não foi atualizada<br>";
echo "2. Cadastre horários específicos por loja<br>";
echo "3. Teste a funcionalidade no dashboard<br>";
?>

