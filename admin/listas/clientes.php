<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header('Location: /ValdirTur/login.php');
    exit;
}

require_once(__DIR__ . '/../../config/config.php');
require_once(__DIR__ . '/../../config/conexao.php');

$erroExclusao = "";
if (isset($_GET['excluir'])) {
    $id = mysqli_real_escape_string($conexao, $_GET['excluir']);
    try {
        mysqli_query($conexao, "DELETE FROM tbCliente WHERE idCliente = '$id'");
        header('Location: clientes.php');
        exit;
    } catch (mysqli_sql_exception $erro) {
        $erroExclusao = "Não é possível excluir: este cliente está vinculado a um ou mais fretamentos/vendas. Altere o status para Inativo em vez de excluir.";
    }
}

$busca = trim($_GET['busca'] ?? '');
$tiposCliente = ['todos' => 'Todos os clientes', 'PF' => 'Pessoa Física', 'PJ' => 'Pessoa Jurídica'];
$tipo = $_GET['tipo'] ?? 'todos';
if (!isset($tiposCliente[$tipo])) {
    $tipo = 'todos';
}

$condicoes = [];
if ($busca !== "") {
    $buscaTabela = mysqli_real_escape_string($conexao, $busca);
    $condicoes[] = "(nome LIKE '%$buscaTabela%' OR sobrenome LIKE '%$buscaTabela%' OR razaoSocial LIKE '%$buscaTabela%' OR email LIKE '%$buscaTabela%')";
}
if ($tipo !== 'todos') {
    $condicoes[] = "tipoCliente = '$tipo'";
}
$where = $condicoes ? 'WHERE ' . implode(' AND ', $condicoes) : '';

$sql = "select * from tbCliente $where";
$resultado = mysqli_query($conexao, $sql);
?>

<!DOCTYPE html>
<html lang="pt_BR">
<title>Clientes</title>
<?php include(__DIR__ . '/../../includes/head.php'); ?>

<body class="d-flex flex-nowrap">
    <script src="/ValdirTur/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <?php include(__DIR__ . '/../../includes/sidebar-admin.php'); ?>

    <main class="w-100 p-4" style="overflow-y: auto;">
        <section class="container py-5">

            <div class="d-flex align-items-center">
                <h3><strong>Clientes</strong></h3>

                <a href="../cadastro/cliente.php" class="ms-auto text-decoration-none">
                    <button class="btn btn-dark" type="button">Adicionar cliente</button>
                </a>
            </div>

            <?php if ($erroExclusao !== ""): ?>
                <div class="alert alert-danger mt-3"><?= htmlspecialchars($erroExclusao) ?></div>
            <?php endif; ?>

            <form method="GET" class="d-flex mt-3" style="max-width: 600px;">
                <input type="text" name="busca" class="form-control" placeholder="Buscar..." value="<?= htmlspecialchars($busca) ?>">
                <select class="form-select ms-2" name="tipo" style="max-width: 190px;" onchange="this.form.submit()">
                    <?php foreach ($tiposCliente as $valorTipo => $nomeTipo): ?>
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
                        Nenhum cliente <?= $tipo === 'PF' ? 'pessoa física' : 'pessoa jurídica' ?> cadastrado.
                    <?php else: ?>
                        Nenhum cliente cadastrado.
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
                                                <th scope="col">Tipo</th>
                                                <th scope="col">Nome</th>
                                                <th scope="col">Email</th>
                                                <th scope="col">Status</th>
                                                <th scope="col">Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($linha = mysqli_fetch_array($resultado)): ?>
                                                <tr>
                                                    <td><?= $linha['idCliente'] ?></td>
                                                    <td><?= $linha['tipoCliente'] === 'PJ' ? 'Pessoa Jurídica' : 'Pessoa Física' ?></td>
                                                    <td><?= htmlspecialchars($linha['nome']) ?></td>
                                                    <td><?= htmlspecialchars($linha['email']) ?></td>
                                                    <td><?= htmlspecialchars($linha['status']) ?></td>

                                                    <td class="text-nowrap">
                                                        <a href="../editar/cliente.php?id=<?= $linha['idCliente'] ?>" class="text-decoration-none">
                                                            <button type="button" class="btn btn-warning"><i class="bi bi-pencil-square"></i></button>
                                                        </a>
                                                        <a href="clientes.php?excluir=<?= $linha['idCliente'] ?>" class="text-decoration-none"
                                                            onclick="return confirm('Tem certeza que deseja excluir este cliente?')">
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