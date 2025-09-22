-- Sistema de Lembrete de Medicamentos - Multi-Empresa (SaaS)
-- Estrutura para MySQL com suporte a emojis (utf8mb4)
-- 
-- IMPORTANTE: Execute antes de criar as tabelas:
-- ALTER DATABASE sql_medicamentos CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Tabela de empresas
CREATE TABLE empresas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome_empresa VARCHAR(100) NOT NULL,
    email_empresa VARCHAR(100),
    telefone VARCHAR(20),
    endereco TEXT,
    token_cadastro VARCHAR(100) UNIQUE NOT NULL,
    ativa BOOLEAN DEFAULT TRUE,
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de usuários
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    nome_completo VARCHAR(100),
    whatsapp VARCHAR(20),
    nivel_acesso INT DEFAULT 3, -- 1=admin_master, 2=empresa, 3=usuario
    empresa_id INT NULL,
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE SET NULL
);

-- Tabela de medicamentos
CREATE TABLE medicamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INTEGER NOT NULL,
    nome_medicamento VARCHAR(100) NOT NULL,
    tipo VARCHAR(20) CHECK (tipo IN ('continuo', 'periodo')) NOT NULL,
    dosagem VARCHAR(50) NOT NULL,
    quantidade_total INTEGER DEFAULT 0,
    quantidade_atual INTEGER DEFAULT 0,
    data_inicio DATE,
    data_fim DATE,
    observacoes TEXT,
    ativo BOOLEAN DEFAULT TRUE,
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Tabela de horários de uso
CREATE TABLE horarios_medicamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    medicamento_id INTEGER NOT NULL,
    horario TIME NOT NULL,
    dias_semana VARCHAR(20) DEFAULT '1,2,3,4,5,6,7', -- 1=domingo, 7=sabado
    ativo BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (medicamento_id) REFERENCES medicamentos(id) ON DELETE CASCADE
);

-- Tabela de histórico de mensagens
CREATE TABLE historico_mensagens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INTEGER NOT NULL,
    medicamento_id INTEGER NOT NULL,
    tipo_mensagem VARCHAR(30) NOT NULL, -- 'lembrete', 'estoque_baixo'
    mensagem TEXT NOT NULL,
    status VARCHAR(20) DEFAULT 'pendente', -- 'pendente', 'enviado', 'erro'
    data_envio TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    telefone VARCHAR(20),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (medicamento_id) REFERENCES medicamentos(id) ON DELETE CASCADE
);

-- Tabela de controle de estoque
CREATE TABLE controle_estoque (
    id INT AUTO_INCREMENT PRIMARY KEY,
    medicamento_id INTEGER NOT NULL,
    quantidade_anterior INTEGER,
    quantidade_atual INTEGER,
    motivo VARCHAR(50), -- 'uso', 'reposicao', 'ajuste'
    data_movimentacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    observacoes TEXT,
    FOREIGN KEY (medicamento_id) REFERENCES medicamentos(id) ON DELETE CASCADE
);

-- Inserir admin master padrão (admin/password)
INSERT INTO usuarios (usuario, senha, nome_completo, nivel_acesso, empresa_id) 
VALUES ('admin', '$2y$10$.crF6p2wC1SW3EGHBz7qNOCPUiECYXfc/M7DK3sPu7X6vLP1mTcVq', 'Admin Master', 1, NULL);

-- Índices para performance
CREATE INDEX idx_medicamentos_usuario ON medicamentos(usuario_id);
CREATE INDEX idx_horarios_medicamento ON horarios_medicamentos(medicamento_id);
CREATE INDEX idx_mensagens_usuario ON historico_mensagens(usuario_id);
CREATE INDEX idx_estoque_medicamento ON controle_estoque(medicamento_id);