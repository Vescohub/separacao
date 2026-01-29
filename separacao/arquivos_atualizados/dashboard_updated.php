<?php
// dashboard.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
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
    <title>Controle de Pedidos - Dashboard</title>
    <link rel="stylesheet" href="../assets/css/main.css">
</head>
<body class="page">
    <div class="page">
      <header class="page__header">
        <div class="container header">
          <h1>Dashboard</h1>
          <button id="btnToggleSidebar" class="btn btn-outline btn-icon-only" aria-label="Abrir/fechar menu">☰</button>
        </div>
      </header>
    
      <main class="page__main">
        <div class="container layout-sidebar" id="layout">
          
          <!-- Sidebar retrátil com agenda -->
          <aside class="sidebar" id="sidebar">
            <section class="card">
              <header class="card__header">
                <h3 class="card__title">Agenda do dia</h3>
              </header>
              <div class="card__body">
                <ul class="list">
                  <!-- Renderize seus compromissos via JS -->
                  <li>09:00 — Separações</li>
                  <li>11:00 — Coletas</li>
                  <li>14:00 — Envios Full</li>
                </ul>
              </div>
            </section>
          </aside>
    
          <!-- Conteúdo principal -->
          <section class="layout-sidebar__main">
            <!-- Métricas -->
            <div class="card-grid card-grid--4 mb-4" id="metricBoxes">
              <div class="box aguardando">
                <h3>Aguardando</h3>
                <h2 id="kpiAguardando">0</h2>
              </div>
              <div class="box em-separacao">
                <h3>Em Separação</h3>
                <h2 id="kpiEmSeparacao">0</h2>
              </div>
              <div class="box separado">
                <h3>Separados</h3>
                <h2 id="kpiSeparados">0</h2>
              </div>
              <div class="box embalado">
                <h3>Embalados</h3>
                <h2 id="kpiEmbalados">0</h2>
              </div>
            </div>
    
            <!-- Tabela principal (sem scrollbar interno) -->
            <section class="table-container table-responsive table-responsive--mobile">
              <h2>Pacotes</h2>
              <table id="tabelaPacotes" class="table table--striped">
                <thead>
                  <tr>
                    <th>Pedido</th>
                    <th>Cliente</th>
                    <th>Status</th>
                    <th>Loja</th>
                    <th>Atualizado</th>
                  </tr>
                </thead>
                <tbody>
                  <!-- Linhas via JS -->
                </tbody>
              </table>
            </section>
          </section>
        </div>
      </main>
    </div>
    <header class="page__header">
        <div class="container">
            <div class="header">
                <h1>Controle de Pedidos</h1>
                <nav class="nav-links">
                    <a href="horarios_corte.php">Editar Horários de Corte</a>
                    <span>Bem-vindo, <?php echo htmlspecialchars($nomeUsuario); ?></span>
                    <a href="../services/logout.php" class="btn-logout">Sair</a>
                </nav>
            </div>
        </div>
    </header>

    <main class="page__main">
        <div class="container">
            <!-- Controle de Operadores -->
            <div class="operadores-control">
                <label for="operadores">Operadores:</label>
                <select id="operadores">
                    <option value="1" selected>1</option>
                    <option value="2">2</option>
                    <option value="3">3</option>
                    <option value="4">4</option>
                    <option value="5">5</option>
                    <option value="6">6</option>
                    <option value="7">7</option>
                    <option value="8">8</option>
                    <option value="9">9</option>
                    <option value="10">10</option>
                </select>
            </div>

            <!-- Layout Principal do Dashboard -->
            <div class="dashboard">
                <!-- Sidebar com Resumo e Agenda -->
                <aside class="sidebar">
                    <h2>Resumo de Pedidos</h2>
                    <p>Total de Pedidos</p>
                    <h1 id="totalPedidos">0</h1>
                    <div class="grid">
                        <!-- Caixas de Métricas -->
                        <div class="box aguardando">
                            <h3>Total Aguardando Separação</h3>
                            <h2 id="totalAguardando">0</h2>
                        </div>
    
                        <div class="box em-separacao">
                            <h3>Total Em Separação</h3>
                            <h2 id="totalEmSeparacao">0</h2>
                        </div>
    
                        <div class="box separado">
                            <h3>Total Separados</h3>
                            <h2 id="totalSeparados">0</h2>
                        </div>
    
                        <div class="box pendentes">
                            <h3>Total Pendentes</h3>
                            <h2 id="totalPendentes">0</h2>
                        </div>
    
                        <div class="box embalado">
                            <h3>Total Embalados</h3>
                            <h2 id="totalEmbalados">0</h2>
                        </div>
                    </div>

                    <h2>Agenda do Dia</h2>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Horário</th>
                                    <th>Evento</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="agendaTable">
                                <tr>
                                    <td>08:00</td>
                                    <td>Início Separação</td>
                                    <td><button class="check-button" data-key="check-0800-inicio-separacao"></button>
                                    </td>
                                </tr>
                                <tr>
                                    <td>08:30</td>
                                    <td>Início Empacotamento</td>
                                    <td><button class="check-button" data-key="check-0830-inicio-separacao"></button>
                                    </td>
                                </tr>
                                <tr>
                                    <td>10:00</td>
                                    <td>Fim Separação</td>
                                    <td><button class="check-button" data-key="check-1000-fim-separacao"></button></td>
                                </tr>
                                <tr>
                                    <td>11:00</td>
                                    <td>Fim ML Flex</td>
                                    <td><button class="check-button" data-key="check-1100-fim-ml-flex"></button></td>
                                </tr>
                                <tr>
                                    <td>12:00</td>
                                    <td>Fim Mercado Livre</td>
                                    <td><button class="check-button" data-key="check-1200-fim-mercado-livre"></button>
                                    </td>
                                </tr>
                                <tr>
                                    <td>13:00</td>
                                    <td>Início 2 ML</td>
                                    <td><button class="check-button" data-key="check-1300-inicio-2-ml"></button></td>
                                </tr>
                                <tr>
                                    <td>13:20</td>
                                    <td>Levar Pacotes ML</td>
                                    <td><button class="check-button" data-key="check-1320-levar-pacotes-ml"></button>
                                    </td>
                                </tr>
                                <tr>
                                    <td>15:30</td>
                                    <td>Levar Shopee</td>
                                    <td><button class="check-button" data-key="check-1530-levar-shopee"></button></td>
                                </tr>
                                <tr>
                                    <td>17:30</td>
                                    <td>Organização Área</td>
                                    <td><button class="check-button" data-key="check-1730-organizacao-area"></button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="last-update" id="lastUpdate">
                        Última atualização: --:--
                    </div>
                </aside>

                <!-- Área de Conteúdo Principal -->
                <section class="content">

                    <!-- Container de Dados por Loja -->
                    <div class="table-container">
                        <h2>Resumo por Loja</h2>
                        <div id="lojasContainer" class="loading">
                            <div class="loading-spinner"></div>
                            Carregando dados...
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </main>

    <!-- Scripts -->
    <script>
        console.log('Console do navegador está visível — teste inline');
        window.addEventListener('error', e => console.error('Erro global capturado:', e.message));
        window.addEventListener('unhandledrejection', e => console.error('Promise rejeitada não tratada:', e.reason));

        // Atualizar timestamp da última atualização
        function updateLastUpdateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('pt-BR', {
                hour: '2-digit',
                minute: '2-digit'
            });
            const lastUpdateElement = document.getElementById('lastUpdate');
            if (lastUpdateElement) {
                lastUpdateElement.textContent = `Última atualização: ${timeString}`;
            }
        }

        // Atualizar timestamp inicial
        updateLastUpdateTime();
    </script>
    <script src="../assets/horarios_corte_script.js"></script>
    <script src="../assets/dashboard_script.js"></script>
</body>

</html>