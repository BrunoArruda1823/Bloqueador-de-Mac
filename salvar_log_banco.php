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

    // Supondo que você tenha um ID de usuário, vamos usar 1 como padrão.
    $usuario_id = 1;
    $data_hora = date('Y-m-d H:i:s');
    
    // Prepara para inserir o comando e o log
    $cmts_info_completo = $cmts_name . " (" . ucfirst($tipo_cmts) . ")";
    $stmt_cmd = $conn->prepare("INSERT INTO comandos (usuario_id, mac_address, acao, data_hora, cmts_ip, cmts_name) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt_log = $conn->prepare("INSERT INTO logs_cmts (comando_id, log) VALUES (?, ?)");

    foreach ($macs_list as $mac_line) {
        $mac_clean = trim($mac_line);

        if (!empty($mac_clean)) {
            // Remove caracteres especiais mantendo apenas hexadecimais para salvar no banco
            $mac_para_banco = preg_replace('/[^a-fA-F0-9]/', '', $mac_clean);

            // Insere o comando na tabela 'comandos' com MAC limpo
            $stmt_cmd->bind_param("isssss", $usuario_id, $mac_para_banco, $acao, $data_hora, $cmts_ip, $cmts_info_completo);
            $stmt_cmd->execute();
            $comando_id = $conn->insert_id; // Pega o ID do comando recém-inserido
            
            // Salva o log completo usando o ID do comando
            $stmt_log->bind_param("is", $comando_id, $log_completo);
            $stmt_log->execute();
        }
    }
    
    // Fecha as instruções preparadas
    $stmt_cmd->close();
    $stmt_log->close();
    
    // Fecha a conexão com o banco de dados
    $conn->close();

} catch (Exception $e) {
    die("Erro: " . $e->getMessage() . "\n");
}
?>