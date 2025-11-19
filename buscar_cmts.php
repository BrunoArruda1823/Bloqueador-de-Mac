<?php
/**
 * Script para busca de CMTS com autocomplete
 * Retorna lista de CMTS que coincidem com o termo de busca
 */

// Inclui arquivos necessários
require 'conexao.php';

// Configura cabeçalhos para resposta JSON
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Verifica se foi passado o parâmetro de busca
$termo = isset($_GET['termo']) ? trim($_GET['termo']) : '';

if (empty($termo)) {
    echo json_encode(['success' => false, 'message' => 'Termo de busca é obrigatório']);
    exit;
}

try {
    // Chama a procedure para buscar CMTS
    $stmt = $conn->prepare("CALL buscar_cmts(?, 10)");
    $stmt->bind_param("s", $termo);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $cmts_list = [];
    while ($row = $result->fetch_assoc()) {
        $cmts_list[] = [
            'ip_address' => $row['ip_address'],
            'nome_cmts' => $row['nome_cmts'],
            'tipo_cmts' => $row['tipo_cmts'],
            'display_text' => $row['display_text'],
            'status' => $row['status'],
            'total_comandos' => $row['total_comandos_executados']
        ];
    }
    
    // Fecha statement
    $stmt->close();
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'data' => $cmts_list,
        'total' => count($cmts_list)
    ]);
    
} catch (Exception $e) {
    error_log("[" . date('Y-m-d H:i:s') . "] ERRO ao buscar CMTS: " . $e->getMessage(), 3, __DIR__ . '/logs/execucao.log');
    
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao buscar CMTS no banco de dados'
    ]);
}
?>