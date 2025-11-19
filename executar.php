<?php
/**
 * Script seguro para processar formulário de bloqueio/desbloqueio de MACs
 * Com validações e sanitizações aprimoradas
 */

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Inclui as classes de segurança e conexão
    require 'conexao.php';
    require 'SecurityUtils.php';

    // Captura dados brutos do formulário
    $raw_input = $_POST;

    // Log da tentativa de execução (dados sanitizados)
    $log_message = "[" . date('Y-m-d H:i:s') . "] Tentativa de execução detectada\n";
    error_log($log_message, 3, __DIR__ . '/logs/execucao.log');

    // Detecta padrões de ataque nos dados de entrada
    foreach ($raw_input as $key => $value) {
        if (SecurityUtils::detectAttackPatterns($value)) {
            SecurityUtils::logSecurityEvent("Tentativa de ataque detectada no campo: $key");
            die("Erro: Conteúdo suspeito detectado nos dados enviados.");
        }
    }

    // Validação e sanitização rigorosa dos dados de entrada
    $cmts_ip = SecurityUtils::validateIP($_POST['cmts_ip'] ?? '');
    if (!$cmts_ip) {
        SecurityUtils::logSecurityEvent("IP CMTS inválido: " . ($_POST['cmts_ip'] ?? ''));
        die("Erro: Endereço IP do CMTS inválido.");
    }

    $cmts_type = SecurityUtils::validateCMTSType($_POST['cmts_type'] ?? '');
    if (!$cmts_type) {
        SecurityUtils::logSecurityEvent("Tipo CMTS inválido: " . ($_POST['cmts_type'] ?? ''));
        die("Erro: Tipo de CMTS inválido. Use 'cisco' ou 'arris'.");
    }

    $action_type = SecurityUtils::validateAction($_POST['action_type'] ?? '');
    if (!$action_type) {
        SecurityUtils::logSecurityEvent("Ação inválida: " . ($_POST['action_type'] ?? ''));
        die("Erro: Ação inválida. Use 'block' ou 'unblock'.");
    }

    $ssh_user = SecurityUtils::validateSSHUser($_POST['ssh_user'] ?? '');
    if (!$ssh_user) {
        SecurityUtils::logSecurityEvent("Usuário SSH suspeito: " . ($_POST['ssh_user'] ?? ''));
        die("Erro: Nome de usuário SSH inválido.");
    }

    $ssh_pass = trim($_POST['ssh_pass'] ?? '');
    if (empty($ssh_pass)) {
        die("Erro: Senha SSH é obrigatória.");
    }

    $macs_raw = $_POST['macs'] ?? '';
    $macs_list = SecurityUtils::sanitizeMACs($macs_raw);
    if (empty($macs_list)) {
        die("Erro: Nenhuma MAC válida encontrada para processar.");
    }

    // Converte lista de MACs para string (já sanitizada)
    $macs_string = implode(",", $macs_list);

    // Inicializa a variável para evitar a "Warning: Undefined variable"
    $auth_result = "";

    // Traduz a ação para o Python
    $python_action = '';
    if ($action_type == 'block') {
        $python_action = 'bloqueio';
    } elseif ($action_type == 'unblock') {
        $python_action = 'desbloqueio';
    } else {
        die("Erro: Ação inválida.");
    }

    // 1. Valida autenticação SSH de forma segura
    $python_test_script = __DIR__ . '/testar_autenticacao.py';

    // LOG: Verificar se arquivos existem
    $auth_file_check = "[" . date('Y-m-d H:i:s') . "] VERIFICACAO ARQUIVOS - PHP Test script: " . (file_exists($python_test_script) ? 'EXISTS' : 'NOT FOUND') . " at $python_test_script\n";
    error_log($auth_file_check, 3, __DIR__ . '/logs/execucao.log');

    $python_exec_script = __DIR__ . '/executar_comandos.py';
    $exec_file_check = "[" . date('Y-m-d H:i:s') . "] VERIFICACAO ARQUIVOS - Python Exec script: " . (file_exists($python_exec_script) ? 'EXISTS' : 'NOT FOUND') . " at $python_exec_script\n";
    error_log($exec_file_check, 3, __DIR__ . '/logs/execucao.log');

    // Constrói comando com sanitização reforçada
    $escaped_cmts_ip = SecurityUtils::sanitizeShellArg($cmts_ip);
    $escaped_ssh_user = SecurityUtils::sanitizeShellArg($ssh_user);
    $escaped_ssh_pass = SecurityUtils::sanitizeShellArg($ssh_pass);
    $escaped_script = SecurityUtils::sanitizeShellArg($python_test_script);

    $auth_command = SecurityUtils::sanitizeShellCommand("python $escaped_script $escaped_cmts_ip $escaped_ssh_user $escaped_ssh_pass");

    // Log do comando (mascarado para segurança)
    $auth_log = "[" . date('Y-m-d H:i:s') . "] Comando de auth: python [SCRIPT] [IP] [USER] [PASS]\n";
    error_log($auth_log, 3, __DIR__ . '/logs/execucao.log');

    // LOG: Comando que será executado
    $auth_cmd_log = "[" . date('Y-m-d H:i:s') . "] EXECUTANDO COMANDO AUTH: $auth_command\n";
    error_log($auth_cmd_log, 3, __DIR__ . '/logs/execucao.log');

    $auth_result = shell_exec($auth_command);

    $result_log = "[" . date('Y-m-d H:i:s') . "] Resultado auth: " . trim($auth_result) . "\n";
    error_log($result_log, 3, __DIR__ . '/logs/execucao.log');

    if (strpos($auth_result, "SUCESSO") === false) {
        // Log do erro de autenticação (sem expor dados sensíveis)
        $error_auth = "[" . date('Y-m-d H:i:s') . "] ERRO de autenticação SSH para IP: $cmts_ip\n";
        error_log($error_auth, 3, __DIR__ . '/logs/execucao.log');

        // Resposta segura ao usuário (sem expor detalhes internos)
        SecurityUtils::logSecurityEvent("Falha de autenticação SSH para IP: $cmts_ip");
        die("Erro: Falha na autenticação SSH. Verifique as credenciais e conectividade.");
    }

    // 2. Se a autenticação for bem-sucedida, executa o script principal em segundo plano
    $python_script = __DIR__ . '/executar_comandos.py';

    // Constrói comando Python com sanitização máxima
    $escaped_python_script = SecurityUtils::sanitizeShellArg($python_script);
    $escaped_macs_string = SecurityUtils::sanitizeShellArg($macs_string);
    $escaped_cmts_type = SecurityUtils::sanitizeShellArg($cmts_type);
    $escaped_python_action = SecurityUtils::sanitizeShellArg($python_action);
    $escaped_ssh_user_exec = SecurityUtils::sanitizeShellArg($ssh_user);
    $escaped_ssh_pass_exec = SecurityUtils::sanitizeShellArg($ssh_pass);

    $command = SecurityUtils::sanitizeShellCommand("python $escaped_python_script $escaped_cmts_ip $escaped_macs_string $escaped_cmts_type $escaped_python_action $escaped_ssh_user_exec $escaped_ssh_pass_exec");

    // Log do comando (mascarado para segurança)
    $exec_log = "[" . date('Y-m-d H:i:s') . "] Comando Python: python [SCRIPT] [IP] [MACS] [$cmts_type] [$python_action] [USER] [PASS]\n";
    error_log($exec_log, 3, __DIR__ . '/logs/execucao.log');

    // Executa o comando em segundo plano
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        $full_command = "start /b \"\" $command";
        $bg_log = "[" . date('Y-m-d H:i:s') . "] EXECUÇÃO BACKGROUND (Windows) - SO: " . PHP_OS . ", Comando: $full_command\n";

        $process = popen($full_command, "r");
        if ($process) {
            $bg_log .= "Processo aberto com sucesso, fechando handle...\n";
            pclose($process);
        } else {
            $bg_log .= "ERRO: Falha ao abrir processo em background!\n";
        }
    } else {
        $full_command = $command . " > /dev/null 2>&1 &";
        $bg_log = "[" . date('Y-m-d H:i:s') . "] EXECUÇÃO BACKGROUND (Linux) - SO: " . PHP_OS . ", Comando: $full_command\n";

        $exec_result = exec($full_command, $output, $return_code);
        $bg_log .= "Resultado exec: $exec_result, Código retorno: $return_code\n";
        if (!empty($output)) {
            $bg_log .= "Output do comando: " . implode("\n", $output) . "\n";
        }
    }
    error_log($bg_log, 3, __DIR__ . '/logs/execucao.log');

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comandos Enviados</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f7f7f7; color: #333; margin: 0; padding: 40px; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .container { background-color: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1); width: 100%; max-width: 600px; text-align: center; }
        h3 { color: #e60014; margin-bottom: 20px; }
        p { color: #555; line-height: 1.6; }
        .back-button { display: inline-block; margin-top: 30px; padding: 14px 24px; background-color: #e60014; color: #fff; border: none; border-radius: 8px; font-size: 18px; text-decoration: none; cursor: pointer; transition: background-color 0.3s, transform 0.2s, box-shadow 0.3s; }
        .back-button:hover { background-color: #cc0011; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2); }
    </style>
</head>
<body>
    <div class="container">
        <h3>Comandos enviados para processamento!</h3>
        <p>A tarefa de <?php echo ($action_type == 'block' ? 'bloqueio' : 'desbloqueio'); ?> dos MACs foi iniciada em segundo plano. O resultado será salvo no banco de dados. Você pode verificar o status no relatório.</p>
        <a href="index.html" class="back-button">Voltar</a>
        <a href="gerar_relatorio.php" class="back-button">Ver Relatório</a>
    </div>
</body>
</html>
<?php
} else {
    // Redireciona de volta para o formulário se o método não for POST
    header("Location: index.html");
    exit();
}
?>