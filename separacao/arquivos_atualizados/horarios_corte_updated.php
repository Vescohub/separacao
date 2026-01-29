<?php
// horarios_corte.php - Página para gerenciar horários de corte com suporte a lojas
session_start();

// Verificar se o usuário está logado
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ../public/login.php');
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
    <link rel="stylesheet" href="../assets/css/main.css">
</head>
<body class="page">
    <header class="page__header">
        <div class="container">
            <div class="header">
                <h1>Horários de Corte por Loja</h1>
                <nav class="nav-links">
                    <a href="dashboard_updated.php">Dashboard</a>
                    <span>Bem-vindo, <?php echo htmlspecialchars($nomeUsuario); ?></span>
                    <a href="../services/logout.php" class="btn-logout">Sair</a>
                </nav>
            </div>
        </div>
    </header>

    <main class="page__main">
        <div class="container">
            <!-- Seção de Filtros -->
            <section class="filter-section">
                <h3>Filtros</h3>
                <form class="form">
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
                </form>
            </section>
            
            <!-- Seção do Formulário -->
            <section class="form-section">
                <h2>Cadastrar/Editar Horário de Corte</h2>
                <div id="message-container"></div>
                
                <form id="horario-form" class="form">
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
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary" id="btn-salvar">
                            Salvar Horário
                        </button>
                        <button type="button" class="btn btn-secondary" id="btn-cancelar" style="display: none;">
                            Cancelar
                        </button>
                    </div>
                </form>
            </section>
            
            <!-- Seção da Tabela -->
            <section class="table-section">
                <h2>Horários Cadastrados</h2>
                <div id="horarios-container" class="loading">
                    <div class="loading-spinner"></div>
                    Carregando horários...
                </div>
            </section>
        </div>
    </main>
    
    <script src="../services/horarios_corte_script.js"></script>
</body>
</html>

