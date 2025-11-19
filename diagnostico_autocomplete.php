<?php
/**
 * Script de diagnóstico para o autocomplete de CMTS
 * Identifica problemas na configuração e funcionamento
 */

require 'conexao.php';

echo "=== DIAGNÓSTICO DO AUTOCOMPLETE DE CMTS ===\n\n";

// 1. Verificar se a tabela cmts_conhecidos existe
echo "1. VERIFICANDO TABELA cmts_conhecidos:\n";
$sql_check_table = "SHOW TABLES LIKE 'cmts_conhecidos'";
$result = $conn->query($sql_check_table);

if ($result->num_rows == 0) {
    echo "❌ Tabela cmts_conhecidos NÃO EXISTE\n";
    echo "   ➜ Solução: Execute migrar_cmts_existentes.sql\n\n";
} else {
    echo "✅ Tabela cmts_conhecidos existe\n\n";
}

// 2. Verificar estrutura da tabela
if ($result->num_rows > 0) {
    echo "2. VERIFICANDO ESTRUTURA DA TABELA:\n";
    $sql_structure = "DESCRIBE cmts_conhecidos";
    $result_structure = $conn->query($sql_structure);
    
    while ($row = $result_structure->fetch_assoc()) {
        echo "   📋 {$row['Field']} ({$row['Type']}) - Default: {$row['Default']}\n";
    }
    echo "\n";
}

// 3. Verificar se existem dados na tabela
if ($result->num_rows > 0) {
    echo "3. VERIFICANDO DADOS NA TABELA:\n";
    $sql_count = "SELECT COUNT(*) as total FROM cmts_conhecidos";
    $result_count = $conn->query($sql_count);
    $count = $result_count->fetch_assoc();
    
    echo "   📊 Total de CMTS cadastrados: {$count['total']}\n";
    
    if ($count['total'] == 0) {
        echo "   ⚠️ Tabela vazia - CMTS não foram migrados\n";
        echo "   ➜ Solução: Execute migrar_cmts_existentes.sql\n\n";
    } else {
        echo "   ✅ CMTS encontrados na tabela\n";
        
        // Listar CMTS existentes
        $sql_list = "SELECT ip_address, nome_cmts, tipo_cmts, total_comandos_executados FROM cmts_conhecidos ORDER BY total_comandos_executados DESC";
        $result_list = $conn->query($sql_list);
        
        echo "\n   📋 CMTS CADASTRADOS:\n";
        while ($row = $result_list->fetch_assoc()) {
            $tipo = $row['tipo_cmts'] ?? 'N/A';
            $comandos = $row['total_comandos_executados'];
            echo "      🔹 {$row['ip_address']} - {$row['nome_cmts']} ({$tipo}) - {$comandos} comandos\n";
        }
    }
    echo "\n";
}

// 4. Verificar procedures
echo "4. VERIFICANDO PROCEDURES:\n";
$sql_procedures = "SHOW PROCEDURE STATUS WHERE Db = DATABASE() AND Name IN ('inserir_atualizar_cmts', 'buscar_cmts')";
$result_procedures = $conn->query($sql_procedures);

$procedures_found = [];
while ($row = $result_procedures->fetch_assoc()) {
    $procedures_found[] = $row['Name'];
}

if (!in_array('inserir_atualizar_cmts', $procedures_found)) {
    echo "   ❌ Procedure inserir_atualizar_cmts NÃO EXISTE\n";
} else {
    echo "   ✅ Procedure inserir_atualizar_cmts existe\n";
}

if (!in_array('buscar_cmts', $procedures_found)) {
    echo "   ❌ Procedure buscar_cmts NÃO EXISTE\n";
} else {
    echo "   ✅ Procedure buscar_cmts existe\n";
}
echo "\n";

