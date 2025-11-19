@echo off 
REM =================================================== 
REM SCRIPT DE RESTAURAÇÃO - CMTS Bloqueador 
REM =================================================== 
 
echo =================================================== 
echo   RESTAURANDO BACKUP - CMTS Bloqueador 
echo =================================================== 
echo. 
echo [1/2] Restaurando banco de dados... 
echo ATENÇÃO: Digite a senha do MySQL quando solicitado 
mysql -u claro -p bloqueador < bloqueador_backup.sql 
if errorlevel 1 goto error_db 
echo ✅ Banco de dados restaurado 
echo. 
echo [2/2] Restaurando arquivos... 
echo Copie a pasta 'arquivos' para C:\xampp\htdocs\bloqueador\ 
echo. 
echo ✅ Restauração concluída! 
echo Acesse: http://localhost/bloqueador/ 
goto :end 
 
:error_db 
echo ❌ ERRO na restauração do banco 
echo Verifique as credenciais do MySQL 
 
:end 
pause 
