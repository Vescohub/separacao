// horarios_corte_script.js - JavaScript para gerenciar horários de corte com suporte a lojas

class HorariosCorteManager {
    constructor() {
        this.apiUrl = '../services/horarios_corte_api.php';
        this.editingId = null;
        this.currentFilter = null;
        this.init();
    }

    init() {
        this.bindEvents();
        this.loadLojas();
        this.loadFormasEnvio();
        this.loadHorarios();
    }

    bindEvents() {
        // Formulário
        document.getElementById('horario-form').addEventListener('submit', (e) => {
            e.preventDefault();
            this.salvarHorario();
        });

        // Botão cancelar
        document.getElementById('btn-cancelar').addEventListener('click', () => {
            this.cancelarEdicao();
        });

        // Filtro por loja
        document.getElementById('filtro-loja').addEventListener('change', (e) => {
            this.currentFilter = e.target.value || null;
            this.loadHorarios();
        });

        // Limpar filtros
        document.getElementById('btn-limpar-filtros').addEventListener('click', () => {
            document.getElementById('filtro-loja').value = '';
            this.currentFilter = null;
            this.loadHorarios();
        });
    }

    async loadLojas() {
        try {
            const response = await fetch(`${this.apiUrl}?action=lojas`);
            const result = await response.json();

            if (result.success) {
                // Atualizar select de loja no formulário
                const selectLoja = document.getElementById('loja');
                while (selectLoja.children.length > 1) {
                    selectLoja.removeChild(selectLoja.lastChild);
                }

                // Atualizar filtro de loja
                const filtroLoja = document.getElementById('filtro-loja');
                while (filtroLoja.children.length > 1) {
                    filtroLoja.removeChild(filtroLoja.lastChild);
                }

                result.data.forEach(loja => {
                    // Adicionar ao select do formulário
                    const option1 = document.createElement('option');
                    option1.value = loja;
                    option1.textContent = loja;
                    selectLoja.appendChild(option1);

                    // Adicionar ao filtro
                    const option2 = document.createElement('option');
                    option2.value = loja;
                    option2.textContent = loja;
                    filtroLoja.appendChild(option2);
                });

                // Adicionar opção para nova loja
                const optionNova = document.createElement('option');
                optionNova.value = '__nova__';
                optionNova.textContent = '+ Nova Loja';
                selectLoja.appendChild(optionNova);

                // Event listener para nova loja
                selectLoja.addEventListener('change', (e) => {
                    if (e.target.value === '__nova__') {
                        const novaLoja = prompt('Digite o nome da nova loja:');
                        if (novaLoja && novaLoja.trim()) {
                            const newOption = document.createElement('option');
                            newOption.value = novaLoja.trim();
                            newOption.textContent = novaLoja.trim();
                            selectLoja.insertBefore(newOption, optionNova);
                            selectLoja.value = novaLoja.trim();
                        } else {
                            selectLoja.value = '';
                        }
                    }
                });
            }
        } catch (error) {
            console.error('Erro ao carregar lojas:', error);
        }
    }

    async loadFormasEnvio() {
        try {
            const response = await fetch(`${this.apiUrl}?action=formas_envio`);
            const result = await response.json();

            if (result.success) {
                const select = document.getElementById('forma-envio');
                
                // Limpar opções existentes (exceto a primeira)
                while (select.children.length > 1) {
                    select.removeChild(select.lastChild);
                }

                // Adicionar formas de envio
                result.data.forEach(forma => {
                    const option = document.createElement('option');
                    option.value = forma;
                    option.textContent = forma;
                    select.appendChild(option);
                });

                // Adicionar opção para nova forma de envio
                const optionNova = document.createElement('option');
                optionNova.value = '__nova__';
                optionNova.textContent = '+ Nova Forma de Envio';
                select.appendChild(optionNova);

                // Event listener para nova forma de envio
                select.addEventListener('change', (e) => {
                    if (e.target.value === '__nova__') {
                        const novaForma = prompt('Digite o nome da nova forma de envio:');
                        if (novaForma && novaForma.trim()) {
                            const newOption = document.createElement('option');
                            newOption.value = novaForma.trim();
                            newOption.textContent = novaForma.trim();
                            select.insertBefore(newOption, optionNova);
                            select.value = novaForma.trim();
                        } else {
                            select.value = '';
                        }
                    }
                });
            }
        } catch (error) {
            console.error('Erro ao carregar formas de envio:', error);
        }
    }

