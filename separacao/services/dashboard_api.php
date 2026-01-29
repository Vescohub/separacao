<?php
// dashboard_api.php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Incluir os modelos necessários
require_once '../model/userModel.php';
require_once '../model/separacaoModel.php';
require_once '../model/ApiTokenModel.php';
require_once '../model/HorarioCorteModel.php';


// Verificar se o usuário está logado
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    http_response_code(401);
    echo json_encode(['error' => 'Usuário não autenticado']);
    exit;
}

$userId = $_SESSION['user_id'];
$separacaoModel = new SeparacaoModel();
$horarioModel = new HorarioCorteModel();

try {
    // Buscar todas as separações do usuário
    $separacoes = $separacaoModel->getSeparacoesPorUsuario($userId);
    
    // Buscar horários de corte do usuário
    $horariosCorte = $horarioModel->getHorariosPorUsuario($userId);
    $horariosMap = [];
    foreach ($horariosCorte as $horario) {
        if ($horario['ativo']) {
            // Chave agora inclui loja e forma de envio
            $chave = $horario['loja'] . '||' . $horario['forma_envio'];
            $horariosMap[$chave] = substr($horario['horario_corte'], 0, 5); // HH:MM
        }
    }
    
    // Inicializar contadores
    $totalPedidos = 0;
    $totalAguardando = 0;
    $totalSeparados = 0;
    $totalEmbalados = 0;
    $totalEmSeparacao = 0;
    $lojas = [];
    $horariosEntrega = [];
    
    // Processar cada separação
    foreach ($separacoes as $pedido) {
        $loja = $pedido['loja'] ?: 'Desconhecida';
        $formaEnvio = $pedido['formaEnvio'] ?: 'Desconhecido';
        $situacao = $pedido['situacao'];
        
        $totalPedidos++;
        
        // Inicializar estrutura da loja se não existir
        if (!isset($lojas[$loja])) {
            $lojas[$loja] = [];
        }
        
        if (!isset($lojas[$loja][$formaEnvio])) {
            $lojas[$loja][$formaEnvio] = [
                'aguardando' => 0,
                'separados' => 0,
                'embalados' => 0,
                'emSeparacao' => 0,
                'total' => 0
            ];
            
            // Usar horário de corte cadastrado se disponível (loja + forma de envio)
            $chaveHorario = $loja . '||' . $formaEnvio;
            $horariosEntrega["{$loja}||{$formaEnvio}"] = $horariosMap[$chaveHorario] ?? '';
        }
        
        // Contar por situação
        switch ($situacao) {
            case '1':
                $totalAguardando++;
                $lojas[$loja][$formaEnvio]['aguardando']++;
                break;
            case '2':
                $totalSeparados++;
                $lojas[$loja][$formaEnvio]['separados']++;
                break;
            case '3':
                $totalEmbalados++;
                $lojas[$loja][$formaEnvio]['embalados']++;
                break;
            case '4':
                $totalEmSeparacao++;
                $lojas[$loja][$formaEnvio]['emSeparacao']++;
                break;
        }
        
        $lojas[$loja][$formaEnvio]['total']++;
    }
    
    // Calcular pendentes para cada forma de envio
    foreach ($lojas as $loja => &$formasEnvio) {
        foreach ($formasEnvio as $forma => &$dados) {
            $dados['pendentes'] = $dados['total'] - $dados['embalados'];
        }
    }
    
    // Preparar resposta
    $response = [
        'success' => true,
        'data' => [
            'totais' => [
                'totalPedidos' => $totalPedidos,
                'totalAguardando' => $totalAguardando,
                'totalSeparados' => $totalSeparados,
                'totalEmbalados' => $totalEmbalados,
                'totalEmSeparacao' => $totalEmSeparacao,
                'totalPendentes' => $totalPedidos - $totalEmbalados
            ],
            'lojas' => $lojas,
            'horariosEntrega' => $horariosEntrega
        ]
    ];
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Erro ao buscar dados: ' . $e->getMessage()
    ]);
}
?>