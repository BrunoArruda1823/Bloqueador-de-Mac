<?php
/**
 * Script para fazer backup do banco de dados
 */

// Carregar variáveis do .env diretamente
$envPath = __DIR__ . '/.env';
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        list($name, $value) = explode('=', $line, 2);
        $_ENV[trim($name)] = trim($value);
    }
}

// Configurações do banco
$db_host = $_ENV['DB_HOST'] ?? 'localhost';
$db_user = $_ENV['DB_USER'] ?? 'claro';
$db_pass = $_ENV['DB_PASS'] ?? '';
$db_name = $_ENV['DB_NAME'] ?? 'bloqueador';

// Criar nome do diretório de backup
$timestamp = date('Ymd_Hi');
$backup_dir = "backup_{$timestamp}";

// Criar diretório se não existir
if (!file_exists($backup_dir)) {
    mkdir($backup_dir, 0777, true);
    echo "✅ Diretório criado: {$backup_dir}\n";
}

// Nome do arquivo de backup
$backup_file = "{$backup_dir}/bloqueador_backup.sql";

echo "Fazendo backup do banco de dados via PHP...\n";

// Conectar ao banco
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("❌ Erro na conexão: " . $conn->connect_error . "\n");
}

$conn->set_charset("utf8");

$backup_content = "-- Backup do banco de dados {$db_name}\n";
$backup_content .= "-- Data: " . date('Y-m-d H:i:s') . "\n\n";

// Obter lista de tabelas
$result = $conn->query("SHOW TABLES");
$tables = [];
while ($row = $result->fetch_array()) {
    $tables[] = $row[0];
}

echo "Total de tabelas: " . count($tables) . "\n";

foreach ($tables as $table) {
    echo "Exportando tabela: {$table}...";
    
    // Estrutura da tabela
    $result = $conn->query("SHOW CREATE TABLE `{$table}`");
    $row = $result->fetch_array();
    $backup_content .= "\n-- Estrutura da tabela `{$table}`\n";
    $backup_content .= "DROP TABLE IF EXISTS `{$table}`;\n";
    $backup_content .= $row[1] . ";\n\n";
    
    // Dados da tabela
    $result = $conn->query("SELECT * FROM `{$table}`");
    $num_rows = $result->num_rows;
    
    if ($num_rows > 0) {
        $backup_content .= "-- Dados da tabela `{$table}` ({$num_rows} registros)\n";
        while ($row = $result->fetch_assoc()) {
            $values = array_map(function($val) use ($conn) {
                return is_null($val) ? 'NULL' : "'" . $conn->real_escape_string($val) . "'";
            }, array_values($row));
            $backup_content .= "INSERT INTO `{$table}` VALUES (" . implode(', ', $values) . ");\n";
        }
        $backup_content .= "\n";
    }
    
    echo " OK ({$num_rows} registros)\n";
}

$conn->close();

// Salvar arquivo de backup
file_put_contents($backup_file, $backup_content);

if (file_exists($backup_file)) {
    $size = filesize($backup_file);
    echo "\n✅ Backup criado com sucesso!\n";
    echo "📂 Arquivo: {$backup_file}\n";
    echo "💾 Tamanho: " . number_format($size / 1024, 2) . " KB\n";
    
    // Criar arquivo de informações
    $info_file = "{$backup_dir}/backup_info.txt";
    $info = "===================================================\n";
    $info .= "   BACKUP CMTS BLOQUEADOR - INFORMAÇÕES\n";
    $info .= "===================================================\n\n";
    $info .= "Data/Hora: " . date('d/m/Y H:i:s') . "\n";
    $info .= "Banco de dados: {$db_name}\n";
    $info .= "Arquivo: bloqueador_backup.sql\n";
    $info .= "Tamanho: " . number_format($size / 1024, 2) . " KB\n";
    $info .= "Tabelas: " . count($tables) . "\n\n";
    $info .= "PARA RESTAURAR:\n";
    $info .= "mysql -u {$db_user} -p {$db_name} < bloqueador_backup.sql\n";
    
    file_put_contents($info_file, $info);
    echo "✅ Arquivo de informações criado: {$info_file}\n";
    
    echo "\n✅ BACKUP CONCLUÍDO COM SUCESSO!\n";
    echo "📁 Diretório: {$backup_dir}\n";
} else {
    echo "❌ Falha ao criar arquivo de backup\n";
    exit(1);
}
?>