<?php
/**
 * Script de Migração Automática de CMTS
 * Executa toda a migração automaticamente sem necessidade de intervenção manual
 */

require 'conexao.php';

echo "=== MIGRAÇÃO AUTOMÁTICA DE CMTS ===\n\n";

$migration_success = true;
$migration_messages = [];

function addMessage($message, $success = true) {
    global $migration_messages;
    $status = $success ? "✅" : "❌";
    $migration_messages[] = "$status $message";
    echo "$status $message\n";
}

// 1. Verificar conexão com banco
addMessage("Verificando conexão com banco de dados...");
if ($conn->connect_error) {
    addMessage("ERRO de conexão: " . $conn->connect_error, false);
    $migration_success = false;
} else {
    addMessage("Conexão estabelecida com sucesso");
}

// 2. Criar tabela cmts_conhecidos
addMessage("\n1. Criando tabela cmts_conhecidos...");
$sql_create_table = "CREATE TABLE IF NOT EXISTS cmts_conhecidos (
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
)";

if ($conn->query($sql_create_table) === TRUE) {
    addMessage("Tabela cmts_conhecidos criada com sucesso");
} else {
    addMessage("ERRO ao criar tabela: " . $conn->error, false);
    $migration_success = false;
}

// 3. Verificar dados existentes na tabela comandos
addMessage("\n2. Verificando CMTS existentes na tabela comandos...");
$sql_check_existing = "SELECT COUNT(*) as total FROM comandos";
$result = $conn->query($sql_check_existing);
if ($result) {
    $existing = $result->fetch_assoc();
    addMessage("Encontrados {$existing['total']} comandos na tabela");
    
    if ($existing['total'] > 0) {
        $sql_unique = "SELECT COUNT(DISTINCT cmts_ip) as unique_cmts FROM comandos";
        $result_unique = $conn->query($sql_unique);
        if ($result_unique) {
            $unique = $result_unique->fetch_assoc();
            addMessage("CMTS únicos encontrados: {$unique['unique_cmts']}");
        }
    }
}

// 4. Dropar procedures existentes
addMessage("\n3. Preparando procedures...");
$conn->query("DROP PROCEDURE IF EXISTS inserir_atualizar_cmts");
$conn->query("DROP PROCEDURE IF EXISTS buscar_cmts");
addMessage("Procedures antigas removidas");

// 5. Criar procedure inserir_atualizar_cmts
addMessage("Criando procedure inserir_atualizar_cmts...");

$procedure_insert = "CREATE PROCEDURE inserir_atualizar_cmts(
    IN p_ip_address VARCHAR(15),
    IN p_nome_cmts VARCHAR(100),
    IN p_tipo_cmts ENUM('cisco', 'arris')
)
BEGIN
    DECLARE v_cmts_id INT;
    
    SELECT id INTO v_cmts_id 
    FROM cmts_conhecidos 
    WHERE ip_address = p_ip_address;
    
    IF v_cmts_id IS NULL THEN
        INSERT INTO cmts_conhecidos (ip_address, nome_cmts, tipo_cmts, status)
        VALUES (p_ip_address, p_nome_cmts, p_tipo_cmts, 'ativo');
        SET v_cmts_id = LAST_INSERT_ID();
    ELSE
        UPDATE cmts_conhecidos 
        SET 
            nome_cmts = p_nome_cmts,
            tipo_cmts = p_tipo_cmts,
            ultima_conexao = CURRENT_TIMESTAMP,
            status = 'ativo'
        WHERE id = v_cmts_id;
    END IF;
    
    UPDATE cmts_conhecidos 
    SET total_comandos_executados = total_comandos_executados + 1
    WHERE id = v_cmts_id;
END";

if ($conn->query($procedure_insert) === TRUE) {
    addMessage("Procedure inserir_atualizar_cmts criada");
} else {
    addMessage("ERRO ao criar procedure inserir_atualizar_cmts: " . $conn->error, false);
    $migration_success = false;
}

// 6. Criar procedure buscar_cmts
addMessage("Criando procedure buscar_cmts...");

$procedure_search = "CREATE PROCEDURE buscar_cmts(
    IN p_termo VARCHAR(100),
    IN p_limit INT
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
END";

if ($conn->query($procedure_search) === TRUE) {
    addMessage("Procedure buscar_cmts criada");
} else {
    addMessage("ERRO ao criar procedure buscar_cmts: " . $conn->error, false);
    $migration_success = false;
}

// 7. Migrar dados da tabela comandos (se existirem)
addMessage("\n4. Migrando CMTS existentes...");

// Primeiro, verificar se há dados para migrar
$check_migration = $conn->query("SELECT COUNT(*) as count FROM comandos");
$has_data = false;
if ($check_migration) {
    $count_data = $check_migration->fetch_assoc();
    $has_data = $count_data['count'] > 0;
}