    async loadHorarios() {
        try {
            let url = `${this.apiUrl}?action=list`;
            if (this.currentFilter) {
                url += `&loja=${encodeURIComponent(this.currentFilter)}`;
            }

            const response = await fetch(url);
            const result = await response.json();

            const container = document.getElementById('horarios-container');

            if (result.success) {
                if (result.data.length === 0) {
                    const filterText = this.currentFilter ? ` para a loja "${this.currentFilter}"` : '';
                    container.innerHTML = `<p style="text-align: center; color: #ccc;">Nenhum horário cadastrado${filterText}.</p>`;
                    return;
                }

                const table = this.createHorariosTable(result.data);
                container.innerHTML = '';
                container.appendChild(table);
            } else {
                container.innerHTML = `<div class="error">Erro ao carregar horários: ${result.error}</div>`;
            }
        } catch (error) {
            console.error('Erro ao carregar horários:', error);
            document.getElementById('horarios-container').innerHTML = 
                '<div class="error">Erro ao carregar horários. Verifique sua conexão.</div>';
        }
    }

    createHorariosTable(horarios) {
        const table = document.createElement('table');
        
        table.innerHTML = `
            <thead>
                <tr>
                    <th>Loja</th>
                    <th>Forma de Envio</th>
                    <th>Horário de Corte</th>
                    <th>Status</th>
                    <th>Última Atualização</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody></tbody>
        `;

        const tbody = table.querySelector('tbody');

        horarios.forEach(horario => {
            const row = document.createElement('tr');
            
            const statusClass = horario.ativo == 1 ? 'status-ativo' : 'status-inativo';
            const statusText = horario.ativo == 1 ? 'Ativo' : 'Inativo';
            
            const dataAtualizacao = new Date(horario.data_atualizacao).toLocaleString('pt-BR');
            
            row.innerHTML = `
                <td><span class="loja-badge">${horario.loja}</span></td>
                <td>${horario.forma_envio}</td>
                <td>${horario.horario_corte.substring(0, 5)}</td>
                <td><span class="${statusClass}">${statusText}</span></td>
                <td>${dataAtualizacao}</td>
                <td>
                    <div class="actions">
                        <button class="btn btn-primary btn-small" onclick="horariosManager.editarHorario(${horario.id})">
                            Editar
                        </button>
                        <button class="btn btn-secondary btn-small" onclick="horariosManager.toggleStatus(${horario.id}, ${horario.ativo})">
                            ${horario.ativo == 1 ? 'Desativar' : 'Ativar'}
                        </button>
                        <button class="btn btn-danger btn-small" onclick="horariosManager.removerHorario(${horario.id})">
                            Remover
                        </button>
                    </div>
                </td>
            `;
            
            tbody.appendChild(row);
        });

        return table;
    }

    async salvarHorario() {
        const loja = document.getElementById('loja').value;
        const formaEnvio = document.getElementById('forma-envio').value;
        const horarioCorte = document.getElementById('horario-corte').value;
        const ativo = document.getElementById('ativo').value === '1';

        if (!loja || !formaEnvio || !horarioCorte) {
            this.showMessage('Por favor, preencha todos os campos obrigatórios.', 'error');
            return;
        }

        const data = {
            loja: loja,
            forma_envio: formaEnvio,
            horario_corte: horarioCorte,
            ativo: ativo
        };

        try {
            let response;
            
            if (this.editingId) {
                // Atualizar existente
                data.id = this.editingId;
                response = await fetch(this.apiUrl, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(data)
                });
            } else {
                // Criar novo
                response = await fetch(this.apiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(data)
                });
            }

