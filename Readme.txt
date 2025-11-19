
Descrição do Projeto
Este projeto consiste em uma ferramenta web para gerenciar comandos em dispositivos CMTS (Cable Modem Termination System) da Claro Telecomunicações. A interface web, criada com HTML, permite aos usuários inserir o endereço IP do CMTS, o tipo de equipamento (Cisco ou ARRIS/CASA), a ação a ser executada (bloquear ou desbloquear) e uma lista de endereços MAC. O script PHP (executar.php) processa os dados do formulário, salva a lista de MACs em um arquivo temporário e executa um script Python em segundo plano.

O script Python (executar_comandos.py) utiliza a biblioteca paramiko para estabelecer uma conexão SSH com o CMTS. Ele então executa os comandos apropriados para cada MAC na lista, com base no tipo de CMTS e na ação selecionada. Para dispositivos Cisco, os comandos incluem cable privacy hotlist para bloqueio/desbloqueio e clear cable modem reset para reiniciar o modem. Para CMTS ARRIS/CASA, os comandos são cable modem deny e clear cable modem delete ou reset.

Estrutura do Projeto
index.html: A página inicial com o formulário para entrada de dados.

executar.php: O script PHP que recebe os dados do formulário, cria um arquivo temporário com a lista de MACs e inicia o script Python em segundo plano.

executar_comandos.py: O script Python que se conecta via SSH ao CMTS e executa os comandos de gerenciamento.

icone_claro.ico: O ícone da página web.

Como Usar
1. **Diagnóstico Inicial** (NOVO - ALTAMENTE RECOMENDADO):
   Acesse `diagnostico_sistema.php` para verificar se todos os componentes estão funcionando.

2. **Acesse a Interface Principal**:
   Abra `index.html` em um navegador web atualizado (Chrome/Firefox recomendados).

3. **Configure os Parâmetros**:
   - IP do CMTS: Endereço IP público do equipamento (IPv4/IPv6 suportado)
   - Modelo de CMTS: Selecione "Cisco" ou "ARRIS/CASA"
   - Ação: Escolha "Bloquear" ou "Desbloquear"
   - Credenciais SSH: Usuário e senha (armazenadas de forma SEGURA)

4. **Execute os Comandos**:
   Cole ou digite a lista de endereços MAC (um por linha).
   Clique em "Executar Comandos".

5. **Verifique os Resultados**:
   - Logs detalhados em `/logs/execucao.log`
   - Relatório disponível em `gerar_relatorio.php`
   - Status em tempo real via logs de diagnóstico

Pré-requisitos
Servidor Web: Um servidor web que suporte PHP (como Apache, Nginx, etc.).

Python: A versão 3.x do Python instalada no servidor.

Biblioteca paramiko: Instale a biblioteca paramiko para Python com o seguinte comando:

Bash

pip install paramiko
Acesso SSH: As credenciais de usuário (f204973) e senha (Bas.arrud@182326) para acesso SSH ao CMTS devem estar configuradas no script Python (executar_comandos.py).

Permissões: Certifique-se de que o servidor web tem permissão para executar scripts Python e criar arquivos temporários.