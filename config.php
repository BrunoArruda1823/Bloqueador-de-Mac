<?php
/**
 * Configuração centralizada com suporte a variáveis de ambiente (.env)
 * Substitui credenciais hardcoded por configurações seguras
 */

// Função para carregar variáveis de ambiente do arquivo .env
function loadEnv($path) {
    if (!file_exists($path)) {
        return false;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue; // Ignorar comentários
        }

        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);

        if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
            putenv(sprintf('%s=%s', $name, $value));
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
    return true;
}

// Carregar arquivo .env se existir
$envPath = __DIR__ . '/.env';
loadEnv($envPath);

// Configurações do banco de dados com fallbacks seguros
$db_config = [
    'host' => getenv('DB_HOST') ?: 'localhost',
    'user' => getenv('DB_USER') ?: 'claro_user',
    'pass' => getenv('DB_PASS') ?: 'SuaSenhaForteAqui',
    'name' => getenv('DB_NAME') ?: 'claro_cmts'
];

// Configurações de aplicação
$app_config = [
    'env' => getenv('APP_ENV') ?: 'development',
    'log_level' => getenv('LOG_LEVEL') ?: 'INFO'
];

// Retornar configurações
return [
    'database' => $db_config,
    'app' => $app_config
];