@echo off
REM ===================================================
REM SCRIPT BASE DE RESTAURAÇÃO
REM Use este script como referência
REM ===================================================

echo ===================================================
echo    RESTAURAÇÃO DE BACKUP - CMTS Bloqueador
echo ===================================================
echo.

REM Solicitar confirmação
echo ⚠️  ATENÇÃO: Este processo vai substituir dados existentes!
echo.
set /p confirm="Digite 'SIM' para continuar ou qualquer coisa para cancelar: "
if /i not "%confirm%"=="SIM" (
    echo ❌ Operação cancelada pelo usuário.
    goto :end
)

echo.
echo ✅ Operação confirmada. Continuando...
echo.

REM 1. SOLICITAR NOME DO BACKUP
echo [1/3] Digite o nome da pasta de backup a restaurar:
echo (Exemplo: backup_20250829_145623)
echo.
set /p backup_name="Nome do backup: "
set backup_dir=%backup_name%

if not exist "%backup_dir%" (
    echo ❌ ERRO: Pasta de backup '%backup_dir%' não encontrada!
    echo Verifique se está no diretório correto.
    goto :end
)

echo ✅ Pasta de backup encontrada: %backup_dir%
echo.

REM 2. RESTAURAR BANCO DE DADOS
echo [2/3] Restaurando banco de dados...
echo.

if not exist "%backup_dir%\bloqueador_backup.sql" (
    echo ❌ ERRO: Arquivo de backup do banco não encontrado!
    goto :end
)

echo Digite a senha do MySQL quando solicitado abaixo:
echo Comando: mysql -u claro -p bloqueador ^< %backup_dir%\bloqueador_backup.sql
mysql -u claro -p bloqueador < "%backup_dir%\bloqueador_backup.sql"

if errorlevel 1 (
    echo ❌ ERRO: Falha na restauração do banco de dados
    echo Verifique:
    echo - Credenciais do MySQL (usuario: claro, senha: Bas.arrud@21)
    echo - Se o MySQL está rodando
    goto :end
)

echo ✅ Banco de dados restaurado com sucesso!
echo.

REM 3. MENSAGEM SOBRE RESTAURAÇÃO DE ARQUIVOS
echo [3/3] Instruções para restauração de arquivos:
echo.
echo ⚠️  IMPORTANTE: Para restaurar os arquivos, execute:
echo.
echo xcopy "%backup_dir%\arquivos\*.*" "C:\xampp\htdocs\bloqueador\" /E /I /H /Y
echo.
echo ou copie manualmente a pasta "%backup_dir%\arquivos" para "C:\xampp\htdocs\bloqueador\"
echo.
echo 💡 Dica: Se esta pasta estiver vazia, significa que não havia arquivos
echo    para backupar (tipicamente projetos novos).

echo.
echo ===================================================
echo         RESTAURAÇÃO CONCLUÍDA!
echo ===================================================
echo.
echo 🎯 Para testar o sistema restaurado:
echo     http://localhost/bloqueador/
echo.
echo 📋 Arquivos restaurados do backup: %backup_dir%
echo.

:end
echo.
echo Pressione qualquer tecla para fechar...
pause > nul