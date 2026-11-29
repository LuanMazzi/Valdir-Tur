<?php
require_once(__DIR__ . '/../config/config.php');
require_once(__DIR__ . '/../config/conexao.php');
require_once(__DIR__ . '/../includes/galeria.php');

// Página de um veículo. Pega o id da URL e busca o veículo (só se estiver ativo)
$id = mysqli_real_escape_string($conexao, $_GET['id'] ?? '');
$sql = "SELECT * FROM tbVeiculo WHERE idVeiculo = '$id' AND status = 'Ativo'";
$resultado = mysqli_query($conexao, $sql);
$veiculo = mysqli_fetch_array($resultado);

// Se tiver dados por andar, mostra o bloco "Distribuição dos lugares"
$doisAndares = $veiculo && (!empty($veiculo['capacidadePrimeiroAndar']) || !empty($veiculo['capacidadeSegundoAndar']));

$andares = [
    ['1º andar', 'capacidadePrimeiroAndar', 'leitoPrimeiroAndar'],
    ['2º andar', 'capacidadeSegundoAndar', 'leitoSegundoAndar'],
];
?>

<!DOCTYPE html>
<html lang="pt-BR">
<title><?= $veiculo ? htmlspecialchars($veiculo['nomeIdentificacao']) . ' - Valdir Tur' : 'Veículo não encontrado - Valdir Tur' ?></title>
<?php include(__DIR__ . '/../includes/head.php'); ?>

<body>
    <?php include(ROOT . '/includes/header.php'); ?>
    <script src="/ValdirTur/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <div class="container my-4 my-lg-5">

        <!-- Veículo não existe ou está inativo -->
        <?php if (!$veiculo): ?>

            <div class="text-center py-5">
                <h2>Veículo não encontrado</h2>
                <p class="text-muted">Esse veículo pode não existir mais ou não estar disponível no momento.</p>
                <a href="/ValdirTur/frota" class="btn btn-primary mt-3">Voltar pra Frota</a>
            </div>

        <?php else: ?>

            <!-- Caminho da página (Início > Frota > veículo) -->
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="/ValdirTur/index.php">Início</a></li>
                    <li class="breadcrumb-item"><a href="/ValdirTur/frota">Frota</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($veiculo['nomeIdentificacao']) ?></li>
                </ol>
            </nav>

            <div class="row g-4 g-lg-5">

                <!-- Esquerda: galeria, descrição e lugares por andar -->
                <div class="col-lg-7">
                    <?php galeriaMidia(midiaLista($veiculo['midia']), $veiculo['nomeIdentificacao'], 'galeriaVeiculo'); ?>

                    <?php if (!empty($veiculo['descricao'])): ?>
                        <h2 class="h4 mt-4">Sobre o veículo</h2>
                        <p class="text-secondary"><?= nl2br(htmlspecialchars($veiculo['descricao'])) ?></p>
                    <?php endif; ?>

                    <?php if ($doisAndares): ?>
                        <h2 class="h4 mt-4">Distribuição dos lugares</h2>
                        <div class="row g-3">
                            <?php foreach ($andares as [$rotulo, $capacidade, $leito]): ?>
                                <?php if (!empty($veiculo[$capacidade])): ?>
                                    <div class="col-sm-6">
                                        <div class="border rounded-3 p-3 h-100">
                                            <div class="small text-secondary"><?= $rotulo ?></div>
                                            <div class="fs-4 fw-bold"><?= htmlspecialchars($veiculo[$capacidade]) ?> lugares</div>
                                            <?php if (!empty($veiculo[$leito])): ?>
                                                <span class="badge rounded-pill bg-light text-dark border"><?= htmlspecialchars($veiculo[$leito]) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Direita: resumo que fica fixo ao rolar a página -->
                <div class="col-lg-5">
                    <div class="sticky-lg-top" style="top: 1.5rem;">
                        <div class="bg-white border rounded-3 shadow-sm p-4">

                            <h1 class="h3 fw-bold"><?= htmlspecialchars($veiculo['nomeIdentificacao']) ?></h1>

                            <?php if (!empty($veiculo['tags'])): ?>
                                <div class="mt-2">
                                    <?php foreach (explode(',', $veiculo['tags']) as $tag): ?>
                                        <span class="badge rounded-pill bg-primary"><?= htmlspecialchars(trim($tag)) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div class="mt-3">
                                <span class="text-secondary small">Capacidade</span>
                                <div class="fs-2 fw-bold lh-1"><?= htmlspecialchars($veiculo['capacidadeTotal']) ?> <span class="fs-5 fw-normal">lugares</span></div>
                            </div>

                            <hr>

                            <!-- Tipo, ano e leito -->
                            <ul class="list-unstyled mb-0 d-grid gap-3">
                                <li class="d-flex gap-3">
                                    <i class="bi bi-bus-front text-primary fs-5"></i>
                                    <div>
                                        <div class="small text-secondary">Tipo</div>
                                        <?= htmlspecialchars($veiculo['tipoVeiculo']) ?>
                                    </div>
                                </li>
                                <li class="d-flex gap-3">
                                    <i class="bi bi-calendar3 text-primary fs-5"></i>
                                    <div>
                                        <div class="small text-secondary">Ano</div>
                                        <?= htmlspecialchars($veiculo['ano']) ?>
                                    </div>
                                </li>
                                <?php if (!empty($veiculo['tipoLeito'])): ?>
                                    <li class="d-flex gap-3">
                                        <i class="bi bi-moon-stars text-primary fs-5"></i>
                                        <div>
                                            <div class="small text-secondary">Tipo de leito</div>
                                            <?= htmlspecialchars($veiculo['tipoLeito']) ?>
                                        </div>
                                    </li>
                                <?php endif; ?>
                            </ul>

                            <div class="d-grid gap-2 mt-4">
                                <a href="/ValdirTur/contato.php" class="btn btn-primary btn-lg">Pedir orçamento</a>
                                <a href="/ValdirTur/frota" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Ver toda a frota</a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

        <?php endif; ?>

    </div>

    <?php include(ROOT . '/includes/footer.php'); ?>
</body>

</html>
