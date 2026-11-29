<?php
require_once(__DIR__ . '/config/config.php');
require_once(__DIR__ . '/config/conexao.php');

$assuntos = ['Pacotes', 'Orçamento', 'Perguntas gerais'];
$erro = '';

if (isset($_POST['enviar'])) {
    $nomeDigitado = trim($_POST['nome'] ?? '');
    $emailDigitado = trim($_POST['email'] ?? '');
    $assuntoEscolhido = $_POST['assunto'] ?? '';
    $mensagemDigitada = trim($_POST['mensagem'] ?? '');

    if ($nomeDigitado === '' || $emailDigitado === '' || $mensagemDigitada === '' || !in_array($assuntoEscolhido, $assuntos, true)) {
        $erro = 'Preencha todos os campos antes de enviar.';
    } elseif (!filter_var($emailDigitado, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Digite um e-mail válido.';
    } else {
        $nome = urlencode($nomeDigitado);
        $email = urlencode($emailDigitado);
        $assunto = urlencode($assuntoEscolhido);
        $mensagem = urlencode($mensagemDigitada);

        $numeroWhatsapp = "5544984641251";

        $texto = "Olá, sou $nome." . " E-mail: $email. " . "Assunto: $assunto. " . "Mensagem: $mensagem";

        $url = "https://wa.me/{$numeroWhatsapp}?text={$texto}";

        header("Location: $url");
        exit;
    }
}

function valor($campo)
{
    return htmlspecialchars($_POST[$campo] ?? '');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<title>Contato - Valdir Tur</title>
<?php include(__DIR__ . '/includes/head.php'); ?>

<body>
    <?php include 'includes/header.php'; ?>

    <section class="container py-5">
        <form method="POST" class="col-lg-12" id="formContato">
            <div class="card-principal">
                <div class="card-principal-conteudo">

                    <div style="margin-bottom: 16px;">
                        <p class="h1" style="margin-bottom: 0px;">Contato</p>
                        <small>Estamos aqui para lhe atender da melhor forma possível!</small>
                    </div>

                    <?php if ($erro !== ''): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label">Nome completo</label>
                        <input type="text" name="nome" class="form-control" id="nome" placeholder="Seu nome completo" value="<?= valor('nome') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" id="email" placeholder="seu@email.com" value="<?= valor('email') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Assunto</label>
                        <select class="form-select" name="assunto" id="assunto" required>
                            <option value="" disabled <?= empty($_POST['assunto']) ? 'selected' : '' ?>>Selecione o assunto</option>
                            <?php foreach ($assuntos as $opcao): ?>
                                <option value="<?= $opcao ?>" <?= ($_POST['assunto'] ?? '') === $opcao ? 'selected' : '' ?>><?= $opcao ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mensagem</label>
                        <textarea class="form-control" name="mensagem" id="mensagem" rows="3" placeholder="Digite sua mensagem" required><?= valor('mensagem') ?></textarea>
                    </div>

                    <button style="background-color: #2B5FED; color: white;" class="btn me-md-2" name="enviar"
                        type="submit" id="botaoEnviar" disabled>ENVIAR MENSAGEM</button>

                </div>
            </div>
        </form>
    </section>

    <script>
        const formContato = document.getElementById('formContato');
        const botaoEnviar = document.getElementById('botaoEnviar');
        const camposContato = formContato.querySelectorAll('input, select, textarea');

        function liberarEnvio() {
            const tudoPreenchido = Array.from(camposContato).every(campo => campo.value.trim() !== '' && campo.checkValidity());
            botaoEnviar.disabled = !tudoPreenchido;
        }

        camposContato.forEach(campo => {
            campo.addEventListener('input', liberarEnvio);
            campo.addEventListener('change', liberarEnvio);
        });
        liberarEnvio();
    </script>

    <?php include 'includes/footer.php'; ?>
</body>

</html>
