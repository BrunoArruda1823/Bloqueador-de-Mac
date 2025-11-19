-- ===================================================
-- CRIAÇÃO DA TABELA DE CMTS CONHECIDOS
-- Esta tabela armazena IPs e nomes de CMTS para autocomplete
-- Data: 19/11/2025
-- ===================================================

USE bloqueador;

-- Tabela: cmts_conhecidos
CREATE TABLE IF NOT EXISTS cmts_conhecidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(15) NOT NULL UNIQUE,
    nome_cmts VARCHAR(100) NOT NULL,
    tipo_cmts ENUM('cisco', 'arris') NULL,
    primeira_conexao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultima_conexao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    total_comandos_executados INT DEFAULT 0,
    status ENUM('ativo', 'inativo', 'desconhecido') DEFAULT 'desconhecido',
    
    INDEX idx_ip_address (ip_address),
    INDEX idx_nome_cmts (nome_cmts),
    INDEX idx_tipo_cmts (tipo_cmts),
    INDEX idx_status (status),
    INDEX idx_ultima_conexao (ultima_conexao)
);

-- Índices para busca otimizada
CREATE INDEX idx_cmts_search ON cmts_conhecidos (ip_address, nome_cmts);

-- Tabela de relacionamento comandos -> cmts_conhecidos (opcional, para histórico)
CREATE TABLE IF NOT EXISTS comandos_cmts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    comando_id INT NOT NULL,
    cmts_id INT NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (comando_id) REFERENCES comandos(id) ON DELETE CASCADE,
    FOREIGN KEY (cmts_id) REFERENCES cmts_conhecidos(id) ON DELETE CASCADE,
    INDEX idx_comando (comando_id),
    INDEX idx_cmts (cmts_id)
);

-- Procedure para inserir ou atualizar CMTS
DELIMITER $$

CREATE PROCEDURE inserir_atualizar_cmts(
    IN p_ip_address VARCHAR(15),
    IN p_nome_cmts VARCHAR(100),
    IN p_tipo_cmts ENUM('cisco', 'arris')
)
BEGIN
    DECLARE v_cmts_id INT;
    
    -- Verificar se o CMTS já existe
    SELECT id INTO v_cmts_id 
    FROM cmts_conhecidos 
    WHERE ip_address = p_ip_address;
    
    IF v_cmts_id IS NULL THEN
        -- CMTS não existe, inserir novo
        INSERT INTO cmts_conhecidos (ip_address, nome_cmts, tipo_cmts, status)
        VALUES (p_ip_address, p_nome_cmts, p_tipo_cmts, 'ativo');
        SET v_cmts_id = LAST_INSERT_ID();
    ELSE
        -- CMTS existe, atualizar informações
        UPDATE cmts_conhecidos 
        SET 
            nome_cmts = p_nome_cmts,
            tipo_cmts = p_tipo_cmts,
            ultima_conexao = CURRENT_TIMESTAMP,
            status = 'ativo'
        WHERE id = v_cmts_id;
    END IF;
    
    -- Incrementar contador de comandos executados
    UPDATE cmts_conhecidos 
    SET total_comandos_executados = total_comandos_executados + 1
    WHERE id = v_cmts_id;
    
END$$

DELIMITER ;

-- Procedure para buscar CMTS por IP ou nome
DELIMITER $$

CREATE PROCEDURE buscar_cmts(
    IN p_termo VARCHAR(100),
    IN p_limit INT DEFAULT 10
)
BEGIN
    SELECT 
        ip_address,
        nome_cmts,
        tipo_cmts,
        total_comandos_executados,
        ultima_conexao,
        status,
        CONCAT(ip_address, ' - ', nome_cmts) AS display_text
    FROM cmts_conhecidos
    WHERE 
        ip_address LIKE CONCAT('%', p_termo, '%')
        OR nome_cmts LIKE CONCAT('%', p_termo, '%')
        OR CONCAT(ip_address, ' - ', nome_cmts) LIKE CONCAT('%', p_termo, '%')
    ORDER BY 
        CASE 
            WHEN ip_address = p_termo THEN 1
            WHEN nome_cmts = p_termo THEN 2
            WHEN ip_address LIKE CONCAT(p_termo, '%') THEN 3
            WHEN nome_cmts LIKE CONCAT(p_termo, '%') THEN 4
            ELSE 5
        END,
        ultima_conexao DESC
    LIMIT p_limit;
END$$

DELIMITER ;

-- Inserir alguns CMTS de exemplo para teste
INSERT INTO cmts_conhecidos (ip_address, nome_cmts, tipo_cmts, status) 
VALUES 
    ('189.6.1.218', 'CMTS-SP-001', 'cisco', 'ativo'),
    ('189.6.1.219', 'CMTS-RJ-002', 'arris', 'ativo'),
    ('189.6.1.220', 'CMTS-MG-003', 'cisco', 'ativo')
ON DUPLICATE KEY UPDATE nome_cmts = VALUES(nome_cmts);

SELECT '✅ Tabela cmts_conhecidos criada com sucesso!' AS Status;