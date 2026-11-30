<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header('Location: /ValdirTur/login.php');
    exit;
}

require_once(__DIR__ . '/../../config/config.php');
require_once(__DIR__ . '/../../config/conexao.php');

if (isset($_GET['excluir'])) {
    $id = mysqli_real_escape_string($conexao, $_GET['excluir']);
    mysqli_query($conexao, "DELETE FROM tbvenda WHERE idVenda = '$id'");
    header('Location: vendas.php');
    exit;
}

$busca = trim($_GET['busca'] ?? '');
$tiposVenda = ['todos' => 'Todas as vendas', 'pacote' => 'Pacotes', 'fretamento' => 'Fretamentos'];
$tipo = $_GET['tipo'] ?? 'todos';
if (!isset($tiposVenda[$tipo])) {
    $tipo = 'todos';
}

$condicoes = [];
if ($busca !== "") {
    $buscaTabela = mysqli_real_escape_string($conexao, $busca);
    $condicoes[] = "(cliente.nome LIKE '%$buscaTabela%' OR cliente.sobrenome LIKE '%$buscaTabela%' OR cliente.razaoSocial LIKE '%$buscaTabela%'
        OR funcionario.nome LIKE '%$buscaTabela%' OR funcionario.sobrenome LIKE '%$buscaTabela%'
        OR pacote.nomePacote LIKE '%$buscaTabela%'
        OR fretamento.destino LIKE '%$buscaTabela%')";
}
if ($tipo === 'pacote') {
    $condicoes[] = "venda.idPacote IS NOT NULL";
} elseif ($tipo === 'fretamento') {
    $condicoes[] = "venda.idFretamento IS NOT NULL";
}
$where = $condicoes ? 'WHERE ' . implode(' AND ', $condicoes) : '';

$sql = "SELECT
            venda.*,
            cliente.tipoCliente AS clienteTipo, cliente.nome AS clienteNome, cliente.sobrenome AS clienteSobrenome, cliente.razaoSocial AS clienteRazaoSocial,
            funcionario.nome AS funcionarioNome, funcionario.sobrenome AS funcionarioSobrenome,
            pacote.nomePacote AS pacoteNome,
            fretamento.destino AS fretamentoDestino, fretamento.dataSaida AS fretamentoSaida
        FROM tbvenda venda
        LEFT JOIN tbCliente cliente ON venda.idCliente = cliente.idCliente
        LEFT JOIN tbFuncionario funcionario ON venda.idFuncionario = funcionario.idFuncionario
        LEFT JOIN tbpacote pacote ON venda.idPacote = pacote.idPacote
        LEFT JOIN tbFretamento fretamento ON venda.idFretamento = fretamento.idFretamento
        $where
        ORDER BY venda.idVenda DESC";
$resultado = mysqli_query($conexao, $sql);
?>

<!DOCTYPE html>
<html lang="pt_BR">
<title>Vendas</title>
<?php include(__DIR__ . '/../../includes/head.php'); ?>

