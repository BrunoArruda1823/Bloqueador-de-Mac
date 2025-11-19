@echo off
REM ===================================================
REM BACKUP COMPLETO - Sistema CMTS Bloqueador
REM Data: 29/08/2025
REM ===================================================

echo ===================================================
echo   BACKUP COMPLETO - CMTS Bloqueador
echo   Data/Hora: %date% %time%
echo ===================================================
echo.

REM 1. CRIAR DIRETORIO DE BACKUP
echo [1/4] Criando diretorio de backup...
if not exist "backup_%date:~6,4%%date:~3,2%%date:~0,2%_%time:~0,2%%time:~3,2%" (
    mkdir "backup_%date:~6,4%%date:~3,2%%date:~0,2%_%time:~0,2%%time:~3,2%"
)
set BACKUP_DIR=backup_%date:~6,4%%date:~3,2%%date:~0,2%_%time:~0,2%%time:~3,2%
echo ✅ Diretório criado: %BACKUP_DIR%
echo.

REM 2. BACKUP DO BANCO DE DADOS
echo [2/4] Fazendo backup do banco de dados...
mysqldump -u claro -pBas.arrud@21 bloqueador > "%BACKUP_DIR%\bloqueador_backup.sql"
if errorlevel 1 (
    echo ❌ ERRO: Falha no backup do banco de dados
    echo 💡 Dica: Verifique se o MySQL está rodando
    goto :end
)
echo ✅ Backup do banco salvo em: %BACKUP_DIR%\bloqueador_backup.sql
echo.

REM 3. BACKUP DOS ARQUIVOS
echo [3/4] Fazendo backup dos arquivos...
xcopy "C:\xampp\htdocs\bloqueador\*" "%BACKUP_DIR%\arquivos\" /E /I /H /Y /EXCLUDE:exclude_backup.txt
if not exist "%BACKUP_DIR%\arquivos" (
    mkdir "%BACKUP_DIR%\arquivos"
    xcopy "*" "%BACKUP_DIR%\arquivos\" /E /I /H /Y
)
echo ✅ Arquivos backupados em: %BACKUP_DIR%\arquivos\
echo.

REM 4. CRIAR ARQUIVO DE INFORMAÇÕES DO BACKUP
echo [4/4] Criando arquivo de informações...
echo =================================================== > "%BACKUP_DIR%\backup_info.txt"
echo    BACKUP CMTS BLOQUEADOR - INFORMAÇÕES    >> "%BACKUP_DIR%\backup_info.txt"
echo =================================================== >> "%BACKUP_DIR%\backup_info.txt"
echo. >> "%BACKUP_DIR%\backup_info.txt"
echo Data/Hora: %date% %time% >> "%BACKUP_DIR%\backup_info.txt"
echo Computador: %computername% >> "%BACKUP_DIR%\backup_info.txt"
echo Usuario: %username% >> "%BACKUP_DIR%\backup_info.txt"
echo. >> "%BACKUP_DIR%\backup_info.txt"
echo CONTEUDO DO BACKUP: >> "%BACKUP_DIR%\backup_info.txt"
for %%f in ("%BACKUP_DIR%\*.*") do echo - %%~nxf >> "%BACKUP_DIR%\backup_info.txt"
for /d %%d in ("%BACKUP_DIR%\*") do echo - %%~nxd\ >> "%BACKUP_DIR%\backup_info.txt"
echo. >> "%BACKUP_DIR%\backup_info.txt"
echo PARA RESTAURAR: >> "%BACKUP_DIR%\backup_info.txt"
echo 1. Execute: %BACKUP_DIR%\restaurar_backup.bat >> "%BACKUP_DIR%\backup_info.txt"
echo 2. Ou execute manualmente: >> "%BACKUP_DIR%\backup_info.txt"
echo    - Importe %BACKUP_DIR%\bloqueador_backup.sql no phpMyAdmin >> "%BACKUP_DIR%\backup_info.txt"
echo    - Copie %BACKUP_DIR%\arquivos\ para C:\xampp\htdocs\bloqueador\ >> "%BACKUP_DIR%\backup_info.txt"
echo. >> "%BACKUP_DIR%\backup_info.txt"
echo =================================================== >> "%BACKUP_DIR%\backup_info.txt"

