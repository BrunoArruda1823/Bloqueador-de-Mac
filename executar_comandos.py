# -*- coding: utf-8 -*-
import paramiko
import sys
import time
import re
import subprocess
import os
import warnings

# Desativa avisos para evitar poluir a saída para o PHP
warnings.filterwarnings("ignore", category=UserWarning, module="paramiko")
warnings.filterwarnings("ignore", category=DeprecationWarning)

def send_command_and_wait(shell, command, prompt, timeout=10):
    """
    Envia um comando para o shell e espera até que o prompt seja detectado na saída.
    Isso garante que o CMTS tenha processado o comando antes de continuar.
    """
    shell.send(command + '\n')
    start_time = time.time()
    output = ''
    while not output.strip().endswith(prompt):
        if time.time() - start_time > timeout:
            raise Exception(f"Timeout esperando por resposta após o comando: {command}")
        if shell.recv_ready():
            output += shell.recv(65535).decode('utf-8', errors='ignore')
        time.sleep(0.5)
    return output

def enviar_comandos(cmts_ip, macs_string, cmts_type, action_type, ssh_user, ssh_pass):
    """
    Conecta via SSH ao CMTS, executa os comandos para cada MAC da lista lida,
    baseado no tipo de CMTS (Cisco ou ARRIS) e na ação (bloqueio ou desbloqueio).
    """
    macs_list = macs_string.split(',')
    macs_list = [mac.strip() for mac in macs_list if mac.strip()]
    
    log_output = ""
    ssh = None
    shell = None
    cmts_name = "Nao_Identificado"
    cmts_prompt = "#"

    if not macs_list:
        log_output += "Erro: Nenhuma MAC válida encontrada para processar."
        print(log_output)
        return
    
    def format_mac_arris(mac):
        """Formata o MAC para o padrão ARRIS (xx:xx:xx:xx:xx:xx)."""
        mac_clean = re.sub(r'[^0-9a-fA-F]', '', mac)
        return ':'.join(mac_clean[i:i+2] for i in range(0, 12, 2))

    def format_mac_cisco(mac):
        """Formata o MAC para o padrão Cisco (xxxx.xxxx.xxxx)."""
        mac_clean = re.sub(r'[^0-9a-fA-F]', '', mac)
        return '.'.join(mac_clean[i:i+4] for i in range(0, 12, 4))
        
    def format_mac_cisco_hotlist(mac):
        """Formata o MAC para o padrão Cisco Hotlist (xx:xx:xx:xx:xx:xx)."""
        mac_clean = re.sub(r'[^0-9a-fA-F]', '', mac)
        return ':'.join(mac_clean[i:i+2] for i in range(0, 12, 2))

    try:
        ssh = paramiko.SSHClient()
        ssh.load_system_host_keys()
        ssh.set_missing_host_key_policy(paramiko.AutoAddPolicy())
        ssh.connect(cmts_ip, username=ssh_user, password=ssh_pass, port=22, timeout=10)
        shell = ssh.invoke_shell()
        
        time.sleep(2)
        initial_output = shell.recv(65535).decode('utf-8', errors='ignore')
        match = re.search(r'([a-zA-Z0-9_-]+)#{1,2}', initial_output)
        if match:
            cmts_name = match.group(1).strip()
        
        cmts_type = cmts_type.lower()
        
        log_output += f"Conexão SSH estabelecida com o CMTS {cmts_ip} ({cmts_name}).\n"
        log_output += f"Usuário SSH utilizado: {ssh_user}\n"  # Novo: Identificar usuário SSH nos logs
        
        for mac in macs_list:
            if cmts_type == 'cisco':
                mac_formatted_hotlist = format_mac_cisco_hotlist(mac)
                mac_formatted_reset = format_mac_cisco(mac)
                
                log_output += f"Preparando comandos de {'bloqueio' if action_type == 'bloqueio' else 'desbloqueio'} para Cisco MAC: {mac_formatted_hotlist}\n"
                
                output_conf = send_command_and_wait(shell, "conf t", prompt="#")
                log_output += f"Saída do CMTS para 'conf t':\n{output_conf}\n"
                
                command_hotlist = f"{'no ' if action_type == 'desbloqueio' else ''}cable privacy hotlist cm {mac_formatted_hotlist}"
                output_hotlist = send_command_and_wait(shell, command_hotlist, prompt="#")
                log_output += f"Saída do CMTS para '{command_hotlist}':\n{output_hotlist}\n"
                
                output_exit = send_command_and_wait(shell, "exit", prompt=cmts_prompt)
                log_output += f"Saída do CMTS para 'exit':\n{output_exit}\n"
                
                command_reset = f"clear cable modem {mac_formatted_reset} reset"
                output_reset = send_command_and_wait(shell, command_reset, prompt=cmts_prompt)
                log_output += f"Saída do CMTS para '{command_reset}':\n{output_reset}\n"
                
            elif cmts_type == 'arris':
                mac_formatted_deny = format_mac_arris(mac)
                mac_formatted_reset = format_mac_arris(mac)
                
                log_output += f"Preparando comandos de {'bloqueio' if action_type == 'bloqueio' else 'desbloqueio'} para ARRIS/CASA MAC: {mac_formatted_deny}\n"
                
                output_conf = send_command_and_wait(shell, "conf", prompt="#")
                log_output += f"Saída do CMTS para 'conf':\n{output_conf}\n"
                
                command_deny = f"{'no ' if action_type == 'desbloqueio' else ''}cable modem deny {mac_formatted_deny}"
                output_deny = send_command_and_wait(shell, command_deny, prompt="#")
                log_output += f"Saída do CMTS para '{command_deny}':\n{output_deny}\n"
                
                output_exit = send_command_and_wait(shell, "exit", prompt=cmts_prompt)
                log_output += f"Saída do CMTS para 'exit':\n{output_exit}\n"
                
                if action_type == 'desbloqueio':
                    command_delete = f"clear cable modem {mac_formatted_reset} delete"
                    output_delete = send_command_and_wait(shell, command_delete, prompt=cmts_prompt)
                    log_output += f"Saída do CMTS para '{command_delete}':\n{output_delete}\n"
                
                command_reset = f"clear cable modem {mac_formatted_reset} reset"
                output_reset = send_command_and_wait(shell, command_reset, prompt=cmts_prompt)
                log_output += f"Saída do CMTS para '{command_reset}':\n{output_reset}\n"
            else:
                log_output += f"ERRO: Tipo de CMTS '{cmts_type}' desconhecido. Ignorando MAC {mac}.\n"
                continue

    except paramiko.AuthenticationException:
        log_output += "ERRO: O usuário ou a senha SSH estão incorretos.\n"
    except paramiko.SSHException as e:
        log_output += f"ERRO: Problema de SSH. Verifique o IP e a conectividade: {e}\n"
    except Exception as e:
        log_output += f"ERRO: Ocorreu um erro inesperado: {e}\n"
    finally:
        if shell:
            shell.close()
        if ssh and ssh.get_transport() and ssh.get_transport().is_active():
            ssh.close()
            log_output += "Conexão SSH fechada.\n"

    log_output += "\nTodos os MACs da lista foram processados.\n"
    
    if os.name == 'nt':
        php_path = 'C:/xampp/php/php.exe'
    else:
        php_path = '/usr/bin/php'
        
    try:
        subprocess.run([php_path, "salvar_log_banco.php", macs_string, log_output, cmts_ip, cmts_name, action_type, cmts_type], check=True, text=True)
    except subprocess.CalledProcessError as e:
        print(f"Erro ao chamar o script PHP: {e}")
        print(f"Saída do PHP: {e.stdout}")
        print(f"Erro do PHP: {e.stderr}")
    except FileNotFoundError:
        print(f"Erro fatal: O executável do PHP não foi encontrado no caminho especificado: {php_path}")


if __name__ == "__main__":
    if len(sys.argv) < 7:
        print("Uso: python executar_comandos.py <IP_CMTS> <macs_string> <tipo_cmts> <tipo_acao> <usuario_ssh> <senha_ssh>")
        sys.exit(1)

    cmts_ip = sys.argv[1]
    macs_string = sys.argv[2]
    cmts_type = sys.argv[3]
    action_type = sys.argv[4]
    ssh_user = sys.argv[5]
    ssh_pass = sys.argv[6]

    enviar_comandos(cmts_ip, macs_string, cmts_type, action_type, ssh_user, ssh_pass)