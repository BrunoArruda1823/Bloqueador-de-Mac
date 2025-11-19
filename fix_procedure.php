<?php
require 'conexao.php';

echo "Corrigindo procedure buscar_cmts...\n";

$conn->query("DROP PROCEDURE IF EXISTS buscar_cmts");

$sql = "CREATE PROCEDURE buscar_cmts(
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

if ($conn->query($sql)) {
    echo "✅ Procedure buscar_cmts corrigida com sucesso!\n";
    
    // Testar busca
    $stmt = $conn->prepare("CALL buscar_cmts(?, 3)");
    $test_term = "189";
    $stmt->bind_param("s", $test_term);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        echo "✅ Teste de busca funcionando: {$result->num_rows} resultado(s) encontrado(s) para '$test_term'\n";
        while ($row = $result->fetch_assoc()) {
            echo "  🔹 {$row['ip_address']} - {$row['nome_cmts']}\n";
        }
    } else {
        echo "⚠️ Teste de busca não retornou resultados\n";
    }
    $stmt->close();
} else {
    echo "❌ Erro: " . $conn->error . "\n";
}

$conn->close();
echo "✅ Correção concluída!\n";
?>