// 5. Testar busca diretamente no banco
if ($result->num_rows > 0 && $count['total'] > 0) {
    echo "5. TESTANDO BUSCA NO BANCO:\n";
    
    // Testar busca por termo comum
    $test_terms = ['189', 'CMTS', 'cisco'];
    
    foreach ($test_terms as $term) {
        $stmt = $conn->prepare("CALL buscar_cmts(?, 5)");
        $stmt->bind_param("s", $term);
        $stmt->execute();
        $result_search = $stmt->get_result();
        
        echo "   🔍 Testando busca por '$term':\n";
        if ($result_search->num_rows > 0) {
            echo "      ✅ Encontrados: {$result_search->num_rows} resultado(s)\n";
            while ($row = $result_search->fetch_assoc()) {
                echo "         📡 {$row['ip_address']} - {$row['nome_cmts']}\n";
            }
        } else {
            echo "      ❌ Nenhum resultado encontrado\n";
        }
        echo "\n";
        $stmt->close();
    }
}

// 6. Verificar CMTS na tabela comandos original
echo "6. VERIFICANDO DADOS NA TABELA comandos:\n";
$sql_comandos_count = "SELECT COUNT(*) as total FROM comandos";
$result_comandos = $conn->query($sql_comandos_count);
$comandos_count = $result_comandos->fetch_assoc();

echo "   📋 Total de comandos na tabela original: {$comandos_count['total']}\n";

if ($comandos_count['total'] > 0) {
    $sql_unique_cmts = "SELECT COUNT(DISTINCT cmts_ip) as unique_cmts FROM comandos";
    $result_unique = $conn->query($sql_unique_cmts);
    $unique_cmts = $result_unique->fetch_assoc();
    
    echo "   📊 CMTS únicos na tabela comandos: {$unique_cmts['unique_cmts']}\n";
    
    if ($unique_cmts['unique_cmts'] > 0) {
        echo "   🔄 Listando CMTS da tabela comandos:\n";
        $sql_list_comandos = "SELECT cmts_ip, cmts_name, COUNT(*) as comandos FROM comandos GROUP BY cmts_ip, cmts_name ORDER BY comandos DESC LIMIT 10";
        $result_list_comandos = $conn->query($sql_list_comandos);
        
        while ($row = $result_list_comandos->fetch_assoc()) {
            echo "      🔹 {$row['cmts_ip']} - {$row['cmts_name']} ({$row['comandos']} comandos)\n";
        }
    }
}
echo "\n";

// 7. Verificar conectividade e configuração
echo "7. VERIFICANDO CONFIGURAÇÃO:\n";
echo "   🖥️ Host: {$conn->server_info}\n";
echo "   🗄️ Banco: {$conn->query('SELECT DATABASE()')->fetch_assoc()['DATABASE()']}\n";
echo "   🔗 Conexão: " . ($conn->connect_error ? "❌ ERRO" : "✅ OK") . "\n\n";

// 8. SOLUÇÕES RECOMENDADAS
echo "8. SOLUÇÕES RECOMENDADAS:\n";
echo "====================================\n";

if ($result->num_rows == 0 || $count['total'] == 0) {
    echo "🔧 PROBLEMA IDENTIFICADO:\n";
    echo "   - A tabela cmts_conhecidos não existe ou está vazia\n";
    echo "   - Os CMTS históricos não foram migrados\n\n";
    
    echo "✅ SOLUÇÃO:\n";
    echo "   1. Execute o script SQL de migração:\n";
    echo "      mysql -u root -p < migrar_cmts_existentes.sql\n\n";
    echo "   2. OU copie e cole o conteúdo do arquivo migrar_cmts_existentes.sql\n";
    echo "      no phpMyAdmin ou cliente MySQL\n\n";
    
    echo "   3. Depois teste novamente:\n";
    echo "      php teste_funcionalidade_cmts.php\n\n";
} else {
    echo "✅ CONFIGURAÇÃO PARECE CORRETA:\n";
    echo "   - Tabela cmts_conhecidos existe e contém dados\n";
    echo "   - Procedures estão criadas\n\n";
    
    echo "🔧 SE O AUTOCOMPLETE AINDA NÃO FUNCIONAR:\n";
    echo "   1. Verifique se o arquivo buscar_cmts.php está acessível\n";
    echo "   2. Teste diretamente: http://localhost/buscar_cmts.php?termo=189\n";
    echo "   3. Verifique os logs do servidor (logs/execucao.log)\n";
    echo "   4. Limpe cache do navegador\n\n";
}

echo "=== FIM DO DIAGNÓSTICO ===\n";

// Fechar conexão
$conn->close();
?>