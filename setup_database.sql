-- ===================================================
-- Script de Criação do Banco CMTS
-- Sistema de Controle CMTS Claro Telecom
-- Execute este script no phpMyAdmin ou MySQL
-- Data: 28/08/2025
-- ===================================================

-- ===================================================
-- Configuração específica para usuário claro
-- Dados fornecidos pelo cliente:
-- Banco: bloqueador, Usuário: claro, Senha: Bas.arrud@21
-- ===================================================

-- Criar usuário MySQL se não existir
CREATE USER IF NOT EXISTS 'claro'@'localhost' IDENTIFIED BY 'Bas.arrud@21';

-- Criar banco de dados se não existir
CREATE DATABASE IF NOT EXISTS bloqueador
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Dar todas as permissões do banco para o usuário
GRANT ALL PRIVILEGES ON bloqueador.* TO 'claro'@'localhost';

-- Aplicar mudanças de permissões
FLUSH PRIVILEGES;

-- Usar o banco
USE bloqueador;

-- ===================================================
-- Tabela: usuarios
-- ===================================================

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE,
    username VARCHAR(50) UNIQUE NOT NULL,
    senha_hash VARCHAR(255) NOT NULL,
    nivel_acesso ENUM('admin', 'operador', 'visualizar') NOT NULL DEFAULT 'operador',
    ativo BOOLEAN NOT NULL DEFAULT TRUE,
    ultimo_acesso DATETIME NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_ativo (ativo)
);

-- ===================================================
-- Tabela: comandos
-- ===================================================

CREATE TABLE IF NOT EXISTS comandos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    usuario_ssh VARCHAR(50) NULL, -- Usuário SSH que conectou ao CMTS
    mac_address VARCHAR(17) NOT NULL, -- Formato: AA:BB:CC:DD:EE:FF ou AABB.CCDD.EEFF
    acao ENUM('bloqueio', 'desbloqueio') NOT NULL,
    data_hora DATETIME NOT NULL,
    cmts_ip VARCHAR(15) NOT NULL,
    cmts_name VARCHAR(50) DEFAULT 'Nao_Identificado',
    status ENUM('pendente', 'processando', 'sucesso', 'falha') NOT NULL DEFAULT 'pendente',
    tempo_execucao DECIMAL(5,2) NULL, -- Tempo em segundos

    criacao_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processamento_timestamp TIMESTAMP NULL,
    conclusao_timestamp TIMESTAMP NULL,

    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_data_hora (data_hora),
    INDEX idx_acao (acao),
    INDEX idx_status (status),
    INDEX idx_usuario (usuario_id),
    INDEX idx_mac (mac_address),
    INDEX idx_cmts_ip (cmts_ip),
    INDEX idx_usuario_ssh (usuario_ssh)
);

-- ===================================================
-- Tabela: logs_cmts (logs detalhados dos comandos)
-- ===================================================

CREATE TABLE IF NOT EXISTS logs_cmts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    comando_id INT NOT NULL,
    log TEXT NOT NULL,

    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (comando_id) REFERENCES comandos(id) ON DELETE CASCADE,
    INDEX idx_comando (comando_id),
    FULLTEXT idx_log_conteudo (log)
);

-- ===================================================
-- Tabela: sessoes_seguras
-- ===================================================

CREATE TABLE IF NOT EXISTS sessoes_seguras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(128) NOT NULL UNIQUE,
    usuario_id INT NULL,
    fingerprint TEXT NULL, -- Hash da sessão para validação
    ip_address VARCHAR(45) NULL, -- Suporte IPv6
    user_agent TEXT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultimo_acesso TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    expira_em TIMESTAMP NULL,

    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_session_id (session_id),
    INDEX idx_usuario (usuario_id),
    INDEX idx_expira (expira_em)
);

-- ===================================================
-- Tabela: audit_log (Auditoria geral do sistema)
-- ===================================================

CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NULL,
    acao VARCHAR(50) NOT NULL,
    tabela_afetada VARCHAR(50) NULL,
    registro_id INT NULL,
    descricao TEXT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,

    data_hora TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_acao (acao),
    INDEX idx_data_hora (data_hora),
    INDEX idx_usuario_audit (usuario_id)
);

-- ===================================================
-- PROCEDURES E TRIGGERS
-- ===================================================

-- Trigger para atualizar timestamp de conclusão
DELIMITER $$