            const result = await response.json();

            if (result.success) {
                this.showMessage(result.message, 'success');
                this.resetForm();
                this.loadHorarios();
                this.loadLojas(); // Recarregar para incluir nova loja se foi criada
                this.loadFormasEnvio(); // Recarregar para incluir nova forma se foi criada
            } else {
                this.showMessage(result.error, 'error');
            }
        } catch (error) {
            console.error('Erro ao salvar horário:', error);
            this.showMessage('Erro ao salvar horário. Verifique sua conexão.', 'error');
        }
    }

    async editarHorario(id) {
        try {
            // Buscar dados do horário
            const response = await fetch(`${this.apiUrl}?action=list`);
            const result = await response.json();

            if (result.success) {
                const horario = result.data.find(h => h.id == id);
                if (horario) {
                    // Preencher formulário
                    document.getElementById('loja').value = horario.loja;
                    document.getElementById('forma-envio').value = horario.forma_envio;
                    document.getElementById('horario-corte').value = horario.horario_corte.substring(0, 5);
                    document.getElementById('ativo').value = horario.ativo;

                    // Marcar como editando
                    this.editingId = id;
                    document.getElementById('btn-salvar').textContent = 'Atualizar Horário';
                    document.getElementById('btn-cancelar').style.display = 'inline-block';

                    // Desabilitar seleção de loja e forma de envio
                    document.getElementById('loja').disabled = true;
                    document.getElementById('forma-envio').disabled = true;
                }
            }
        } catch (error) {
            console.error('Erro ao carregar horário para edição:', error);
            this.showMessage('Erro ao carregar dados do horário.', 'error');
        }
    }

    async toggleStatus(id, currentStatus) {
        const newStatus = currentStatus == 1 ? 0 : 1;
        const action = newStatus == 1 ? 'ativar' : 'desativar';
        
        if (!confirm(`Tem certeza que deseja ${action} este horário?`)) {
            return;
        }

        try {
            const response = await fetch(this.apiUrl, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    id: id,
                    horario_corte: '00:00:00', // Será ignorado, mas é obrigatório na validação
                    ativo: newStatus == 1
                })
            });

            const result = await response.json();

            if (result.success) {
                this.showMessage(`Horário ${action === 'ativar' ? 'ativado' : 'desativado'} com sucesso.`, 'success');
                this.loadHorarios();
            } else {
                this.showMessage(result.error, 'error');
            }
        } catch (error) {
            console.error('Erro ao alterar status:', error);
            this.showMessage('Erro ao alterar status do horário.', 'error');
        }
    }

    async removerHorario(id) {
        if (!confirm('Tem certeza que deseja remover este horário? Esta ação não pode ser desfeita.')) {
            return;
        }

        try {
            const response = await fetch(this.apiUrl, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ id: id })
            });

            const result = await response.json();

            if (result.success) {
                this.showMessage('Horário removido com sucesso.', 'success');
                this.loadHorarios();
            } else {
                this.showMessage(result.error, 'error');
            }
        } catch (error) {
            console.error('Erro ao remover horário:', error);
            this.showMessage('Erro ao remover horário.', 'error');
        }
    }

    cancelarEdicao() {
        this.resetForm();
    }

    resetForm() {
        document.getElementById('horario-form').reset();
        this.editingId = null;
        document.getElementById('btn-salvar').textContent = 'Salvar Horário';
        document.getElementById('btn-cancelar').style.display = 'none';
        document.getElementById('loja').disabled = false;
        document.getElementById('forma-envio').disabled = false;
    }

    showMessage(message, type) {
        const container = document.getElementById('message-container');
        container.innerHTML = `<div class="${type}">${message}</div>`;
        
        // Remover mensagem após 5 segundos
        setTimeout(() => {
            container.innerHTML = '';
        }, 5000);
    }
}

// Inicializar quando a página carregar
let horariosManager;
document.addEventListener('DOMContentLoaded', function() {
    horariosManager = new HorariosCorteManager();
});