if ($has_data) {
    addMessage("Iniciando migração de CMTS da tabela comandos...");
    
    // Migração usando procedure para cada CMTS único
    $sql_get_unique_cmts = "SELECT DISTINCT cmts_ip, cmts_name, 
                           COUNT(*) as total_comandos,
                           MIN(data_hora) as primeira,
                           MAX(data_hora) as ultima
                           FROM comandos 
                           GROUP BY cmts_ip, cmts_name 
                           ORDER BY total_comandos DESC";
    
    $result_cmts = $conn->query($sql_get_unique_cmts);
    
    if ($result_cmts && $result_cmts->num_rows > 0) {
        $migrated_count = 0;
        
        while ($row = $result_cmts->fetch_assoc()) {
            $cmts_ip = $row['cmts_ip'];
            $cmts_name = $row['cmts_name'];
            
            // Detectar tipo baseado no nome
            $tipo_cmts = null;
            if (stripos($cmts_name, 'cisco') !== false) {
                $tipo_cmts = 'cisco';
            } elseif (stripos($cmts_name, 'arris') !== false || stripos($cmts_name, 'casa') !== false) {
                $tipo_cmts = 'arris';
            }
            
            try {
                // Usar a procedure para inserir/atualizar
                $stmt = $conn->prepare("CALL inserir_atualizar_cmts(?, ?, ?)");
                $stmt->bind_param("sss", $cmts_ip, $cmts_name, $tipo_cmts);
                
                if ($stmt->execute()) {
                    $migrated_count++;
                    addMessage("Migrado: $cmts_ip - $cmts_name ($tipo_cmts)");
                } else {
                    addMessage("ERRO ao migrar $cmts_ip: " . $stmt->error, false);
                }
                $stmt->close();
                
            } catch (Exception $e) {
                addMessage("ERRO ao migrar $cmts_ip: " . $e->getMessage(), false);
            }
        }
        
        addMessage("Migração concluída: $migrated_count CMTS migrados");
    } else {
        addMessage("Nenhum CMTS encontrado para migrar");
    }
} else {
    addMessage("Tabela comandos está vazia - migração não necessária");
    // Inserir alguns CMTS de exemplo para demonstração
    $sample_data = [
        ['189.6.1.218', 'CMTS-SP-001', 'cisco'],
        ['189.6.1.219', 'CMTS-RJ-002', 'arris'],
        ['189.6.1.220', 'CMTS-MG-003', 'cisco']
    ];
    
    addMessage("Inserindo CMTS de exemplo...");
    foreach ($sample_data as $data) {
        $stmt = $conn->prepare("CALL inserir_atualizar_cmts(?, ?, ?)");
        $stmt->bind_param("sss", $data[0], $data[1], $data[2]);
        $stmt->execute();
        $stmt->close();
    }
    addMessage("CMTS de exemplo inseridos");
}

// 8. Verificar resultado final
addMessage("\n5. Verificando resultado da migração...");
$sql_final_count = "SELECT COUNT(*) as total FROM cmts_conhecidos";
$result_final = $conn->query($sql_final_count);

if ($result_final) {
    $final_count = $result_final->fetch_assoc();
    addMessage("Total de CMTS na tabela: {$final_count['total']}");
    
    if ($final_count['total'] > 0) {
        // Listar CMTS migrados
        $sql_list_final = "SELECT ip_address, nome_cmts, tipo_cmts, total_comandos_executados 
                           FROM cmts_conhecidos 
                           ORDER BY total_comandos_executados DESC 
                           LIMIT 10";
        $result_list_final = $conn->query($sql_list_final);
        
        addMessage("CMTS disponíveis para autocomplete:");
        if ($result_list_final) {
            while ($row = $result_list_final->fetch_assoc()) {
                $tipo = $row['tipo_cmts'] ?? 'N/A';
                $comandos = $row['total_comandos_executados'];
                addMessage("  🔹 {$row['ip_address']} - {$row['nome_cmts']} ($tipo) - $comandos comandos");
            }
        }
    }
}

// 9. Testar busca
addMessage("\n6. Testando funcionalidade de busca...");
if ($result_final && $final_count['total'] > 0) {
    $test_terms = ['189', 'CMTS'];
    
    foreach ($test_terms as $term) {
        try {
            $stmt = $conn->prepare("CALL buscar_cmts(?, 3)");
            $stmt->bind_param("s", $term);
            $stmt->execute();
            $result_test = $stmt->get_result();
            
            if ($result_test && $result_test->num_rows > 0) {
                addMessage("Teste busca '$term': {$result_test->num_rows} resultado(s) encontrado(s)");
            } else {
                addMessage("Teste busca '$term': Nenhum resultado", false);
            }
            $stmt->close();
            
        } catch (Exception $e) {
            addMessage("ERRO no teste de busca '$term': " . $e->getMessage(), false);
        }
    }
}

// 10. Resultado final
addMessage("\n=== RESULTADO DA MIGRAÇÃO ===");
if ($migration_success) {
    addMessage("🎉 MIGRAÇÃO CONCLUÍDA COM SUCESSO!");
    addMessage("✅ O autocomplete de CMTS está pronto para uso");
    addMessage("✅ Acesse: http://localhost/bloqueador/");
    addMessage("✅ Teste digitando um IP ou nome no campo CMTS");
} else {
    addMessage("❌ MIGRAÇÃO CONCLUÍDA COM ERROS");
    addMessage("⚠️ Alguns problemas foram encontrados, mas a funcionalidade pode funcionar parcialmente");
    addMessage("🔧 Execute: http://localhost/bloqueador/diagnostico_autocomplete.php para mais detalhes");
}

addMessage("\n=== FIM DA MIGRAÇÃO ===");

// Fechar conexão
$conn->close();

// Exibir resumo
echo "\n" . str_repeat("=", 50) . "\n";
echo "RESUMO:\n";
foreach ($migration_messages as $message) {
    echo "$message\n";
}
echo str_repeat("=", 50) . "\n";

if ($migration_success) {
    echo "\n🚀 AGORA VOCÊ PODE TESTAR O AUTOCOMPLETE!\n";
    echo "📱 Acesse: http://localhost/bloqueador/\n";
    echo "🔍 Digite '189' ou 'CMTS' no campo CMTS\n";
}
?>