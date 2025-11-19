<?php
/**
 * Script de diagnóstico do sistema CMTS
 * Testa conexões básicas e gera logs para debugging
 */

// Definir zona horária
date_default_timezone_set('America/Sao_Paulo');

// Incluir classes necessárias
require 'SecurityUtils.php';
require 'conexao.php';

echo "<h1>Diagnóstico do Sistema CMTS</h1>";
echo "<p>Data/Hora: " . date('Y-m-d H:i:s') . "</p>";

// Testar conexão banco de dados
echo "<h2>Teste de Conexão BD</h2>";
try {
    if ($conn && !$conn->connect_error) {
        echo "<p>✅ Conexão com banco estabelecida</p>";
        echo "<p>Charset: " . $conn->character_set_name() . "</p>";

        // Testar select simples
        $result = $conn->query("SELECT 1 as test");
        if ($result) {
            $row = $result->fetch_assoc();
            echo "<p>✅ Query de teste executada: " . $row['test'] . "</p>";
        } else {
            echo "<p>❌ Falha na query de teste: " . $conn->error . "</p>";
        }
    } else {
        echo "<p>❌ Falha na conexão: " . ($conn ? $conn->connect_error : 'Objeto conn é null') . "</p>";
    }
} catch (Exception $e) {
    echo "<p>❌ Exceção na conexão: " . $e->getMessage() . "</p>";
}

// Testar arquivos críticos
echo "<h2>Teste de Arquivos Críticos</h2>";
$critical_files = [
    'SecurityUtils.php' => 'Utilitários de Segurança',
    'testar_autenticacao.py' => 'Script de autenticação SSH',
    'executar_comandos.py' => 'Script de execução de comandos',
    'salvar_log_banco.php' => 'Script de persistência'
];

foreach ($critical_files as $file => $description) {
    if (file_exists(__DIR__ . '/' . $file)) {
        echo "<p>✅ $description ($file) - OK</p>";
    } else {
        echo "<p>❌ $description ($file) - ARQUIVO NÃO ENCONTRADO</p>";
    }
}

// Testar permissões de escrita nos logs
echo "<h2>Teste de Diretórios de Logs</h2>";
$log_dirs = ['logs'];

foreach ($log_dirs as $dir) {
    $full_path = __DIR__ . '/' . $dir;
    if (is_dir($full_path)) {
        echo "<p>✅ Diretório $dir existe</p>";
        if (is_writable($full_path)) {
            echo "<p>✅ Diretório $dir tem permissões de escrita</p>";
        } else {
            echo "<p>❌ Diretório $dir NÃO TEM permissões de escrita</p>";
        }
    } else {
        echo "<p>❌ Diretório $dir NÃO EXISTE</p>";
        if (mkdir($full_path, 0777, true)) {
            echo "<p>✅ Diretório $dir CRIADO com sucesso</p>";
        } else {
            echo "<p>❌ FALHA ao criar diretório $dir</p>";
        }
    }
}

// Testar permissões de execução de comandos
echo "<h2>Teste de Execução de Comandos</h2>";
$test_commands = ['php --version', 'python --version'];

foreach ($test_commands as $cmd) {
    $output = shell_exec($cmd);
    if ($output) {
        echo "<p>✅ Comando '$cmd' executado: " . substr(trim($output), 0, 50) . "...</p>";
    } else {
        echo "<p>❌ Comando '$cmd' falhou ou não retornou output</p>";
    }
}

// Testar permissões arquivo log específico
echo "<h2>Teste de Permissões Arquivo Log</h2>";
$test_log_file = __DIR__ . '/logs/diagnostic_test.log';
$test_message = "Teste de diagnóstico - " . date('Y-m-d H:i:s') . "\n";
$log_result = error_log($test_message, 3, $test_log_file);

if ($log_result && file_exists($test_log_file)) {
    echo "<p>✅ Log escrito com sucesso em $test_log_file</p>";
} else {
    echo "<p>❌ FALHA ao escrever log em $test_log_file</p>";
}

// Informações do sistema
echo "<h2>Informações do Sistema</h2>";
echo "<p>Sistema Operacional: " . PHP_OS . "</p>";
echo "<p>Versão PHP: " . PHP_VERSION . "</p>";
echo "<p>Diretório atual: " . __DIR__ . "</p>";

// Teste de segurança básico
echo "<h2>Teste de Segurança Básico</h2>";
$safety_tests = [
    '<script>alert("xss")</script>' => 'Teste XSS básico',
    'rm -rf /' => 'Comando perigoso',
    '../../../etc/passwd' => 'Path traversal'
];

foreach ($safety_tests as $test_input => $description) {
    if (SecurityUtils::detectAttackPatterns($test_input)) {
        echo "<p>✅ $description detectado corretamente</p>";
    } else {
        echo "<p>❌ $description NÃO FOI DETECTADO</p>";
    }
}

echo "<h2>Finalização do Diagnóstico</h2>";
echo "<p>📝 Verifique os logs em /logs/ para mais detalhes técnicos</p>";
echo "<p>🔄 Execute este diagnóstico sempre que houver problemas</p>";

$conn->close();
?>