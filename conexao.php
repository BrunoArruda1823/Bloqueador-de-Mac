<?php
/**
 * Conexão segura com banco de dados usando configuração externa
 * Remove credenciais hardcoded para maior segurança
 */

// Define o fuso horário para o Brasil (horário de São Paulo)
date_default_timezone_set('America/Sao_Paulo');

// Carregar configurações
$config = require 'config.php';

// Verificar se .env existe, senão criar com configurações padrão seguras
if (!file_exists(__DIR__ . '/.env')) {
    $env_content = "# Arquivo de configuração criado automaticamente\n";
    $env_content .= "# IMPORTANTE: Substitua essas credenciais por valores reais\n";
    $env_content .= "DB_HOST=localhost\n";
    $env_content .= "DB_USER=root\n";  // Usuário padrão XAMPP
    $env_content .= "DB_PASS=\n";      // Senha vazia por padrão no XAMPP
    $env_content .= "DB_NAME=claro_cmts\n";
    $env_content .= "APP_ENV=development\n";
    $env_content .= "LOG_LEVEL=INFO\n";

    file_put_contents(__DIR__ . '/.env', $env_content);
    error_log("[" . date('Y-m-d H:i:s') . "] ARQUIVO .env CRIADO AUTOMATICAMENTE\n", 3, __DIR__ . '/logs/db_connection.log');
}

// Extrair configurações do banco
$db = $config['database'];

// Criar conexão usando configurações seguras com retry automático
$conn = null;
$max_retries = 3;
$retry_delay = 2; // segundos

for ($i = 0; $i < $max_retries; $i++) {
    try {
        $conn = new mysqli($db['host'], $db['user'], $db['pass'], $db['name']);
        if (!$conn->connect_error) {
            break; // Conexão bem-sucedida
        }
    } catch (Exception $e) {
        // Log da tentativa falhada
    }

    if ($i < $max_retries - 1) {
        sleep($retry_delay); // Aguardar antes de tentar novamente
    }
}

if (!$conn || $conn->connect_error) {
    // Fallback: tentar localhost como fallback comum
    $conn = new mysqli('localhost', $db['user'], $db['pass'], $db['name']);
}

// Log diagnóstico da tentativa de conexão
$log_diagnostic = "[" . date('Y-m-d H:i:s') . "] TENTATIVA CONEXAO DB - Host: {$db['host']}, User: {$db['user']}, DB: {$db['name']}\n";
error_log($log_diagnostic, 3, __DIR__ . '/logs/db_connection.log');

// Verificar conexão
if ($conn->connect_error) {
    // Log detalhado para debugging
    $db_error_log = "[" . date('Y-m-d H:i:s') . "] ERRO CONEXAO DB - Código: {$conn->connect_errno}, Mensagem: {$conn->connect_error}\n";
    $db_error_log .= "Configuração: Host={$db['host']}, User={$db['user']}, DB={$db['name']}, ENV={$config['app']['env']}\n";
    error_log($db_error_log, 3, __DIR__ . '/logs/db_connection.log');

    // Evitar expor detalhes sensíveis em produção
    $env = $config['app']['env'];
    if ($env === 'production') {
        error_log("Falha na conexão com banco de dados: " . $conn->connect_error);
        die("Falha na conexão com o banco de dados. Entre em contato com o administrador.");
    } else {
        die("Falha na conexão com o banco de dados: " . $conn->connect_error);
    }
}

// Configurar charset para UTF-8
$conn->set_charset("utf8");

// Log de sucesso da conexão para debugging
$success_log = "[" . date('Y-m-d H:i:s') . "] CONEXAO DB SUCEDIDA\n";
error_log($success_log, 3, __DIR__ . '/logs/db_connection.log');
?>
