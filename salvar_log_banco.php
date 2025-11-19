<?php
// Este script é chamado pelo Python para salvar o log no banco de dados.

// Verifica se os argumentos necessários foram passados
if (count($argv) < 7) {
    die("Uso: php salvar_log_banco.php <macs_string> <log_completo> <cmts_ip> <cmts_name> <acao> <tipo_cmts>\n");
}

// Inclui os arquivos necessários
require 'conexao.php';
require 'SecurityUtils.php';

$macs_string = $argv[1];
$log_completo = $argv[2];
$cmts_ip = $argv[3];
$cmts_name = $argv[4];
$acao = $argv[5];
$tipo_cmts = $argv[6]; // Cisco ou ARRIS

try {
    // Divide a string de MACs em um array
    $macs_list = explode(",", $macs_string);
    $macs_list = array_map('trim', $macs_list);
    $macs_list = array_filter($macs_list);
    
    if (empty($macs_list)) {
        die("Erro: Nenhuma MAC válida encontrada para salvar no banco de dados.");
    }

    // Verificar se o comando foi executado com sucesso baseado no log
    $comando_sucesso = true;
    if (strpos(strtolower($log_completo), 'erro') !== false ||
        strpos(strtolower($log_completo), 'error') !== false ||
        strpos(strtolower($log_completo), 'falha') !== false ||
        strpos(strtolower($log_completo), 'timeout') !== false) {
        $comando_sucesso = false;
    }

    // Supondo que você tenha um ID de usuário, vamos usar 1 como padrão.
    $usuario_id = 1;
    $data_hora = date('Y-m-d H:i:s');
    
    // Prepara para inserir o comando e o log
    $cmts_info_completo = $cmts_name . " (" . ucfirst($tipo_cmts) . ")";
    $status_comando = $comando_sucesso ? 'sucesso' : 'falha';
    
    $stmt_cmd = $conn->prepare("INSERT INTO comandos (usuario_id, mac_address, acao, data_hora, cmts_ip, cmts_name, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt_log = $conn->prepare("INSERT INTO logs_cmts (comando_id, log) VALUES (?, ?)");

    // Array para armazenar IDs dos comandos inseridos
    $comandos_inseridos = [];

    foreach ($macs_list as $mac_line) {
        $mac_clean = trim($mac_line);

        if (!empty($mac_clean)) {
            // Remove caracteres especiais mantendo apenas hexadecimais para salvar no banco
            $mac_para_banco = preg_replace('/[^a-fA-F0-9]/', '', $mac_clean);

            // Insere o comando na tabela 'comandos' com MAC limpo
            $stmt_cmd->bind_param("issssss", $usuario_id, $mac_para_banco, $acao, $data_hora, $cmts_ip, $cmts_info_completo, $status_comando);
            $stmt_cmd->execute();
            $comando_id = $conn->insert_id; // Pega o ID do comando recém-inserido
            $comandos_inseridos[] = $comando_id;
            
            // Salva o log completo usando o ID do comando
            $stmt_log->bind_param("is", $comando_id, $log_completo);
            $stmt_log->execute();
        }
    }
    
    // Fecha as instruções preparadas
    $stmt_cmd->close();
    $stmt_log->close();
    
    // NOVA FUNCIONALIDADE: Salvar informações do CMTS se o comando foi executado com sucesso
    if ($comando_sucesso && !empty($comandos_inseridos)) {
        try {
            // Chamar a procedure para inserir ou atualizar o CMTS
            $stmt_cmts = $conn->prepare("CALL inserir_atualizar_cmts(?, ?, ?)");
            $stmt_cmts->bind_param("sss", $cmts_ip, $cmts_name, $tipo_cmts);
            $stmt_cmts->execute();
            $stmt_cmts->close();
            
            // Log da ação
            error_log("[" . date('Y-m-d H:i:s') . "] CMTS salvo/atualizado: IP=$cmts_ip, Nome=$cmts_name, Tipo=$tipo_cmts", 3, __DIR__ . '/logs/execucao.log');
            
        } catch (Exception $e) {
            error_log("[" . date('Y-m-d H:i:s') . "] ERRO ao salvar CMTS: " . $e->getMessage(), 3, __DIR__ . '/logs/execucao.log');
        }
    }
    
    // Fecha a conexão com o banco de dados
    $conn->close();

} catch (Exception $e) {
    die("Erro: " . $e->getMessage() . "\n");
}
?>