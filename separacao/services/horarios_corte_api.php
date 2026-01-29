<?php
// horarios_corte_api.php - API para gerenciar horários de corte com suporte a lojas

session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Tratar requisições OPTIONS (CORS preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Incluir o modelo
require_once '../model/HorarioCorteModel.php';

// Verificar se o usuário está logado
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    http_response_code(401);
    echo json_encode(['error' => 'Usuário não autenticado']);
    exit;
}

$userId = $_SESSION['user_id'];
$horarioModel = new HorarioCorteModel();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            handleGet($horarioModel, $userId);
            break;
            
        case 'POST':
            handlePost($horarioModel, $userId);
            break;
            
        case 'PUT':
            handlePut($horarioModel, $userId);
            break;
            
        case 'DELETE':
            handleDelete($horarioModel, $userId);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Método não permitido']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Erro interno do servidor',
        'message' => $e->getMessage()
    ]);
}

/**
 * Manipula requisições GET
 */
function handleGet($horarioModel, $userId) {
    $action = $_GET['action'] ?? 'list';
    
    switch ($action) {
        case 'list':
            // Listar todos os horários do usuário, opcionalmente filtrar por loja
            $loja = $_GET['loja'] ?? null;
            $horarios = $horarioModel->getHorariosPorUsuario($userId, $loja);
            echo json_encode([
                'success' => true,
                'data' => $horarios
            ]);
            break;
            
        case 'formas_envio':
            // Listar formas de envio disponíveis
            $formas = $horarioModel->getFormasEnvioDisponiveis($userId);
            echo json_encode([
                'success' => true,
                'data' => $formas
            ]);
            break;
            
        case 'lojas':
            // Listar lojas disponíveis
            $lojas = $horarioModel->getLojasDisponiveis($userId);
            echo json_encode([
                'success' => true,
                'data' => $lojas
            ]);
            break;
            
        case 'get':
            // Buscar horário específico por loja e forma de envio
            $loja = $_GET['loja'] ?? '';
            $formaEnvio = $_GET['forma_envio'] ?? '';
            
            if (empty($loja) || empty($formaEnvio)) {
                http_response_code(400);
                echo json_encode(['error' => 'Loja e forma de envio são obrigatórias']);
                return;
            }
            
            $horario = $horarioModel->getHorarioPorLojaEFormaEnvio($userId, $loja, $formaEnvio);
            echo json_encode([
                'success' => true,
                'data' => $horario
            ]);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Ação não reconhecida']);
            break;
    }
}

/**
 * Manipula requisições POST (criar)
 */
function handlePost($horarioModel, $userId) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode(['error' => 'Dados JSON inválidos']);
        return;
    }
    
    $loja = $input['loja'] ?? '';
    $formaEnvio = $input['forma_envio'] ?? '';
    $horarioCorte = $input['horario_corte'] ?? '';
    $ativo = $input['ativo'] ?? true;
    
    // Validações
    if (empty($loja)) {
        http_response_code(400);
        echo json_encode(['error' => 'Loja é obrigatória']);
        return;
    }
    
    if (empty($formaEnvio)) {
        http_response_code(400);
        echo json_encode(['error' => 'Forma de envio é obrigatória']);
        return;
    }
    
    if (empty($horarioCorte)) {
        http_response_code(400);
        echo json_encode(['error' => 'Horário de corte é obrigatório']);
        return;
    }
    
    if (!$horarioModel->validarHorario($horarioCorte)) {
        http_response_code(400);
        echo json_encode(['error' => 'Formato de horário inválido. Use HH:MM ou HH:MM:SS']);
        return;
    }
    
    // Formatar horário
    $horarioFormatado = $horarioModel->formatarHorario($horarioCorte);
    
    // Salvar (criar ou atualizar)
    $resultado = $horarioModel->salvarHorario($userId, $loja, $formaEnvio, $horarioFormatado, $ativo);
    
    echo json_encode([
        'success' => true,
        'data' => $resultado,
        'message' => $resultado['action'] === 'created' ? 'Horário criado com sucesso' : 'Horário atualizado com sucesso'
    ]);
}

/**
 * Manipula requisições PUT (atualizar)
 */
function handlePut($horarioModel, $userId) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode(['error' => 'Dados JSON inválidos']);
        return;
    }
    
    $id = $input['id'] ?? 0;
    $horarioCorte = $input['horario_corte'] ?? '';
    $ativo = $input['ativo'] ?? true;
    
    // Validações
    if (empty($id)) {
        http_response_code(400);
        echo json_encode(['error' => 'ID é obrigatório']);
        return;
    }
    
    if (empty($horarioCorte)) {
        http_response_code(400);
        echo json_encode(['error' => 'Horário de corte é obrigatório']);
        return;
    }
    
    if (!$horarioModel->validarHorario($horarioCorte)) {
        http_response_code(400);
        echo json_encode(['error' => 'Formato de horário inválido. Use HH:MM ou HH:MM:SS']);
        return;
    }
    
    // Formatar horário
    $horarioFormatado = $horarioModel->formatarHorario($horarioCorte);
    
    // Atualizar
    $sucesso = $horarioModel->atualizarHorario($id, $userId, $horarioFormatado, $ativo);
    
    if ($sucesso) {
        echo json_encode([
            'success' => true,
            'message' => 'Horário atualizado com sucesso'
        ]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Horário não encontrado']);
    }
}

/**
 * Manipula requisições DELETE (remover)
 */
function handleDelete($horarioModel, $userId) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        // Tentar pegar ID da query string como fallback
        $id = $_GET['id'] ?? 0;
    } else {
        $id = $input['id'] ?? 0;
    }
    
    if (empty($id)) {
        http_response_code(400);
        echo json_encode(['error' => 'ID é obrigatório']);
        return;
    }
    
    $sucesso = $horarioModel->removerHorario($id, $userId);
    
    if ($sucesso) {
        echo json_encode([
            'success' => true,
            'message' => 'Horário removido com sucesso'
        ]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Horário não encontrado']);
    }
}
?>

