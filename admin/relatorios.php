<?php
session_start();

// Relatórios de vendas e fretamentos por período

// Se não estiver logado, volta pro login
if (!isset($_SESSION['admin'])) {
    header('Location: /ValdirTur/login.php');
    exit;
}

require_once(__DIR__ . '/../config/config.php');
require_once(__DIR__ . '/../config/conexao.php');

// Período: se não escolher nada, vai do dia 1º do mês até hoje
$dataInicio = trim($_GET['dataInicio'] ?? date('Y-m-01'));
$dataFim    = trim($_GET['dataFim'] ?? date('Y-m-d'));

$dataInicioRelatorio = mysqli_real_escape_string($conexao, $dataInicio);
$dataFimRelatorio    = mysqli_real_escape_string($conexao, $dataFim);

// Filtro de situação. Venda e fretamento usam status diferentes,
// então cada opção tem a lista de status de cada um (null = todos)
$situacoes = [
    'prontos'    => ['Prontos',    ['Concluído'],                ['Aprovado']],
    'pendentes'  => ['Pendentes',  ['Em andamento'],             ['Orçamento', 'Rascunho']],
    'cancelados' => ['Cancelados', ['Cancelado'],                ['Cancelado']],
    'todos'      => ['Todos',      null,                         null],
];

$situacao = $_GET['situacao'] ?? 'prontos';
if (!isset($situacoes[$situacao])) {
    $situacao = 'prontos';
}

// Monta o pedaço do SQL que filtra pelo status
function filtroStatus($coluna, $lista)
{
    if ($lista === null) {
        return '';
    }

    return " AND $coluna IN ('" . implode("','", $lista) . "')";
}

$filtroVenda      = filtroStatus('venda.status', $situacoes[$situacao][1]);
$filtroFretamento = filtroStatus('fretamento.status', $situacoes[$situacao][2]);

// Vendas do período, com o nome do cliente
$sqlVendas = "SELECT
            venda.*,
            cliente.tipoCliente AS clienteTipo, cliente.nome AS clienteNome, cliente.sobrenome AS clienteSobrenome, cliente.razaoSocial AS clienteRazaoSocial
        FROM tbvenda venda
        LEFT JOIN tbCliente cliente ON venda.idCliente = cliente.idCliente
        WHERE venda.dataVenda BETWEEN '$dataInicioRelatorio' AND '$dataFimRelatorio'
        $filtroVenda
        ORDER BY venda.dataVenda DESC";
$resultadoVendas = mysqli_query($conexao, $sqlVendas);

// Fretamentos do período (pela data de saída), com o nome do cliente
$sqlFretamentos = "SELECT
            fretamento.*,
            cliente.tipoCliente AS clienteTipo, cliente.nome AS clienteNome, cliente.sobrenome AS clienteSobrenome, cliente.razaoSocial AS clienteRazaoSocial
        FROM tbFretamento fretamento
        LEFT JOIN tbCliente cliente ON fretamento.idCliente = cliente.idCliente
        WHERE DATE(fretamento.dataHoraSaida) BETWEEN '$dataInicioRelatorio' AND '$dataFimRelatorio'
        $filtroFretamento
        ORDER BY fretamento.dataHoraSaida DESC";
$resultadoFretamentos = mysqli_query($conexao, $sqlFretamentos);

// Totais que aparecem nos cards azuis
$resumoVendas = mysqli_fetch_assoc(mysqli_query($conexao, "SELECT COUNT(*) AS total, COALESCE(SUM(valorRecebido), 0) AS soma FROM tbvenda venda WHERE dataVenda BETWEEN '$dataInicioRelatorio' AND '$dataFimRelatorio' $filtroVenda"));

$resumoFretamentos = mysqli_fetch_assoc(mysqli_query($conexao, "SELECT COUNT(*) AS total, COALESCE(SUM(preco), 0) AS soma FROM tbFretamento fretamento WHERE DATE(dataHoraSaida) BETWEEN '$dataInicioRelatorio' AND '$dataFimRelatorio' $filtroFretamento"));
?>

<!DOCTYPE html>
<html lang="pt-BR">
<title>Relatórios</title>
<link rel="stylesheet" href="../assets/css/style-impressao.css">
<?php include(__DIR__ . '/../includes/head.php'); ?>

