-- ===================================================
-- MIGRAÇÃO DE CMTS EXISTENTES
-- Migra CMTS da tabela comandos para cmts_conhecidos
-- Data: 19/11/2025
-- ===================================================

USE bloqueador;

-- Verificar se existem CMTS na tabela comandos
SELECT 'Verificando CMTS existentes na tabela comandos...' AS info;
SELECT 
    cmts_ip,
    cmts_name,
    COUNT(*) as total_comandos,
    MIN(data_hora) as primeira_utilizacao,
    MAX(data_hora) as ultima_utilizacao
FROM comandos 
GROUP BY cmts_ip, cmts_name
ORDER BY total_comandos DESC;

-- 1. CRIAÇÃO DA TABELA (se ainda não existir)
-- ===================================================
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

-- 2. CRIAÇÃO DAS PROCEDURES (se ainda não existirem)
-- ===================================================

-- Procedure para inserir ou atualizar CMTS
DROP PROCEDURE IF EXISTS inserir_atualizar_cmts;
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

-- Procedure para buscar CMTS
DROP PROCEDURE IF EXISTS buscar_cmts;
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

-- 3. MIGRAÇÃO DOS DADOS
-- ===================================================

SELECT 'Iniciando migração dos CMTS existentes...' AS info;

-- Migração dos CMTS únicos da tabela comandos
INSERT INTO cmts_conhecidos (ip_address, nome_cmts, tipo_cmts, primeira_conexao, ultima_conexao, total_comandos_executados, status)
SELECT 
    c.cmts_ip as ip_address,
    c.cmts_name as nome_cmts,
    -- Tentar detectar o tipo baseado no nome ou usar 'desconhecido'
    CASE 
        WHEN LOWER(c.cmts_name) LIKE '%cisco%' THEN 'cisco'
        WHEN LOWER(c.cmts_name) LIKE '%arris%' THEN 'arris'
        WHEN LOWER(c.cmts_name) LIKE '%casa%' THEN 'arris'
        ELSE NULL
    END as tipo_cmts,
    MIN(c.data_hora) as primeira_conexao,
    MAX(c.data_hora) as ultima_conexao,
    COUNT(*) as total_comandos_executados,
    'ativo' as status
FROM comandos c
GROUP BY c.cmts_ip, c.cmts_name
ON DUPLICATE KEY UPDATE
    nome_cmts = VALUES(nome_cmts),
    tipo_cmts = COALESCE(VALUES(tipo_cmts), tipo_cmts),
    primeira_conexao = COALESCE(VALUES(primeira_conexao), primeira_conexao),
    ultima_conexao = GREATEST(VALUES(ultima_conexao), ultima_conexao),
    total_comandos_executados = VALUES(total_comandos_executados),
    status = VALUES(status);

-- Verificar resultado da migração
SELECT 'Resultado da migração:' AS info;
SELECT COUNT(*) as total_cmts_migrados FROM cmts_conhecidos;

SELECT 'CMTS migrados:' AS info;
SELECT 
    ip_address,
    nome_cmts,
    tipo_cmts,
    total_comandos_executados,
    primeira_conexao,
    ultima_conexao
FROM cmts_conhecidos
ORDER BY total_comandos_executados DESC, ultima_conexao DESC;

-- 4. TESTE DA FUNCIONALIDADE
-- ===================================================

SELECT 'Testando busca de CMTS...' AS info;

-- Teste de busca por IP
SELECT 'Teste 1: Busca por IP (189.6)' AS teste;
CALL buscar_cmts('189.6', 5);

-- Teste de busca por nome
SELECT 'Teste 2: Busca por nome (CMTS)' AS teste;
CALL buscar_cmts('CMTS', 5);

-- 5. RESUMO FINAL
-- ===================================================
SELECT '🎉 MIGRAÇÃO CONCLUÍDA COM SUCESSO!' AS status;
SELECT 
    (SELECT COUNT(*) FROM comandos) AS total_comandos_historicos,
    (SELECT COUNT(DISTINCT cmts_ip) FROM comandos) AS cmts_unicos_encontrados,
    (SELECT COUNT(*) FROM cmts_conhecidos) AS cmts_migrados_para_nova_tabela;

SELECT '✅ Próximos passos:' AS proximos_passos;
SELECT '1. Execute: php teste_funcionalidade_cmts.php' AS passo_1;
SELECT '2. Acesse: http://localhost/bloqueador/' AS passo_2;
SELECT '3. Teste o autocomplete no campo CMTS' AS passo_3;