echo ✅ Informações do backup salvas em: %BACKUP_DIR%\backup_info.txt
echo.

REM 5. CRIAR SCRIPT DE RESTAURAÇÃO
echo @echo off > "%BACKUP_DIR%\restaurar_backup.bat"
echo REM =================================================== >> "%BACKUP_DIR%\restaurar_backup.bat"
echo REM SCRIPT DE RESTAURAÇÃO - CMTS Bloqueador >> "%BACKUP_DIR%\restaurar_backup.bat"
echo REM =================================================== >> "%BACKUP_DIR%\restaurar_backup.bat"
echo. >> "%BACKUP_DIR%\restaurar_backup.bat"
echo echo =================================================== >> "%BACKUP_DIR%\restaurar_backup.bat"
echo echo   RESTAURANDO BACKUP - CMTS Bloqueador >> "%BACKUP_DIR%\restaurar_backup.bat"
echo echo =================================================== >> "%BACKUP_DIR%\restaurar_backup.bat"
echo echo. >> "%BACKUP_DIR%\restaurar_backup.bat"
echo echo [1/2] Restaurando banco de dados... >> "%BACKUP_DIR%\restaurar_backup.bat"
echo echo ATENÇÃO: Digite a senha do MySQL quando solicitado >> "%BACKUP_DIR%\restaurar_backup.bat"
echo mysql -u claro -p bloqueador ^< bloqueador_backup.sql >> "%BACKUP_DIR%\restaurar_backup.bat"
echo if errorlevel 1 goto error_db >> "%BACKUP_DIR%\restaurar_backup.bat"
echo echo ✅ Banco de dados restaurado >> "%BACKUP_DIR%\restaurar_backup.bat"
echo echo. >> "%BACKUP_DIR%\restaurar_backup.bat"
echo echo [2/2] Restaurando arquivos... >> "%BACKUP_DIR%\restaurar_backup.bat"
echo echo Copie a pasta 'arquivos' para C:\xampp\htdocs\bloqueador\ >> "%BACKUP_DIR%\restaurar_backup.bat"
echo echo. >> "%BACKUP_DIR%\restaurar_backup.bat"
echo echo ✅ Restauração concluída! >> "%BACKUP_DIR%\restaurar_backup.bat"
echo echo Acesse: http://localhost/bloqueador/ >> "%BACKUP_DIR%\restaurar_backup.bat"
echo goto :end >> "%BACKUP_DIR%\restaurar_backup.bat"
echo. >> "%BACKUP_DIR%\restaurar_backup.bat"
echo :error_db >> "%BACKUP_DIR%\restaurar_backup.bat"
echo echo ❌ ERRO na restauração do banco >> "%BACKUP_DIR%\restaurar_backup.bat"
echo echo Verifique as credenciais do MySQL >> "%BACKUP_DIR%\restaurar_backup.bat"
echo. >> "%BACKUP_DIR%\restaurar_backup.bat"
echo :end >> "%BACKUP_DIR%\restaurar_backup.bat"
echo pause >> "%BACKUP_DIR%\restaurar_backup.bat"

echo ✅ Script de restauração criado: %BACKUP_DIR%\restaurar_backup.bat
echo.

REM 6. FINALIZAÇÃO
echo ===================================================
echo           BACKUP CONCLUÍDO COM SUCESSO!
echo ===================================================
echo.
echo 📂 Localização: %CD%\%BACKUP_DIR%
echo 🗃️  Arquivos backupados:
echo    - Banco de dados: bloqueador_backup.sql
echo    - Arquivos: %BACKUP_DIR%\arquivos\
echo    - Info: backup_info.txt
echo    - Script restauração: restaurar_backup.bat
echo.
echo 💾 TAMANHO DOS ARQUIVOS:
dir "%BACKUP_DIR%"
echo.
echo ✅ BACKUP PRONTO PARA USO!
echo.

:end
echo Pressione qualquer tecla para fechar...
pause > nul