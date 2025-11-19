<?php
// Inclui os arquivos necessários
require 'conexao.php';
require 'SecurityUtils.php';

// --- Lógica de Paginação e Filtros ---

// Define o número de registros por página, padrão é 10
$registros_por_pagina = isset($_GET['registros']) ? (int)$_GET['registros'] : 10;
$pagina_atual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina_atual < 1) {
    $pagina_atual = 1;
}

// Calcula o offset para a consulta SQL
$offset = ($pagina_atual - 1) * $registros_por_pagina;

// Processa os filtros do formulário
$filtro_usuario = isset($_GET['usuario']) ? trim($_GET['usuario']) : '';
$filtro_mac = isset($_GET['mac']) ? trim($_GET['mac']) : '';
$filtro_data_inicio = isset($_GET['data_inicio']) ? trim($_GET['data_inicio']) : '';
$filtro_data_fim = isset($_GET['data_fim']) ? trim($_GET['data_fim']) : '';
$filtro_acao = isset($_GET['acao']) ? trim($_GET['acao']) : '';
$filtro_cmts_ip = isset($_GET['cmts_ip']) ? trim($_GET['cmts_ip']) : '';
$filtro_cmts_name = isset($_GET['cmts_name']) ? trim($_GET['cmts_name']) : '';

// Novo filtro para exibir o log
$exibir_log = isset($_GET['exibir_log']) && $_GET['exibir_log'] == 'sim';


// Constrói a cláusula WHERE para os filtros
$where_clauses = [];
$params = [];
$param_types = '';

if (!empty($filtro_usuario)) {
    $where_clauses[] = "u.nome LIKE ?";
    $params[] = '%' . $filtro_usuario . '%';
    $param_types .= 's';
}
if (!empty($filtro_mac)) {
    $where_clauses[] = "c.mac_address LIKE ?";
    $params[] = '%' . $filtro_mac . '%';
    $param_types .= 's';
}
if (!empty($filtro_cmts_ip)) {
    $where_clauses[] = "c.cmts_ip LIKE ?";
    $params[] = '%' . $filtro_cmts_ip . '%';
    $param_types .= 's';
}
if (!empty($filtro_cmts_name)) {
    $where_clauses[] = "c.cmts_name LIKE ?";
    $params[] = '%' . $filtro_cmts_name . '%';
    $param_types .= 's';
}
if (!empty($filtro_data_inicio)) {
    $where_clauses[] = "DATE(c.data_hora) >= ?";
    $params[] = $filtro_data_inicio;
    $param_types .= 's';
}
if (!empty($filtro_data_fim)) {
    $where_clauses[] = "DATE(c.data_hora) <= ?";
    $params[] = $filtro_data_fim;
    $param_types .= 's';
}
if (!empty($filtro_acao)) {
    $where_clauses[] = "c.acao = ?";
    $params[] = $filtro_acao;
    $param_types .= 's';
}

$where_sql = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";


// --- Contagem total de registros para a paginação ---

$sql_count = "SELECT COUNT(*) FROM comandos c LEFT JOIN usuarios u ON c.usuario_id = u.id " . $where_sql;
$stmt_count = $conn->prepare($sql_count);
if ($stmt_count) {
    if ($param_types) {
        $stmt_count->bind_param($param_types, ...$params);
    }
    $stmt_count->execute();
    $result_count = $stmt_count->get_result();
    $total_registros = $result_count->fetch_row()[0];
    $stmt_count->close();
} else {
    $total_registros = 0;
    error_log("Erro ao preparar a contagem de registros: " . $conn->error);
}

$total_paginas = ceil($total_registros / $registros_por_pagina);


// --- Consulta SQL para buscar os dados com paginação e filtros ---

