<?php
// horarios_corte.php - Página para gerenciar horários de corte com suporte a lojas
session_start();

// Verificar se o usuário está logado
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: login.php');
    exit;
}

$nomeUsuario = $_SESSION['usuario'] ?? 'Usuário';
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Horários de Corte - Controle de Pedidos</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #121212;
            color: white;
            margin: 0;
            padding: 20px;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            margin: 0;
        }
        
        .nav-links {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .nav-links a {
            color: #4de889;
            text-decoration: none;
            padding: 8px 16px;
            border: 1px solid #4de889;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .nav-links a:hover {
            background-color: #4de889;
            color: black;
        }
        
        .btn-logout {
            background-color: #f76430;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .form-section {
            background: #1e1e1e;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0px 0px 10px rgba(255, 255, 255, 0.1);
        }
        
        .form-section h2 {
            color: #4de889;
            margin-top: 0;
        }
        
        .form-group {
            display: flex;
            gap: 15px;
            align-items: end;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .form-field {
            display: flex;
            flex-direction: column;
            min-width: 200px;
        }
        
        .form-field label {
            margin-bottom: 5px;
            color: #ccc;
            font-weight: bold;
        }
        
        .form-field input, .form-field select {
            padding: 10px;
            border: 1px solid #444;
            border-radius: 5px;
            background-color: #2a2a2a;
            color: white;
            font-size: 14px;
        }
        
        .form-field input:focus, .form-field select:focus {
            outline: none;
            border-color: #4de889;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background-color: #4de889;
            color: black;
        }
        
        .btn-primary:hover {
            background-color: #3bc76a;
        }
        
        .btn-danger {
            background-color: #f76430;
            color: white;
        }
        
        .btn-danger:hover {
            background-color: #d54d1f;
        }
        
        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
        }
        
        .filter-section {
            background: #1e1e1e;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0px 0px 10px rgba(255, 255, 255, 0.1);
        }
        
        .filter-section h3 {
            color: #4de889;
            margin-top: 0;
            margin-bottom: 15px;
        }
        
        .table-section {
            background: #1e1e1e;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0px 0px 10px rgba(255, 255, 255, 0.1);
        }
        
        .table-section h2 {
            color: #4de889;
            margin-top: 0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            background: #2a2a2a;
            border-radius: 5px;
            overflow: hidden;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #444;
        }
        
        th {
            background-color: #333;
            color: #4de889;
            font-weight: bold;
        }
        
        .actions {
            display: flex;
            gap: 8px;
        }
        
        .btn-small {
            padding: 5px 10px;
            font-size: 12px;
        }
        
        .loading {
            text-align: center;
            color: #ccc;
            font-style: italic;
            padding: 20px;
        }
        
        .error, .success {
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
            text-align: center;
        }
        
        .error {
            background-color: #f76430;
            color: white;
        }
        
        .success {
            background-color: #4de889;
            color: black;
        }
        
        .status-ativo {
            color: #4de889;
            font-weight: bold;
        }
        
        .status-inativo {
            color: #f76430;
            font-weight: bold;
        }
        
        .loja-badge {
            background-color: #4de889;
            color: black;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .form-group {
                flex-direction: column;
            }
            
            .form-field {
                min-width: 100%;
            }
            
            .actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Horários de Corte por Loja</h1>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <span>Bem-vindo, <?php echo htmlspecialchars($nomeUsuario); ?></span>
                <a href="../services/logout.php" class="btn-logout">Sair</a>
            </div>
        </div>
        
        <!-- Filtros -->
        <div class="filter-section">
            <h3>Filtros</h3>
            <div class="form-group">
                <div class="form-field">
                    <label for="filtro-loja">Filtrar por Loja:</label>
                    <select id="filtro-loja">
                        <option value="">Todas as lojas</option>
                    </select>
                </div>
                <div class="form-field">
                    <button type="button" class="btn btn-secondary" id="btn-limpar-filtros">
                        Limpar Filtros
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Formulário para adicionar/editar horário -->
        <div class="form-section">
            <h2>Cadastrar/Editar Horário de Corte</h2>
            <div id="message-container"></div>
            
            <form id="horario-form">
                <div class="form-group">
                    <div class="form-field">
                        <label for="loja">Loja:</label>
                        <select id="loja" required>
                            <option value="">Selecione uma loja</option>
                        </select>
                    </div>
                    
                    <div class="form-field">
                        <label for="forma-envio">Forma de Envio:</label>
                        <select id="forma-envio" required>
                            <option value="">Selecione uma forma de envio</option>
                        </select>
                    </div>
                    
                    <div class="form-field">
                        <label for="horario-corte">Horário de Corte:</label>
                        <input type="time" id="horario-corte" required>
                    </div>
                    
                    <div class="form-field">
                        <label for="ativo">Status:</label>
                        <select id="ativo">
                            <option value="1">Ativo</option>
                            <option value="0">Inativo</option>
                        </select>
                    </div>
                    
                    <div class="form-field">
                        <button type="submit" class="btn btn-primary" id="btn-salvar">
                            Salvar Horário
                        </button>
                        <button type="button" class="btn btn-secondary" id="btn-cancelar" style="display: none;">
                            Cancelar
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Tabela de horários cadastrados -->
        <div class="table-section">
            <h2>Horários Cadastrados</h2>
            <div id="horarios-container" class="loading">Carregando horários...</div>
        </div>
    </div>
    
    <script src="../assets/script/horarios_corte_script.js"></script>
</body>
</html>

