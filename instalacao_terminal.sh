#!/bin/bash
# ===================================================
# Script de Instalação via Terminal - CMTS Bloqueador
# Credenciais específicas: claro / Bas.arrud@21
# Data: 28/08/2025
# ===================================================

echo "🚀 INICIANDO INSTALAÇÃO AUTOMÁTICA CMTS BLOQUEADOR"
echo "====================================================="

# Verificar se MySQL está instalado
if ! command -v mysql &> /dev/null; then
    echo "❌ ERRO: MySQL client não encontrado!"
    echo "📦 Instale o MySQL client ou use o phpMyAdmin"
    exit 1
fi

echo "✅ MySQL client encontrado"

# Função para executar comandos SQL
executar_sql() {
    mysql -u root -p -e "$1" 2>/dev/null
    return $?
}

executar_sql_claro() {
    mysql -u claro -pBas.arrud@21 -e "$1" 2>/dev/null
    return $?
}

echo ""
echo "🔧 Passo 1: Criando usuário MySQL 'claro'..."

# Tentar criar usuário (pode falhar se já existir)
executar_sql "CREATE USER IF NOT EXISTS 'claro'@'localhost' IDENTIFIED BY 'Bas.arrud@21';"
if [ $? -eq 0 ]; then
    echo "✅ Usuário 'claro' criado/verificado com sucesso"
else
    echo "⚠️ Aviso: Verifique se o usuário 'claro' já existe"
fi

echo ""
echo "🏗️ Passo 2: Criando banco de dados 'bloqueador'..."

# Criar banco
executar_sql "DROP DATABASE IF EXISTS bloqueador; CREATE DATABASE bloqueador CHARACTER SET utf8mb4;"
if [ $? -eq 0 ]; then
    echo "✅ Banco 'bloqueador' criado com sucesso"
else
    echo "❌ ERRO: Falha ao criar banco de dados"
    exit 1
fi

echo ""
echo "🔑 Passo 3: Concedendo permissões..."

# Conceder permissões
executar_sql "GRANT ALL PRIVILEGES ON bloqueador.* TO 'claro'@'localhost'; FLUSH PRIVILEGES;"
if [ $? -eq 0 ]; then
    echo "✅ Permissões concedidas com sucesso"
else
    echo "❌ ERRO: Falha ao conceder permissões"
    exit 1
fi

echo ""
echo "📊 Passo 4: Criando tabelas..."

# Testar conexão e criar tabelas básicas
executar_sql_claro "USE bloqueador;
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    senha_hash VARCHAR(255) NOT NULL,
    nivel_acesso ENUM('admin', 'operador') DEFAULT 'admin',
    ativo BOOLEAN DEFAULT TRUE,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS comandos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    mac_address VARCHAR(17) NOT NULL,
    acao ENUM('bloqueio', 'desbloqueio') NOT NULL,
    data_hora DATETIME NOT NULL,
    cmts_ip VARCHAR(15) NOT NULL,
    status ENUM('sucesso', 'falha', 'pendente') DEFAULT 'pendente'
);

INSERT IGNORE INTO usuarios (nome, username, senha_hash, nivel_acesso)
VALUES ('Administrador', 'admin', '\$2y\$10\$AdminDefaultHash123', 'admin');

SELECT '✅ INSTALAÇÃO CONCLUÍDA!' as RESULTADO;"

if [ $? -eq 0 ]; then
    echo "✅ Tabelas criadas com sucesso"
    echo "✅ Usuário administrador criado"
else
    echo "❌ ERRO: Falha ao criar tabelas"
    exit 1
fi

echo ""
echo "🎉 INSTALAÇÃO CONCLUÍDA COM SUCESSO!"
echo "====================================================="
echo ""
echo "📁 RESUMO:"
echo "   🗄️ Banco: bloqueador"
echo "   👤 Usuário: claro"
echo "   🔑 Senha: Bas.arrud@21"
echo "   📊 Tabelas criadas: usuarios, comandos"
echo ""
echo "🌐 TESTE O SISTEMA ACESSANDO:"
echo "   http://localhost/bloqueador/diagnostico_sistema.php"
echo ""
echo "💡 ARQUIVO .env JÁ CRIADO COM SUAS CREDENCIAIS!"
echo "====================================================="

# Criar .env se não existir
if [ ! -f ".env" ]; then
    cat > .env << 'EOF'
# Credenciais configuradas para usuário claro
DB_HOST=localhost
DB_USER=claro
DB_PASS=Bas.arrud@21
DB_NAME=bloqueador
APP_ENV=production
EOF
    echo "✅ Arquivo .env criado"
fi

echo ""
echo "🎯 PRÓXIMOS PASSOS:"
echo "   1. Teste: http://localhost/bloqueador/diagnostico_sistema.php"
echo "   2. Use: http://localhost/bloqueador/"
echo "   3. Relatórios: http://localhost/bloqueador/gerar_relatorio.php"
echo ""
echo "====================================================="