<body class="d-flex flex-nowrap">
    <script src="/ValdirTur/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <!-- O menu some na impressão -->
    <div class="d-print-none">
        <?php include(__DIR__ . '/../includes/sidebar-admin.php'); ?>
    </div>

    <main class="w-100 p-4" style="overflow-y: auto;">
        <section class="container py-5">

            <div class="d-flex align-items-center">
                <h3><strong>Relatórios</strong></h3>
            </div>

            <!-- Filtros (trocar a situação já recarrega o relatório) -->
            <form method="GET" class="d-flex align-items-end gap-2 mt-3 flex-wrap">
                <div>
                    <label class="form-label mb-1">De</label>
                    <input type="date" class="form-control" name="dataInicio" value="<?= htmlspecialchars($dataInicio) ?>">
                </div>
                <div>
                    <label class="form-label mb-1">Até</label>
                    <input type="date" class="form-control" name="dataFim" value="<?= htmlspecialchars($dataFim) ?>">
                </div>
                <div>
                    <label class="form-label mb-1">Situação</label>
                    <select class="form-select" name="situacao" onchange="this.form.submit()">
                        <?php foreach ($situacoes as $codigoSituacao => $dadosSituacao): ?>
                            <option value="<?= $codigoSituacao ?>" <?= $situacao === $codigoSituacao ? 'selected' : '' ?>><?= $dadosSituacao[0] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn btn-dark d-print-none" type="submit">Filtrar</button>

                <button type="button" class="ms-auto text-decoration-none btn btn-dark my-1 d-print-none" onclick="window.print()">Imprimir relatório</button>

                <script>
                    function imprimirRelatorio() {
                        window.print();
                    }
                </script>
            </form>

            <!-- Cards com os totais -->
            <div class="row g-4 mt-2 d-print-none">
                <div class="col-md-6">
                    <div class="card-desenho h-100">
                        <div class="card-informacoes">
                            <p><strong>Vendas no período (<?= strtolower($situacoes[$situacao][0]) ?>)</strong></p>
                            <h1 class="numero-total">R$ <?= number_format((float) $resumoVendas['soma'], 2, ',', '.') ?></h1>
                            <small><?= (int) $resumoVendas['total'] ?> venda(s)</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card-desenho h-100">
                        <div class="card-informacoes">
                            <p><strong>Fretamentos no período (<?= strtolower($situacoes[$situacao][0]) ?>)</strong></p>
                            <h1 class="numero-total">R$ <?= number_format((float) $resumoFretamentos['soma'], 2, ',', '.') ?></h1>
                            <small><?= (int) $resumoFretamentos['total'] ?> fretamento(s)</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-md-12">
                    <div class="card-principal">
                        <div class="card-principal-conteudo">
                            <!-- Tabela de vendas -->
                            <strong><label>Vendas</label></strong>
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th scope="col">N°</th>
                                        <th scope="col">Cliente</th>
                                        <th scope="col">Data</th>
                                        <th scope="col">Valor Recebido</th>
                                        <th scope="col">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (mysqli_num_rows($resultadoVendas) === 0): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">Nenhuma venda no período.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php while ($venda = mysqli_fetch_assoc($resultadoVendas)): ?>
                                            <?php
                                            $nomeCliente = $venda['clienteTipo'] === 'PJ'
                                                ? $venda['clienteRazaoSocial']
                                                : trim($venda['clienteNome'] . ' ' . $venda['clienteSobrenome']);
                                            ?>
                                            <tr>
                                                <td><?= $venda['idVenda'] ?></td>
                                                <td><?= htmlspecialchars($nomeCliente) ?></td>
                                                <td><?= $venda['dataVenda'] ? date('d/m/Y', strtotime($venda['dataVenda'])) : '' ?></td>
                                                <td>R$ <?= number_format((float) $venda['valorRecebido'], 2, ',', '.') ?></td>
                                                <td><?= htmlspecialchars($venda['status']) ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-md-12">
                    <div class="card-principal">
                        <div class="card-principal-conteudo">
                            <!-- Tabela de fretamentos -->
                            <strong><label>Fretamentos</label></strong>
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th scope="col">N°</th>
                                        <th scope="col">Cliente</th>
                                        <th scope="col">Destino</th>
                                        <th scope="col">Saída</th>
                                        <th scope="col">Valor</th>
                                        <th scope="col">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (mysqli_num_rows($resultadoFretamentos) === 0): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">Nenhum fretamento no período.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php while ($fretamento = mysqli_fetch_assoc($resultadoFretamentos)): ?>
                                            <?php
                                            $nomeCliente = $fretamento['clienteTipo'] === 'PJ'
                                                ? $fretamento['clienteRazaoSocial']
                                                : trim($fretamento['clienteNome'] . ' ' . $fretamento['clienteSobrenome']);
                                            ?>
                                            <tr>
                                                <td><?= $fretamento['idFretamento'] ?></td>
                                                <td><?= htmlspecialchars($nomeCliente) ?></td>
                                                <td><?= htmlspecialchars($fretamento['destino']) ?></td>
                                                <td><?= $fretamento['dataHoraSaida'] ? date('d/m/Y H:i', strtotime($fretamento['dataHoraSaida'])) : '' ?></td>
                                                <td>R$ <?= number_format((float) $fretamento['preco'], 2, ',', '.') ?></td>
                                                <td><?= htmlspecialchars($fretamento['status']) ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </section>
    </main>
</body>

</html>
