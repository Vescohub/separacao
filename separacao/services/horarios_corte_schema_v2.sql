-- Schema para sistema de horários de corte por forma de envio e por loja
-- Arquivo: horarios_corte_schema_v2.sql

-- Remover a tabela antiga se existir (apenas para desenvolvimento/teste)
-- DROP TABLE IF EXISTS horarios_corte;

CREATE TABLE IF NOT EXISTS horarios_corte (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    loja VARCHAR(255) NOT NULL, -- Nova coluna para diferenciar por loja
    forma_envio VARCHAR(255) NOT NULL,
    horario_corte TIME NOT NULL,
    ativo BOOLEAN DEFAULT TRUE,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Índices para otimização
    INDEX idx_usuario_loja_forma (usuario_id, loja, forma_envio),
    INDEX idx_ativo (ativo),
    
    -- Chave estrangeira para usuários
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    
    -- Constraint para evitar duplicatas por usuário, loja e forma de envio
    UNIQUE KEY unique_usuario_loja_forma (usuario_id, loja, forma_envio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Comentários sobre a estrutura:
-- id: Chave primária auto-incremento
-- usuario_id: Referência ao usuário (cada usuário pode ter seus próprios horários)
-- loja: Nome da loja (nova coluna para granularidade)
-- forma_envio: Nome da forma de envio (ex: "Mercado Livre", "Shopee", etc.)
-- horario_corte: Horário limite para essa forma de envio (formato TIME)
-- ativo: Flag para ativar/desativar um horário sem deletar
-- data_criacao/data_atualizacao: Controle de timestamps
-- Índices: Para otimizar consultas por usuário, loja e forma de envio
-- Constraint UNIQUE: Evita duplicatas de forma_envio por usuário e loja


