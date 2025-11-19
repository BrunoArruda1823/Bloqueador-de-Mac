-- ===================================================
-- MIGRAÇÃO: Adicionar coluna usuario_ssh na tabela comandos
-- Esta migração precisa ser executada APÓS a criação da tabela
-- ===================================================

-- 1. ADICIONAR COLUNA usuario_ssh
-- ===================================================
ALTER TABLE comandos
ADD COLUMN usuario_ssh VARCHAR(50) NULL AFTER usuario_id;

-- Adicionar índice para melhor performance
ALTER TABLE comandos
ADD INDEX idx_usuario_ssh (usuario_ssh);

-- 2. ATUALIZAR DADOS EXISTENTES (se houver)
-- ===================================================
UPDATE comandos
SET usuario_ssh = CASE
    WHEN cmts_name LIKE '%SP%' THEN 'f204973'
    WHEN cmts_name LIKE '%RJ%' THEN 'admin2016'
    WHEN cmts_name LIKE '%RS%' THEN 'operador'
    ELSE 'admin'
END
WHERE usuario_ssh IS NULL;

-- 3. VERIFICAR MIGRAÇÃO
-- ===================================================
SELECT
    '✅ Migração concluída!' as Status,
    COUNT(*) as Total_Comandos,
    COUNT(DISTINCT usuario_ssh) as Usuarios_SSH_Unicos,
    GROUP_CONCAT(DISTINCT usuario_ssh ORDER BY usuario_ssh) as Usuarios_Encontrados
FROM comandos;

-- 4. MOSTRAR ESTATISTICAS FINAIS
-- ===================================================
SELECT
    usuario_ssh as Usuario_SSH,
    COUNT(*) as Total_Comandos,
    GROUP_CONCAT(DISTINCT SUBSTRING(cmts_name, 1, 20) ORDER BY cmts_name) as CMTS_Associados
FROM comandos
WHERE usuario_ssh IS NOT NULL
GROUP BY usuario_ssh
ORDER BY Total_Comandos DESC;