<?php
/**
 * Configurador automático de banco de dados
 * Interface gráfica para configurar .env
 */

// Verificar se formulário foi enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $env_content = "# Arquivo de configuração atualizado em " . date('Y-m-d H:i:s') . "\n";
    $env_content .= "# Usuário: " . $_SERVER['REMOTE_ADDR'] . "\n";
    $env_content .= "DB_HOST=" . trim($_POST['db_host']) . "\n";
    $env_content .= "DB_USER=" . trim($_POST['db_user']) . "\n";
    $env_content .= "DB_PASS=" . trim($_POST['db_pass']) . "\n";
    $env_content .= "DB_NAME=" . trim($_POST['db_name']) . "\n";
    $env_content .= "APP_ENV=" . trim($_POST['app_env']) . "\n";
    $env_content .= "LOG_LEVEL=" . trim($_POST['log_level']) . "\n";

    // Salvar arquivo .env
    $env_file = __DIR__ . '/.env';
    if (file_put_contents($env_file, $env_content)) {
        $mensagem = "✅ Configurações salvas com sucesso!<br>Aguarde 2 segundos para redirecionamento...";
        $redirect = true;
    } else {
        $mensagem = "❌ ERRO: Não foi possível salvar as configurações.<br>Verifique as permissões de escrita.";
        $redirect = false;
    }
} else {
    $mensagem = "";
    $redirect = false;
}

// Carregar configurações atuais para exibição
$config_atual = [];
if (file_exists(__DIR__ . '/.env')) {
    $config = require 'config.php';
    $config_atual = [
        'host' => $config['database']['host'],
        'user' => $config['database']['user'],
        'pass' => ($config['database']['pass'] ? '***CONFIGURADA***' : '(vazia)'),
        'name' => $config['database']['name'],
        'env' => $config['app']['env']
    ];
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurar Banco de Dados - CMTS</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f7f7f7;
            color: #333;
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .container {
            background-color: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 500px;
        }
        h1 {
            color: #e60014;
            text-align: center;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
        }
        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
            box-sizing: border-box;
            transition: border-color 0.3s;
        }
        input:focus, select:focus {
            border-color: #e60014;
            outline: none;
        }
        .btn {
            background-color: #e60014;
            color: #fff;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            width: 100%;
            margin-top: 10px;
            transition: background-color 0.3s;
        }
        .btn:hover {
            background-color: #cc0011;
        }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .current-config {
            background-color: #e9ecef;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-family: monospace;
            font-size: 12px;
        }
        .info {
            background-color: #d1ecf1;
            color: #0c5460;
            padding: 10px;
            border-radius: 4px;
            margin-top: 20px;
            font-size: 14px;
        }
    </style>

    <?php if ($redirect): ?>
    <script>
        setTimeout(function() {
            window.location.href = 'diagnostico_sistema.php';
        }, 2000);
    </script>
    <?php endif; ?>
</head>
<body>
    <div class="container">
        <h1>🔧 Configurar Banco de Dados</h1>

        <?php if ($mensagem): ?>
            <div class="<?php echo strpos($mensagem, '✅') === 0 ? 'success' : 'error'; ?>" style="text-align: center; margin-bottom: 20px; font-weight: bold;">
                <?php echo $mensagem; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($config_atual)): ?>
        <div class="current-config">
            <strong>Configuração Atual:</strong><br>
            Host: <?php echo htmlspecialchars($config_atual['host']); ?><br>
            Usuário: <?php echo htmlspecialchars($config_atual['user']); ?><br>
            Senha: <?php echo htmlspecialchars($config_atual['pass']); ?><br>
            Banco: <?php echo htmlspecialchars($config_atual['name']); ?><br>
            Ambiente: <?php echo htmlspecialchars($config_atual['env']); ?>
        </div>
        <?php endif; ?>

        <form method="post">
            <div class="form-group">
                <label for="db_host">Endereço do Servidor MySQL:</label>
                <input type="text" id="db_host" name="db_host" value="<?php echo !empty($config_atual['host']) ? htmlspecialchars($config_atual['host']) : 'localhost'; ?>" required>
            </div>

            <div class="form-group">
                <label for="db_user">Nome de Usuário MySQL:</label>
                <input type="text" id="db_user" name="db_user" value="<?php echo !empty($config_atual['user']) ? htmlspecialchars($config_atual['user']) : 'root'; ?>" required>
            </div>

            <div class="form-group">
                <label for="db_pass">Senha MySQL (deixe vazio se não há):</label>
                <input type="password" id="db_pass" name="db_pass" placeholder="Digite a senha se existir">
            </div>

            <div class="form-group">
                <label for="db_name">Nome do Banco de Dados:</label>
                <input type="text" id="db_name" name="db_name" value="<?php echo !empty($config_atual['name']) ? htmlspecialchars($config_atual['name']) : 'claro_cmts'; ?>" required>
            </div>

            <div class="form-group">
                <label for="app_env">Ambiente da Aplicação:</label>
                <select id="app_env" name="app_env" required>
                    <option value="development" <?php echo (!empty($config_atual['env']) && $config_atual['env'] === 'development') ? 'selected' : ''; ?>>Desenvolvimento</option>
                    <option value="production" <?php echo (!empty($config_atual['env']) && $config_atual['env'] === 'production') ? 'selected' : ''; ?>>Produção</option>
                </select>
            </div>

            <div class="form-group">
                <label for="log_level">Nível de Logs:</label>
                <select id="log_level" name="log_level" required>
                    <option value="DEBUG">DEBUG (Detalhado)</option>
                    <option value="INFO" selected>INFO (Padrão)</option>
                    <option value="WARNING">WARNING (Apenas avisos)</option>
                    <option value="ERROR">ERROR (Apenas erros)</option>
                </select>
            </div>

            <button type="submit" class="btn">Salvar Configurações</button>
        </form>

        <div class="info">
            <strong>💡 Dicas Rápidas:</strong><br>
            • XAMPP usa <strong>root</strong> sem senha por padrão<br>
            • phpMyAdmin: Acesse via <strong>http://localhost/phpmyadmin</strong><br>
            • Criar banco: Use <code>CREATE DATABASE claro_cmts;</code><br><br>
            <a href="diagnostico_sistema.php" style="color: #007bff; text-decoration: underline;">
                ⟵ Voltar para diagnóstico
            </a> |
            <a href="index.html" style="color: #007bff; text-decoration: underline;">
                Ir para interface principal ⟶
            </a>
        </div>
    </div>
</body>
</html>