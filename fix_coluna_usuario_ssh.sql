-- ===================================================
-- FIX: Adicionar coluna usuario_ssh na tabela comandos
-- Execute este script ANTES de usar as novas funcionalidades
-- Data: 29/08/2025
-- ===================================================

-- Usar o banco correto
USE bloqueador;

-- Verificar se a coluna já existe
SET @column_exists = (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = 'bloqueador'
    AND table_name = 'comandos'
    AND column_name = 'usuario_ssh'
);

-- Adicionar coluna se não existir
SET @sql = IF(@column_exists = 0,
    'ALTER TABLE comandos ADD COLUMN usuario_ssh VARCHAR(50) NULL AFTER usuario_id',
    'SELECT "✅ Coluna usuario_ssh já existe, nada a fazer" AS Status'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Adicionar índice se não existir
SET @index_exists = (
    SELECT COUNT(*)
    FROM information_schema.statistics
    WHERE table_schema = 'bloqueador'
    AND table_name = 'comandos'
    AND index_name = 'idx_usuario_ssh'
);

SET @index_sql = IF(@index_exists = 0,
    'ALTER TABLE comandos ADD INDEX idx_usuario_ssh (usuario_ssh)',
    'SELECT "✅ Índice idx_usuario_ssh já existe" AS Status'
);

PREPARE idx_stmt FROM @index_sql;
EXECUTE idx_stmt;
DEALLOCATE idx_stmt;

-- Mostrar estrutura atual da tabela
SELECT "✅ Migração concluída com sucesso!" AS Status;
DESCRIBE comandos;