// Consulta com tentativa de extrair usuário SSH do log
$sql = "SELECT c.id,
    CASE
        WHEN l.log LIKE '%SSH%' THEN
            CASE
                WHEN l.log LIKE '%f204973%' THEN 'f204973'
                WHEN l.log LIKE '%admin2016%' THEN 'admin2016'
                WHEN l.log LIKE '%operador%' THEN 'operador'
                ELSE u.nome
            END
        ELSE u.nome
    END as nome_usuario,
    u.nome as usuario_admin,
    l.log,
    c.mac_address, c.cmts_ip, c.cmts_name, c.acao,
    DATE(c.data_hora) as data_execucao, TIME(c.data_hora) as hora_execucao
    FROM comandos c
    LEFT JOIN logs_cmts l ON c.id = l.comando_id
    LEFT JOIN usuarios u ON c.usuario_id = u.id "
    . $where_sql . " ORDER BY c.data_hora DESC LIMIT ? OFFSET ?";
        
$stmt = $conn->prepare($sql);
if ($stmt) {
    // Adiciona os tipos de parâmetros para o LIMIT e OFFSET
    $param_types .= 'ii';
    $params[] = $registros_por_pagina;
    $params[] = $offset;

    $stmt->bind_param($param_types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    die("Erro ao preparar a consulta: " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="shortcut icon" href="icone_claro.ico" type="image/x-icon">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Comandos</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f7f7f7; color: #333; margin: 0; padding: 20px; }
        .container { max-width: 1300px; margin: 0 auto; background-color: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1); }
        h2 { text-align: center; color: #e60014; margin-bottom: 20px; }
        .filter-form { display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 20px; padding: 15px; border: 1px solid #ddd; border-radius: 8px; background-color: #f9f9f9; }
        .filter-form input, .filter-form select { flex-grow: 1; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; transition: border-color 0.3s; }
        .filter-form input:focus, .filter-form select:focus { border-color: #e60014; outline: none; }
        .filter-form button { padding: 10px 20px; border: none; border-radius: 6px; background-color: #e60014; color: #fff; font-size: 14px; cursor: pointer; transition: background-color 0.3s; }
        .filter-form button:hover { background-color: #cc0011; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        th { background-color: #e60014; color: #fff; font-weight: bold; }
        tr:nth-child(even) { background-color: #f2f2f2; }
        .log-cell { white-space: pre-wrap; word-wrap: break-word; font-family: 'Courier New', Courier, monospace; background-color: #f9f9f9; padding: 10px; border-radius: 6px; border: 1px solid #eee; margin-top: 5px; max-height: 200px; overflow-y: auto; }
        .pagination { margin-top: 20px; text-align: center; }
        .pagination a, .pagination span { display: inline-block; padding: 8px 16px; margin: 0 4px; border: 1px solid #ddd; border-radius: 6px; text-decoration: none; color: #e60014; transition: background-color 0.3s; }
        .pagination a:hover { background-color: #f0f0f0; }
        .pagination .active { background-color: #e60014; color: #fff; border-color: #e60014; }
        .no-results { text-align: center; margin-top: 50px; font-size: 1.2em; color: #777; }
        .checkbox-label { display: flex; align-items: center; gap: 8px; }
        .back-button { 
            display: inline-block; 
            margin-top: 20px; 
            padding: 10px 20px; 
            background-color: #337ab7; 
            color: #fff; 
            border: none; 
            border-radius: 6px; 
            font-size: 14px; 
            text-decoration: none; 
            cursor: pointer; 
            transition: background-color 0.3s; 
            text-align: center;
        }
        .back-button:hover { 
            background-color: #286090; 
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Relatório de Comandos CMTS</h2>
        
        <form action="gerar_relatorio.php" method="GET" class="filter-form">
            <input type="text" name="usuario" placeholder="Filtrar por Usuário" value="<?php echo htmlspecialchars($filtro_usuario); ?>">
            <input type="text" name="mac" placeholder="Filtrar por MAC" value="<?php echo htmlspecialchars($filtro_mac); ?>">
            <input type="text" name="cmts_ip" placeholder="Filtrar por IP do CMTS" value="<?php echo htmlspecialchars($filtro_cmts_ip); ?>">
            <input type="text" name="cmts_name" placeholder="Filtrar por Nome do CMTS" value="<?php echo htmlspecialchars($filtro_cmts_name); ?>">
            <input type="date" name="data_inicio" value="<?php echo htmlspecialchars($filtro_data_inicio); ?>">
            <input type="date" name="data_fim" value="<?php echo htmlspecialchars($filtro_data_fim); ?>">
            <select name="acao">
                <option value="">Todas as Ações</option>
                <option value="bloqueio" <?php echo ($filtro_acao == 'bloqueio' ? 'selected' : ''); ?>>Bloqueio</option>
                <option value="desbloqueio" <?php echo ($filtro_acao == 'desbloqueio' ? 'selected' : ''); ?>>Desbloqueio</option>
            </select>
            <select name="registros">
                <option value="10" <?php echo ($registros_por_pagina == 10 ? 'selected' : ''); ?>>10 por página</option>
                <option value="20" <?php echo ($registros_por_pagina == 20 ? 'selected' : ''); ?>>20 por página</option>
                <option value="50" <?php echo ($registros_por_pagina == 50 ? 'selected' : ''); ?>>50 por página</option>
            </select>
            <label class="checkbox-label">
                <input type="checkbox" name="exibir_log" value="sim" <?php echo ($exibir_log ? 'checked' : ''); ?>>
                Exibir Log
            </label>
            <button type="submit">Filtrar</button>
            <a href="gerar_relatorio.php" style="text-decoration: none;"><button type="button">Limpar Filtros</button></a>
        </form>

        <?php if ($result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Usuário</th>
                        <th>MAC Address</th>
                        <th>CMTS IP</th>
                        <th>CMTS Nome</th>
                        <th>Ação</th>
                        <th>Data</th>
                        <th>Hora</th>
                        <?php if ($exibir_log): ?>
                            <th>Log</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['nome_usuario']); ?></td>
                        <td><?php echo htmlspecialchars(SecurityUtils::formatMAC($row['mac_address'])); ?></td>
                        <td><?php echo htmlspecialchars($row['cmts_ip']); ?></td>
                        <td><?php echo htmlspecialchars($row['cmts_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['acao']); ?></td>
                        <td><?php echo htmlspecialchars(date('d/m/Y', strtotime($row['data_execucao']))); ?></td>
                        <td><?php echo htmlspecialchars($row['hora_execucao']); ?></td>
                        <?php if ($exibir_log): ?>
                            <td><pre class="log-cell"><?php echo htmlspecialchars($row['log']); ?></pre></td>
                        <?php endif; ?>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <div class="pagination">
                <?php
                // Prepara a URL com os filtros atuais
                $url_params = http_build_query([
                    'usuario' => $filtro_usuario,
                    'mac' => $filtro_mac,
                    'acao' => $filtro_acao,
                    'data_inicio' => $filtro_data_inicio,
                    'data_fim' => $filtro_data_fim,
                    'cmts_ip' => $filtro_cmts_ip,
                    'cmts_name' => $filtro_cmts_name,
                    'registros' => $registros_por_pagina,
                    'exibir_log' => $exibir_log ? 'sim' : ''
                ]);
                
                // Link para a página anterior
                if ($pagina_atual > 1) {
                    echo "<a href='?pagina=" . ($pagina_atual - 1) . "&" . $url_params . "'>Anterior</a>";
                }

                // Links para as páginas
                $start_page = max(1, $pagina_atual - 2);
                $end_page = min($total_paginas, $pagina_atual + 2);

                for ($i = $start_page; $i <= $end_page; $i++) {
                    if ($i == $pagina_atual) {
                        echo "<span class='active'>" . $i . "</span>";
                    } else {
                        echo "<a href='?pagina=" . $i . "&" . $url_params . "'>" . $i . "</a>";
                    }
                }

                // Link para a próxima página
                if ($pagina_atual < $total_paginas) {
                    echo "<a href='?pagina=" . ($pagina_atual + 1) . "&" . $url_params . "'>Próxima</a>";
                }
                ?>
            </div>
        <?php else: ?>
            <p class="no-results">Nenhum registro encontrado com os filtros aplicados.</p>
        <?php endif; ?>
        
        <div style="text-align: center;">
            <a href="index.html" class="back-button">Voltar</a>
        </div>
    </div>
</body>
</html>
<?php
// Fecha a conexão com o banco de dados
$stmt->close();
$conn->close();
?>
