<?php
require_once(__DIR__ . '/../config/config.php');
require_once(__DIR__ . '/../config/conexao.php');

$porPagina = 5;
$busca = trim($_GET['busca'] ?? '');
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));

$where = "WHERE status = 'Ativo'";
if ($busca !== '') {
    $buscaSql = mysqli_real_escape_string($conexao, $busca);
    $where .= " AND (nomePacote LIKE '%$buscaSql%' OR destino LIKE '%$buscaSql%' OR descricaoCurta LIKE '%$buscaSql%')";
}

$total = (int) mysqli_fetch_row(mysqli_query($conexao, "SELECT COUNT(*) FROM tbpacote $where"))[0];
$totalPaginas = max(1, (int) ceil($total / $porPagina));
$pagina = min($pagina, $totalPaginas);
$inicio = ($pagina - 1) * $porPagina;

$sql = "SELECT * FROM tbpacote $where ORDER BY dataHoraSaida ASC LIMIT $inicio, $porPagina";
$resultado = mysqli_query($conexao, $sql);

function linkPagina($numero, $busca)
{
    return '?' . http_build_query(array_filter(['busca' => $busca, 'pagina' => $numero > 1 ? $numero : null]));
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<title>Pacotes - Valdir Tur</title>
<?php include(__DIR__ . '/../includes/head.php'); ?>

<body>
    <?php include(ROOT . '/includes/header.php'); ?>
    <script src="/ValdirTur/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <div class="container">
        <div class="card-hero mt-3 mb-3">
            <div class="card-hero-content">
                Nossos Pacotes
            </div>
        </div>

        <form method="GET" class="d-flex mb-3 mx-auto" style="max-width: 500px;">
            <input type="text" name="busca" id="campo-busca" class="form-control" placeholder="Buscar pacote ou destino..." value="<?= htmlspecialchars($busca) ?>">
            <button class="btn btn-primary ms-2" type="submit">Buscar</button>
            <?php if ($busca !== ''): ?>
                <a href="?" class="btn btn-outline-secondary ms-2">Limpar</a>
            <?php endif; ?>
        </form>

        <?php if (mysqli_num_rows($resultado) === 0): ?>
            <p class="text-center text-muted">
                <?= $busca !== '' ? 'Nenhum pacote encontrado para "' . htmlspecialchars($busca) . '".' : 'Nenhum pacote disponível no momento.' ?>
            </p>
        <?php else: ?>
            <?php while ($pacote = mysqli_fetch_array($resultado)): ?>
                <?php $imagemCapa = midiaPrimeiraImagem($pacote['midia']); ?>
                <div class="container card overflow-hidden p-0 shadow-sm mt-3" style="border-radius: 26px;">
                    <div class="row align-items-center g-0">
                        <div class="col-md-5 p-4 p-lg-5">
                            <h1 class="display-5 fw-bold"><?= htmlspecialchars($pacote['nomePacote']) ?></h1>
                            <p class="lead"><?= htmlspecialchars($pacote['descricaoCurta']) ?></p>

                            <span class="badge rounded-pill bg-primary"><?= htmlspecialchars($pacote['destino']) ?></span>
                            <?php if ($pacote['dataHoraSaida']): ?>
                                <span class="badge rounded-pill bg-light text-dark border">
                                    <?= date('d/m/Y', strtotime($pacote['dataHoraSaida'])) ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($pacote['pacoteParceiro'] !== 'Não'): ?>
                                <span class="badge rounded-pill bg-success">Parceria: <?= htmlspecialchars($pacote['pacoteParceiro']) ?></span>
                            <?php endif; ?>

                            <p class="fw-bold mt-3 mb-0">a partir de R$ <?= number_format((float) $pacote['preco'], 2, ',', '.') ?> por pessoa</p>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-start mt-4 botao-onibus">
                                <a href="/ValdirTur/pacotes/pacote?id=<?= $pacote['idPacote'] ?>" class="btn btn-primary btn-lg px-4 me-md-2">Conhecer</a>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <img src="<?= $imagemCapa ? '/ValdirTur/assets/uploads/' . htmlspecialchars($imagemCapa) : '/ValdirTur/assets/img/pacote-padrao.jpg' ?>"
                                class="img-fluid w-100 h-100" alt="<?= htmlspecialchars($pacote['nomePacote']) ?>"
                                style="height: 100%; min-height: 300px; object-fit: cover; display: block;">
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>

            <?php if ($totalPaginas > 1): ?>
                <nav class="mt-4" aria-label="Paginação">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?= $pagina <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= linkPagina($pagina - 1, $busca) ?>" aria-label="Anterior">&laquo;</a>
                        </li>
                        <?php for ($numero = 1; $numero <= $totalPaginas; $numero++): ?>
                            <li class="page-item <?= $numero === $pagina ? 'active' : '' ?>">
                                <a class="page-link" href="<?= linkPagina($numero, $busca) ?>"><?= $numero ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $pagina >= $totalPaginas ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= linkPagina($pagina + 1, $busca) ?>" aria-label="Próxima">&raquo;</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <br>

    <?php include(ROOT . '/includes/footer.php'); ?>
</body>

</html>
