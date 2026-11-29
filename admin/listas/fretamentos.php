<?php
session_start();

// Se não estiver logado, volta pro login
if (!isset($_SESSION['admin'])) {
    header('Location: /ValdirTur/login.php');
    exit;
}

require_once(__DIR__ . '/../../config/config.php');
require_once(__DIR__ . '/../../config/conexao.php');

// Clicou na lixeira: apaga o fretamento e recarrega a lista
if (isset($_GET['excluir'])) {
    $id = mysqli_real_escape_string($conexao, $_GET['excluir']);
    mysqli_query($conexao, "DELETE FROM tbFretamento WHERE idFretamento = '$id'");
    header('Location: fretamentos.php');
    exit;
}

// Campo de busca: procura pelo destino, nome do cliente ou nome do veículo
$busca = trim($_GET['busca'] ?? '');
$where = "";
if ($busca !== "") {
    $buscaTabela = mysqli_real_escape_string($conexao, $busca);
    $where = "WHERE fretamento.destino LIKE '%$buscaTabela%'
        OR cliente.nome LIKE '%$buscaTabela%' OR cliente.sobrenome LIKE '%$buscaTabela%' OR cliente.razaoSocial LIKE '%$buscaTabela%'
        OR veiculo.nomeIdentificacao LIKE '%$buscaTabela%'";
}

// Lista os fretamentos junto com o nome do veículo, do cliente e do funcionário (LEFT JOIN)
$sql = "SELECT
            fretamento.*,
            veiculo.nomeIdentificacao AS veiculoNome,
            cliente.tipoCliente AS clienteTipo, cliente.nome AS clienteNome, cliente.sobrenome AS clienteSobrenome, cliente.razaoSocial AS clienteRazaoSocial,
            funcionario.nome AS funcionarioNome, funcionario.sobrenome AS funcionarioSobrenome
        FROM tbFretamento fretamento
        LEFT JOIN tbVeiculo veiculo ON fretamento.idVeiculo = veiculo.idVeiculo
        LEFT JOIN tbCliente cliente ON fretamento.idCliente = cliente.idCliente
        LEFT JOIN tbFuncionario funcionario ON fretamento.idFuncionario = funcionario.idFuncionario
        $where
        ORDER BY fretamento.idFretamento DESC";
$resultado = mysqli_query($conexao, $sql);
?>

<!DOCTYPE html>
<html lang="pt_BR">
<title>Fretamentos</title>
<?php include(__DIR__ . '/../../includes/head.php'); ?>

<body class="d-flex flex-nowrap">
    <script src="/ValdirTur/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <!-- Menu lateral -->
    <?php include(__DIR__ . '/../../includes/sidebar-admin.php'); ?>

    <main class="w-100 p-4" style="overflow-y: auto;">
        <section class="container py-5">

            <div class="d-flex align-items-center">
                <h3><strong>Fretamentos</strong></h3>

                <a href="../fretamento.php" class="ms-auto text-decoration-none">
                    <button class="btn btn-dark" type="button">Adicionar fretamento</button>
                </a>
            </div>

            <!-- Busca -->
            <form method="GET" class="d-flex mt-3" style="max-width: 400px;">
                <input type="text" name="busca" class="form-control" placeholder="Buscar..." value="<?= htmlspecialchars($busca) ?>">
                <button class="btn btn-outline-secondary ms-2" type="submit"><i class="bi bi-search"></i></button>
            </form>

            <!-- Se não tiver nada, mostra só a mensagem -->
            <?php if (mysqli_num_rows($resultado) === 0): ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                    <?= $busca !== '' ? 'Nenhum resultado para "' . htmlspecialchars($busca) . '".' : 'Nenhum fretamento cadastrado.' ?>
                </div>
            <?php else: ?>
                <div class="row mt-3">
                    <div class="col-md-12">
                        <div class="card-principal">
                            <div class="card-principal-conteudo">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th scope="col">N°</th>
                                            <th scope="col">Cliente</th>
                                            <th scope="col">Veículo</th>
                                            <th scope="col">Destino</th>
                                            <th scope="col">Saída</th>
                                            <th scope="col">Valor</th>
                                            <th scope="col">Sinal</th>
                                            <th scope="col">Saldo</th>
                                            <th scope="col">Status</th>
                                            <th scope="col">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($fretamento = mysqli_fetch_assoc($resultado)): ?>
                                            <?php
                                            // Empresa (PJ) mostra a razão social, pessoa física mostra nome e sobrenome
                                            $nomeCliente = $fretamento['clienteTipo'] === 'PJ'
                                                ? $fretamento['clienteRazaoSocial']
                                                : trim($fretamento['clienteNome'] . ' ' . $fretamento['clienteSobrenome']);
                                            ?>
                                            <tr>
                                                <td><?= $fretamento['idFretamento'] ?></td>
                                                <td><?= htmlspecialchars($nomeCliente) ?></td>
                                                <td><?= htmlspecialchars($fretamento['veiculoNome']) ?></td>
                                                <td><?= htmlspecialchars($fretamento['destino']) ?></td>
                                                <td><?= $fretamento['dataHoraSaida'] ? date('d/m/Y H:i', strtotime($fretamento['dataHoraSaida'])) : '' ?></td>
                                                <td>R$ <?= number_format($fretamento['preco'], 2, ',', '.') ?></td>
                                                <td>R$ <?= number_format($fretamento['valorSinal'], 2, ',', '.') ?></td>
                                                <!-- Saldo = valor total - sinal que já foi pago -->
                                                <td>R$ <?= number_format($fretamento['preco'] - $fretamento['valorSinal'], 2, ',', '.') ?></td>
                                                <td><?= htmlspecialchars($fretamento['status']) ?></td>
                                                <td>
                                                    <a href="../editar/fretamento.php?id=<?= $fretamento['idFretamento'] ?>" class="text-decoration-none">
                                                        <button type="button" class="btn btn-warning"><i class="bi bi-pencil-square"></i></button>
                                                    </a>
                                                    <a href="fretamentos.php?excluir=<?= $fretamento['idFretamento'] ?>" class="text-decoration-none"
                                                        onclick="return confirm('Tem certeza que deseja excluir este fretamento?')">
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
            <?php endif; ?>

        </section>
    </main>
</body>

</html>
