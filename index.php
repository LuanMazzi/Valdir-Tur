<?php
// Página inicial do site
session_start();

require_once(__DIR__ . '/config/config.php');
require_once(__DIR__ . '/config/conexao.php');

// Pacotes ativos pra mostrar nos cards, do mais próximo pro mais distante
$sql = "SELECT * FROM tbpacote WHERE status = 'Ativo' ORDER BY dataHoraSaida ASC";
$resultado = mysqli_query($conexao, $sql);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<title>Valdir Tur</title>
<?php include(__DIR__ . '/includes/head.php'); ?>

<style>
    .card {
        border-radius: 20px;
    }
</style>

<body>
    <?php include 'includes/header.php'; ?>

    <br>

    <!-- Erro do login (ex: senha errada) -->
    <?php if (isset($_SESSION['mensagemErro'])): ?>
        <div class="container alert alert-danger">
            <p><?php echo $_SESSION['mensagemErro']; ?></p>
        </div>
        <!-- Apaga a mensagem pra ela não voltar ao atualizar a página -->
        <?php unset($_SESSION['mensagemErro']); ?>
    <?php endif; ?>

    <!-- Banner principal -->
    <div class="container card overflow-hidden p-0 shadow-sm">
        <div class="row align-items-center g-0">
            <div class="col-md-9 p-4 p-lg-5">
                <h1 class="display-5 fw-bold">Viaje com Conforto e Segurança, <br> a sua jornada começa aqui.</h1>
                <p class="lead">A Valdir Tur oferece as melhores experiências em turismo rodoviário, com frotas
                    modernas, motoristas experientes e roteiros inesquecíveis por todo o Brasil.</p>
                <div class="d-grid gap-2 d-md-flex justify-content-md-start mt-4">
                    <a href="pacotes/pacotes.php" class="btn btn-primary btn-lg px-4 me-md-2">Ver Pacotes</a>
                    <a href="contato.php" class="btn btn-outline-secondary btn-lg px-4">Falar Conosco</a>
                </div>
            </div>
            <div class="col-md-3">
                <img src="./assets/img/foto-capa-onibus.png" class="img-fluid w-100" alt="Frota Valdir Tur"
                    style="height: auto; object-fit: cover; display: block;">
            </div>
        </div>
    </div>

    <div class="container mt-5">
        <!-- Cards dos pacotes (clicar abre o pacote) -->
        <h1 class="mb-4 text-center titulo-personalizado">Nossos Pacotes</h1>

        <div class="row row-cols-1 row-cols-md-3 g-4">
            <?php if (mysqli_num_rows($resultado) === 0): ?>
                <div class="w-100">
                    <h6 class="text-center text-muted">Nenhum pacote disponível no momento.</h6>
                </div>
            <?php else: ?>
                <?php while ($pacote = mysqli_fetch_array($resultado)): ?>
                    <?php $imagemCapa = midiaPrimeiraImagem($pacote['midia']); ?>
                    <a href="/ValdirTur/pacotes/pacote?id=<?= $pacote['idPacote'] ?>"
                        class="col text-decoration-none text-reset">
                        <div class="card h-100">
                            <img src="<?= $imagemCapa ? '/ValdirTur/assets/uploads/' . htmlspecialchars($imagemCapa) : '/ValdirTur/assets/img/pacote-padrao.jpg' ?>"
                                class="card-img-top" alt="<?= htmlspecialchars($pacote['nomePacote']) ?>"
                                style="height: 200px; object-fit: cover;">
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?= htmlspecialchars($pacote['nomePacote']) ?></h5>
                                <p class="card-text"><?= htmlspecialchars($pacote['descricaoCurta']) ?></p>
                                <p class="fw-bold mt-auto mb-0">A partir de R$
                                    <?= number_format((float) $pacote['preco'], 2, ',', '.') ?> por pessoa</p>
                            </div>
                        </div>
                    </a>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="container mt-5">
        <!-- Mapa do Google com a localização da empresa -->
        <h1 class="mb-4 text-center titulo-personalizado">Onde estamos localizados</h1>
        <iframe src="https://www.google.com/maps/embed?pb=!4v1795613737057!6m8!1m7!1srxTDQR6yMjSJFVy2W3Qe2Q!2m2!1d-24.07952396819424!2d-54.25366963075644!3f57.821760695811356!4f13.447969308133736!5f0.7820865974627469"
            width="100%"
            height="450"
            style="border:0;"
            allowfullscreen=""
            loading="lazy"
            referrerpolicy="strict-origin-when-cross-origin">
        </iframe>
    </div>

    <br>

    <?php include 'includes/footer.php'; ?>
</body>

</html>