<body class="d-flex flex-nowrap">
    <script src="/ValdirTur/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <?php include(__DIR__ . '/../../includes/sidebar-admin.php'); ?>

    <main class="w-100 p-4" style="overflow-y: auto;">
        <section class="container py-5">

            <div class="d-flex align-items-center">
                <h3><strong>Vendas</strong></h3>

                <a href="../venda.php" class="ms-auto text-decoration-none">
                    <button class="btn btn-dark" type="button">Adicionar venda</button>
                </a>
            </div>

            <form method="GET" class="d-flex mt-3" style="max-width: 600px;">
                <input type="text" name="busca" class="form-control" placeholder="Buscar..." value="<?= htmlspecialchars($busca) ?>">
                <select class="form-select ms-2" name="tipo" style="max-width: 190px;" onchange="this.form.submit()">
                    <?php foreach ($tiposVenda as $valorTipo => $nomeTipo): ?>
                        <option value="<?= $valorTipo ?>" <?= $tipo === $valorTipo ? 'selected' : '' ?>><?= $nomeTipo ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-outline-secondary ms-2" type="submit"><i class="bi bi-search"></i></button>
            </form>

            <?php $totalRegistros = mysqli_num_rows($resultado); ?>
            <?php if ($totalRegistros > 0): ?>
                <small class="text-muted d-block mt-2">
                    <?= $totalRegistros ?> <?= $totalRegistros === 1 ? 'registro' : 'registros' ?><?= $busca !== '' ? ' encontrado' . ($totalRegistros === 1 ? '' : 's') . ' para "' . htmlspecialchars($busca) . '"' : ' na lista' ?>
                </small>
            <?php endif; ?>

            <?php if ($totalRegistros === 0): ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                    <?php if ($busca !== ''): ?>
                        Nenhum resultado para "<?= htmlspecialchars($busca) ?>".
                    <?php elseif ($tipo !== 'todos'): ?>
                        Nenhuma venda de <?= $tipo === 'pacote' ? 'pacote' : 'fretamento' ?> cadastrada.
                    <?php else: ?>
                        Nenhuma venda cadastrada.
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="row mt-3">
                    <div class="col-md-12">
                        <div class="card-principal">
                            <div class="card-principal-conteudo">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th scope="col">N°</th>
                                                <th scope="col">Cliente</th>
                                                <th scope="col">Funcionário</th>
                                                <th scope="col">Pacote / Fretamento</th>
                                                <th scope="col">Data da Venda</th>
                                                <th scope="col">Valor Recebido</th>
                                                <th scope="col">Status</th>
                                                <th scope="col">Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($venda = mysqli_fetch_assoc($resultado)): ?>
                                                <?php
                                                $nomeCliente = $venda['clienteTipo'] === 'PJ'
                                                    ? $venda['clienteRazaoSocial']
                                                    : trim($venda['clienteNome'] . ' ' . $venda['clienteSobrenome']);
                                                ?>
                                                <tr>
                                                    <td><?= $venda['idVenda'] ?></td>
                                                    <td><?= htmlspecialchars($nomeCliente) ?></td>
                                                    <td><?= htmlspecialchars(trim($venda['funcionarioNome'] . ' ' . $venda['funcionarioSobrenome'])) ?></td>
                                                    <td>
                                                        <?php if ($venda['idFretamento'] !== null): ?>
                                                            <span class="badge text-bg-secondary">Fretamento nº <?= $venda['idFretamento'] ?></span><br>
                                                            <?= htmlspecialchars(trim(explode(',', (string) $venda['fretamentoDestino'])[0])) ?>
                                                            <?= $venda['fretamentoSaida'] ? ' · ' . date('d/m/Y', strtotime($venda['fretamentoSaida'])) : '' ?>
                                                        <?php elseif ($venda['idPacote'] !== null): ?>
                                                            <span class="badge text-bg-primary">Pacote nº <?= $venda['idPacote'] ?></span><br>
                                                            <?= htmlspecialchars((string) $venda['pacoteNome']) ?>
                                                        <?php else: ?>
                                                            -
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= $venda['dataVenda'] ? date('d/m/Y', strtotime($venda['dataVenda'])) : '' ?></td>
                                                    <td class="text-nowrap">R$ <?= number_format((float) $venda['valorRecebido'], 2, ',', '.') ?></td>
                                                    <td><?= htmlspecialchars($venda['status']) ?></td>
                                                    <td class="text-nowrap">
                                                        <a href="../editar/venda.php?id=<?= $venda['idVenda'] ?>" class="text-decoration-none">
                                                            <button type="button" class="btn btn-warning"><i class="bi bi-pencil-square"></i></button>
                                                        </a>
                                                        <a href="vendas.php?excluir=<?= $venda['idVenda'] ?>" class="text-decoration-none"
                                                            onclick="return confirm('Tem certeza que deseja excluir esta venda?')">
                                                            <button type="button" class="btn btn-danger"><i class="bi bi-trash"></i></button>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        </section>
    </main>
</body>

</html>
