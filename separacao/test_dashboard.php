<?php
// test_dashboard.php - Script para testar a funcionalidade do dashboard

echo "<h1>Teste do Sistema de Dashboard</h1>";

// Testar conexão com banco
echo "<h2>1. Testando Conexão com Banco</h2>";
try {
    require_once __DIR__ . '/model/conexao.php';
    $conn = Conexao::getConnection();
    echo "✅ Conexão com banco estabelecida com sucesso<br>";
} catch (Exception $e) {
    echo "❌ Erro na conexão: " . $e->getMessage() . "<br>";
}

// Testar UserModel
echo "<h2>2. Testando UserModel</h2>";
try {
    require_once __DIR__ . '/model/userModel.php';
    $userModel = new UserModel();
    $users = $userModel->getAllUsers();
    echo "✅ UserModel funcionando. Usuários encontrados: " . count($users) . "<br>";
    
    if (count($users) > 0) {
        echo "Primeiro usuário: " . $users[0]['nome'] . " (ID: " . $users[0]['id'] . ")<br>";
    }
} catch (Exception $e) {
    echo "❌ Erro no UserModel: " . $e->getMessage() . "<br>";
}

// Testar SeparacaoModel
echo "<h2>3. Testando SeparacaoModel</h2>";
try {
    require_once __DIR__ . '/model/separacaoModel.php';
    $separacaoModel = new SeparacaoModel();
    
    if (count($users) > 0) {
        $userId = $users[0]['id'];
        $separacoes = $separacaoModel->getSeparacoesPorUsuario($userId);
        echo "✅ SeparacaoModel funcionando. Separações encontradas para usuário {$userId}: " . count($separacoes) . "<br>";
        
        if (count($separacoes) > 0) {
            echo "Primeira separação: Loja " . $separacoes[0]['loja'] . ", Situação: " . $separacoes[0]['situacao'] . "<br>";
        }
    }
} catch (Exception $e) {
    echo "❌ Erro no SeparacaoModel: " . $e->getMessage() . "<br>";
}

// Testar ApiTokenModel
echo "<h2>4. Testando ApiTokenModel</h2>";
try {
    require_once __DIR__ . '/model/ApiTokenModel.php';
    $tokenModel = new ApiTokenModel();
    
    if (count($users) > 0) {
        $userId = $users[0]['id'];
        $tokens = $tokenModel->getTokensByUserId($userId);
        echo "✅ ApiTokenModel funcionando. Tokens encontrados para usuário {$userId}: " . count($tokens) . "<br>";
        
        if (count($tokens) > 0) {
            echo "Primeiro token: Loja " . $tokens[0]['nome_loja'] . "<br>";
        }
    }
} catch (Exception $e) {
    echo "❌ Erro no ApiTokenModel: " . $e->getMessage() . "<br>";
}

// Testar estrutura das tabelas
echo "<h2>5. Verificando Estrutura das Tabelas</h2>";
try {
    $tables = ['usuarios', 'separacoes', 'tokens_tiny'];
    
    foreach ($tables as $table) {
        $stmt = $conn->query("DESCRIBE $table");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "✅ Tabela '$table' existe com " . count($columns) . " colunas<br>";
    }
} catch (Exception $e) {
    echo "❌ Erro ao verificar tabelas: " . $e->getMessage() . "<br>";
}

echo "<h2>6. Resumo dos Testes</h2>";
echo "Se todos os testes acima passaram com ✅, o sistema está pronto para uso!<br>";
echo "Acesse <a href='login.php'>login.php</a> para começar a usar o dashboard.<br>";
?>
