import paramiko
import sys

# Desativa avisos para evitar poluir a saída para o PHP
import warnings
warnings.filterwarnings("ignore", category=UserWarning, module="paramiko")

if __name__ == "__main__":
    if len(sys.argv) < 4:
        print("ERRO: Uso: python testar_autenticacao.py <IP_CMTS> <usuario_ssh> <senha_ssh>")
        sys.exit(1)

    cmts_ip = sys.argv[1]
    ssh_user = sys.argv[2]
    ssh_pass = sys.argv[3]
    
    try:
        ssh = paramiko.SSHClient()
        ssh.load_system_host_keys()
        ssh.set_missing_host_key_policy(paramiko.AutoAddPolicy())
        
        # Tenta conectar com um timeout curto
        ssh.connect(cmts_ip, username=ssh_user, password=ssh_pass, port=22, timeout=5)
        
        print("SUCESSO")
        ssh.close()
        
    except paramiko.AuthenticationException:
        print("ERRO: O usuário ou a senha SSH estão incorretos.")
    except paramiko.SSHException as e:
        print(f"ERRO: Problema de SSH. Verifique o IP e a conectividade: {e}")
    except Exception as e:
        print(f"ERRO: Ocorreu um erro inesperado: {e}")