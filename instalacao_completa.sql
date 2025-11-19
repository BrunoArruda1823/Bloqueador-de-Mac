-- ===================================================
-- INSTALAÇÃO COMPLETA - CMTS Bloqueador
-- Scripts automatizados para configuração total
-- Data: 28/08/2025
-- ===================================================

-- 1. CRIAR USUÁRIO MYSQL (se não existir)
-- ===================================================
CREATE USER IF NOT EXISTS 'claro'@'localhost' IDENTIFIED BY 'Bas.arrud@21';
SELECT '✅ Usuário MySQL "claro" criado/verificado' AS Status;

-- 2. CRIAR BANCO DE DADOS
-- ===================================================
DROP DATABASE IF EXISTS bloqueador; -- Limpar versão anterior se existir
CREATE DATABASE bloqueador
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
SELECT '✅ Banco "bloqueador" criado com sucesso' AS Status;

-- 3. CONCEDER PERMISSÕES
-- ===================================================
GRANT ALL PRIVILEGES ON bloqueador.* TO 'claro'@'localhost';
FLUSH PRIVILEGES;
SELECT '✅ Permissões concedidas ao usuário "claro"' AS Status;

-- 4. USAR BANCO PARA CRIAR TABELAS
-- ===================================================
USE bloqueador;

-- Tabela: usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE,
    username VARCHAR(50) UNIQUE NOT NULL,
    senha_hash VARCHAR(255) NOT NULL,
    nivel_acesso ENUM('admin', 'operador', 'visualizar') NOT NULL DEFAULT 'admin',
    ativo BOOLEAN NOT NULL DEFAULT TRUE,
    ultimo_acesso DATETIME NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabela: comandos
CREATE TABLE comandos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    mac_address VARCHAR(17) NOT NULL,
    acao ENUM('bloqueio', 'desbloqueio') NOT NULL,
    data_hora DATETIME NOT NULL,
    cmts_ip VARCHAR(15) NOT NULL,
    cmts_name VARCHAR(50) DEFAULT 'Nao_Identificado',
    status ENUM('pendente', 'processando', 'sucesso', 'falha') NOT NULL DEFAULT 'pendente',
    tempo_execucao DECIMAL(5,2) NULL,

    criacao_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processamento_timestamp TIMESTAMP NULL,
    conclusao_timestamp TIMESTAMP NULL,

    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_data_hora (data_hora),
    INDEX idx_acao (acao),
    INDEX idx_status (status),
    INDEX idx_usuario (usuario_id),
    INDEX idx_mac (mac_address),
    INDEX idx_cmts_ip (cmts_ip)
);

-- Tabela: logs_cmts
CREATE TABLE logs_cmts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    comando_id INT NOT NULL,
    log TEXT NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (comando_id) REFERENCES comandos(id) ON DELETE CASCADE,
    INDEX idx_comando (comando_id),
    FULLTEXT idx_log_conteudo (log)
);

-- Tabela: sessoes_seguras
CREATE TABLE sessoes_seguras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(128) NOT NULL UNIQUE,
    usuario_id INT NULL,
    fingerprint TEXT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultimo_acesso TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    expira_em TIMESTAMP NULL,

    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_session_id (session_id),
    INDEX idx_usuario (usuario_id),
    INDEX idx_expira (expira_em)
);

-- Tabela: audit_log
CREATE TABLE audit_log (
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

-- 5. USUÁRIO ADMINISTRADOR
-- ===================================================
INSERT INTO usuarios (nome, email, username, senha_hash, nivel_acesso)
VALUES ('Administrador', 'admin@claro.com', 'admin', '$2y$10$DefaultHashParaAdmin123', 'admin');

-- 6. DADOS DE TESTE
-- ===================================================
INSERT INTO comandos (usuario_id, mac_address, acao, data_hora, cmts_ip, cmts_name, status)
VALUES
(1, 'AA:BB:CC:DD:EE:FF', 'bloqueio', NOW(), '189.6.1.218', 'CMTS-SP-001 (Cisco)', 'pendente'),
(1, 'FF:EE:DD:CC:BB:AA', 'desbloqueio', NOW() - INTERVAL 1 HOUR, '189.6.1.219', 'CMTS-RJ-002 (ARRIS)', 'sucesso');

-- Logs para os comandos de teste
INSERT INTO logs_cmts (comando_id, log)
SELECT id, CONCAT('Comando criado via instalação automática - ', NOW()) FROM comandos;

-- 7. PROCEDURES DE MANUTENÇÃO
-- ===================================================
DELIMITER $$

CREATE PROCEDURE limpa_sessoes_expiradas()
BEGIN
    DELETE FROM sessoes_seguras WHERE expira_em < NOW();
END$$

DELIMITER ;

-- 8. RESUMO DA INSTALAÇÃO
-- ===================================================
SELECT '🎉 INSTALAÇÃO CONCLUÍDA COM SUCESSO!' AS Status_Instalacao;
SELECT
    DATABASE() AS Banco_Criado,
    COUNT(*) AS Tabelas_Criadas,
    (SELECT COUNT(*) FROM usuarios) AS Usuarios_Criados,
    (SELECT COUNT(*) FROM comandos) AS Comandos_Exemplo
FROM information_schema.tables
WHERE table_schema = DATABASE();

COMMIT;

-- 9. INSTRUÇÕES FINAIS
-- ===================================================
SELECT '✅ PRÓXIMOS PASSOS:' AS Informacao;
SELECT '1. Arquivo .env criado com suas credenciais' AS Passo_1;
SELECT '2. Teste: http://localhost/bloqueador/diagnostico_sistema.php' AS Passo_2;
SELECT '3. Use: http://localhost/bloqueador/' AS Passo_3;
SELECT '4. phpMyAdmin: http://localhost/phpmyadmin' AS Passo_4;