CREATE TRIGGER atualiza_conclusao
    BEFORE UPDATE ON comandos
    FOR EACH ROW
BEGIN
    IF NEW.status != OLD.status AND NEW.status IN ('sucesso', 'falha') THEN
        SET NEW.conclusao_timestamp = CURRENT_TIMESTAMP;
    END IF;
END$$

-- Procedure para limpar sessões expiradas
CREATE PROCEDURE limpa_sessoes_expiradas()
BEGIN
    DELETE FROM sessoes_seguras
    WHERE expira_em < NOW();
END$$

DELIMITER ;

-- ===================================================
-- USUÁRIO PADRÃO PARA TESTES
-- ===================================================

-- Criar usuário padrão para desenvolvimento
-- SENHA: admin123 (alterar em produção!)
INSERT INTO usuarios (nome, email, username, senha_hash, nivel_acesso)
VALUES ('Administrador', 'admin@claro.com', 'admin', '$2y$10$r.JQKjHQKQJqKQJqKQJqKOqKJqKJqKJqKJqKJqKJqKJqKJqKJqKJq', 'admin')
ON DUPLICATE KEY UPDATE
    nome = VALUES(nome),
    email = VALUES(email);

-- ===================================================
-- DADOS DE EXEMPLO PARA TESTE
-- ===================================================

-- Inserir dados de exemplo (opcional)
INSERT INTO comandos (usuario_id, mac_address, acao, data_hora, cmts_ip, cmts_name, status)
VALUES
(1, 'AA:BB:CC:DD:EE:FF', 'bloqueio', NOW() - INTERVAL 2 DAY, '189.6.1.218', 'CMTS-SP-001', 'sucesso'),
(1, 'FF:EE:DD:CC:BB:AA', 'desbloqueio', NOW() - INTERVAL 1 DAY, '189.6.1.219', 'CMTS-RJ-002', 'sucesso'),
(1, '12:34:56:78:9A:BC', 'bloqueio', NOW() - INTERVAL 12 HOUR, '189.6.1.220', 'CMTS-RS-003', 'pendente')
ON DUPLICATE KEY UPDATE
    status = VALUES(status);

-- ===================================================
-- LOG DE INICIALIZAÇÃO
-- ===================================================

INSERT INTO logs_cmts (comando_id, log)
SELECT id, 'Sistema inicializado - Database criado com sucesso em ' + NOW()
FROM comandos WHERE id IN (1, 2, 3);

-- ===================================================
-- PERMISSÕES RECOMENDADAS
-- ===================================================

/*
-- Para um servidor dedicado, crie usuário específico:
CREATE USER 'cmts_user'@'localhost' IDENTIFIED BY 'SuaSenhaSuperForteAqui123!';
GRANT ALL PRIVILEGES ON claro_cmts.* TO 'cmts_user'@'localhost';
FLUSH PRIVILEGES;

-- Para limitar privilégios (mais seguro):
GRANT SELECT, INSERT, UPDATE, DELETE ON claro_cmts.* TO 'cmts_user'@'localhost';
GRANT CREATE, DROP, INDEX, ALTER ON claro_cmts.* TO 'cmts_user'@'localhost';
FLUSH PRIVILEGES;
*/

-- ===================================================
-- INDEXES ADICIONAIS PARA PERFORMANCE
-- ===================================================

-- Index composto para consultas frequentes
CREATE INDEX idx_comandos_data_status ON comandos(data_hora, status);
CREATE INDEX idx_logs_data ON logs_cmts(criado_em);

-- ===================================================
-- LIMPEZA PROGRAMADA (EXECUTAR MENSALMENTE)
-- ===================================================

/*
-- Comando para manutenção mensal (remover dados muito antigos):
DELETE FROM logs_cmts
WHERE criado_em < DATE_SUB(NOW(), INTERVAL 1 MONTH);

-- Otimizar tabelas após limpeza:
OPTIMIZE TABLE comandos, logs_cmts, audit_log;
*/

-- ===================================================
-- CONCLUSÃO
-- ===================================================

-- Mostrar informações do banco criado
SELECT
    'Banco criado com sucesso!' as Status,
    DATABASE() as Nome_Banco,
    COUNT(*) as Total_Tabelas
FROM information_schema.tables
WHERE table_schema = DATABASE();

COMMIT;