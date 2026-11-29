<?php
session_start();

// Edição de um fretamento que já existe

// Se não estiver logado, volta pro login
if (!isset($_SESSION['admin'])) {
    header('Location: /ValdirTur/login.php');
    exit;
}

// Configurações, banco, agenda dos ônibus e validação de data
require_once(__DIR__ . '/../../config/config.php');
require_once(__DIR__ . '/../../config/conexao.php');
require_once(__DIR__ . '/../../includes/agenda.php');
require_once(__DIR__ . '/../../includes/validar-data.php');

$erro = "";
$sucesso = false;
// Id do fretamento: vem pela URL (?id=) ou pelo formulário ao salvar
$id = $_POST['id'] ?? $_GET['id'] ?? '';

// Quando clica em Salvar
if (isset($_POST['salvar'])) {
    // Pega os dados do formulário
    $id               = mysqli_real_escape_string($conexao, $_POST['id'] ?? '');
    $idVeiculo        = mysqli_real_escape_string($conexao, $_POST['idVeiculo'] ?? '');
    $idCliente        = mysqli_real_escape_string($conexao, $_POST['idCliente'] ?? '');
    $idFuncionario    = mysqli_real_escape_string($conexao, $_POST['idFuncionario'] ?? '');
    $cidadeOrigem     = mysqli_real_escape_string($conexao, $_POST['cidadeOrigem'] ?? '');
    $locaisEmbarque   = mysqli_real_escape_string($conexao, $_POST['locaisEmbarque'] ?? '');
    $dataHoraSaida    = mysqli_real_escape_string($conexao, $_POST['dataHoraSaida'] ?? '');
    $destino          = mysqli_real_escape_string($conexao, $_POST['destino'] ?? '');
    $dataHoraRetorno  = mysqli_real_escape_string($conexao, $_POST['dataHoraRetorno'] ?? '');
    $valorCombustivel = mysqli_real_escape_string($conexao, $_POST['valorCombustivel'] ?? '0');
    $qtdKm            = mysqli_real_escape_string($conexao, $_POST['qtdKm'] ?? '0');
    $valorKm          = mysqli_real_escape_string($conexao, ($_POST['valorKm'] ?? '') !== '' ? $_POST['valorKm'] : '0');
    $preco            = mysqli_real_escape_string($conexao, $_POST['preco'] ?? '0');
    $valorSinal       = mysqli_real_escape_string($conexao, ($_POST['valorSinal'] ?? '') !== '' ? $_POST['valorSinal'] : '0');
    $qtdPassageiros   = mysqli_real_escape_string($conexao, $_POST['qtdPassageiros'] ?? '0');
    $status           = mysqli_real_escape_string($conexao, $_POST['status'] ?? '');

    // Comando que atualiza o fretamento no banco
    $sql = "UPDATE `tbFretamento` SET
        `idVeiculo` = '$idVeiculo',
        `idCliente` = '$idCliente',
        `idFuncionario` = '$idFuncionario',
        `cidadeOrigem` = '$cidadeOrigem',
        `locaisEmbarque` = '$locaisEmbarque',
        `dataHoraSaida` = '$dataHoraSaida',
        `destino` = '$destino',
        `dataHoraRetorno` = '$dataHoraRetorno',
        `valorCombustivel` = '$valorCombustivel',
        `qtdKm` = '$qtdKm',
        `valorKm` = '$valorKm',
        `preco` = '$preco',
        `valorSinal` = '$valorSinal',
        `qtdPassageiros` = '$qtdPassageiros',
        `status` = '$status'
        WHERE `idFretamento` = '$id'";

    // Confere a agenda do ônibus (passando o id pra não dar conflito com ele mesmo)
    $erro = validarAgendaFretamento($conexao, $_POST['idVeiculo'] ?? 0, $_POST['dataHoraSaida'] ?? '', $_POST['dataHoraRetorno'] ?? '', $_POST['status'] ?? '', $id);

    // Data no passado só dá erro se a pessoa trocou a data.
    // Assim dá pra editar um fretamento antigo sem mexer na saída.
    $saidaSalva = mysqli_fetch_assoc(mysqli_query($conexao, "SELECT dataHoraSaida FROM tbFretamento WHERE idFretamento = " . (int) $id))['dataHoraSaida'] ?? '';
    $novaSaida  = $_POST['dataHoraSaida'] ?? '';

    if ($erro === '' && strtotime($novaSaida) !== strtotime($saidaSalva) && dataNoPassado($novaSaida)) {
        $erro = 'A data de saída não pode estar no passado.';
    }

    // O sinal não pode ser maior que o valor total
    if ($erro === '' && (float) $valorSinal > (float) $preco) {
        $erro = 'O sinal não pode ser maior que o valor do orçamento.';
    }

    // Tudo certo: grava no banco
    if ($erro === '') {
        try {
            mysqli_query($conexao, $sql);
            $sucesso = true;
        } catch (mysqli_sql_exception $excecao) {
            $erro = "Erro ao alterar: " . $excecao->getMessage();
        }
    }
}

// Busca o fretamento pra preencher o formulário
$idBusca = mysqli_real_escape_string($conexao, $id);
$sql = "SELECT * FROM tbFretamento WHERE idFretamento = '$idBusca'";
$resultado = mysqli_query($conexao, $sql);
$fretamento = mysqli_fetch_assoc($resultado);

// Se deu erro, mostra o que a pessoa tinha digitado (e não o que está no banco)
if ($erro !== "") {
    $fretamento = array_merge($fretamento, $_POST);
}

// O campo datetime-local precisa da data no formato 2026-11-20T08:00
$dataSaidaInput   = $fretamento['dataHoraSaida'] ? date('Y-m-d\TH:i', strtotime($fretamento['dataHoraSaida'])) : '';
$dataRetornoInput = $fretamento['dataHoraRetorno'] ? date('Y-m-d\TH:i', strtotime($fretamento['dataHoraRetorno'])) : '';

// Listas pros selects (só registros ativos)
$resultadoVeiculos = mysqli_query($conexao, "SELECT * FROM tbVeiculo WHERE status = 'Ativo' ORDER BY nomeIdentificacao");
$resultadoClientes = mysqli_query($conexao, "SELECT * FROM tbCliente WHERE status = 'Ativo' ORDER BY nome, razaoSocial");
$resultadoFuncionarios = mysqli_query($conexao, "SELECT * FROM tbFuncionario WHERE status = 'Ativo' ORDER BY nome");
?>

<!DOCTYPE html>
<html lang="pt-BR">
<title>Alterar fretamento</title>
<?php include(__DIR__ . '/../../includes/head.php'); ?>

<body class="d-flex flex-nowrap" style="background-color: #f1f1f1">
    <script src="/ValdirTur/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <!-- Menu lateral -->
    <?php include(__DIR__ . '/../../includes/sidebar-admin.php'); ?>

    <main class="w-100 p-4" style="overflow-y: auto;">
        <section class="container py-5">
            <form method="POST">
                <button class="botao-voltar" type="button" onclick="window.location.href='../listas/fretamentos.php'">
                    <i class="bi bi-signpost-split-fill fs-4"></i>
                </button>
                <i class="bi bi-arrow-right-short"></i>
                <label class="pb-2"><strong>Alterar fretamento (orçamento)</strong></label>

                <!-- Mensagens de sucesso ou erro -->
                <?php if ($sucesso): ?>
                    <div class="alert alert-success">Edição feita com sucesso!</div>
                <?php endif; ?>
                <?php if ($erro !== ""): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
                <?php endif; ?>

                <!-- Guarda o id escondido pra saber qual fretamento salvar -->
                <input type="hidden" name="id" value="<?= $fretamento['idFretamento'] ?>">

                <div class="row">
                    <div class="col-lg-8 col-md-12">
                        <div class="card-principal">
                            <div class="card-principal-conteudo">
                                <strong><label>Cliente</label></strong>
                                <select class="form-select" name="idCliente" required>
                                    <option value="" disabled>Selecione um cliente ativo</option>
                                    <?php while ($cliente = mysqli_fetch_assoc($resultadoClientes)): ?>
                                        <?php $nomeExibido = $cliente['tipoCliente'] === 'PJ' ? $cliente['razaoSocial'] : trim($cliente['nome'] . ' ' . $cliente['sobrenome']); ?>
                                        <option value="<?= $cliente['idCliente'] ?>" <?= $cliente['idCliente'] == $fretamento['idCliente'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($nomeExibido) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>

                                <strong><label class="d-block pt-3">Veículo</label></strong>
                                <select class="form-select" name="idVeiculo" required>
                                    <option value="" disabled>Selecione um veículo ativo</option>
                                    <?php while ($veiculo = mysqli_fetch_assoc($resultadoVeiculos)): ?>
                                        <option value="<?= $veiculo['idVeiculo'] ?>" <?= $veiculo['idVeiculo'] == $fretamento['idVeiculo'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($veiculo['nomeIdentificacao']) ?> (<?= htmlspecialchars($veiculo['numeracao']) ?>)
                                        </option>
                                    <?php endwhile; ?>
                                </select>

                                <strong><label class="d-block pt-3">Funcionário responsável</label></strong>
                                <select class="form-select" name="idFuncionario" required>
                                    <option value="" disabled>Selecione um funcionário ativo</option>
                                    <?php while ($funcionario = mysqli_fetch_assoc($resultadoFuncionarios)): ?>
                                        <option value="<?= $funcionario['idFuncionario'] ?>" <?= $funcionario['idFuncionario'] == $fretamento['idFuncionario'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($funcionario['nome'] . ' ' . $funcionario['sobrenome']) ?> - <?= htmlspecialchars($funcionario['funcao']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>

                                <!-- Destino e origem: ao digitar, aparecem sugestões de cidades (openstreetmap.js) -->
                                <label class="form-label pt-3">Destino</label>
                                <div class="position-relative">
                                    <input class="form-control" type="text" name="destino" id="destino"
                                        value="<?= htmlspecialchars($fretamento['destino']) ?>" autocomplete="off" required>
                                </div>
                                <input type="hidden" id="destinoLat">
                                <input type="hidden" id="destinoLon">

                                <label class="form-label pt-2">Cidade de Origem</label>
                                <div class="position-relative">
                                    <input class="form-control" type="text" name="cidadeOrigem" id="cidadeOrigem"
                                        value="<?= htmlspecialchars($fretamento['cidadeOrigem']) ?>" autocomplete="off" required>
                                </div>
                                <input type="hidden" id="cidadeOrigemLat">
                                <input type="hidden" id="cidadeOrigemLon">

                                <label class="form-label pt-2">Local(is) de Embarque</label>
                                <input class="form-control" type="text" name="locaisEmbarque"
                                    value="<?= htmlspecialchars($fretamento['locaisEmbarque']) ?>" required>

                                <label class="form-label pt-2">Quantidade de Passageiros</label>
                                <input class="form-control" type="number" name="qtdPassageiros" min="0"
                                    value="<?= htmlspecialchars($fretamento['qtdPassageiros']) ?>" required>

                                <div class="row">
                                    <div class="col-md-6">
                                        <label class="form-label pt-2">Data e Hora de Saída</label>
                                        <input type="datetime-local" class="form-control" name="dataHoraSaida"
                                            value="<?= $dataSaidaInput ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label pt-2">Data e Hora de Retorno</label>
                                        <input type="datetime-local" class="form-control" name="dataHoraRetorno"
                                            value="<?= $dataRetornoInput ?>" required>
                                    </div>
                                </div>

                                <!-- Aqui aparece se o veículo está livre ou ocupado nas datas escolhidas -->
                                <div id="avisoAgenda" class="d-none"></div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <!-- Valores da viagem -->
                                        <label class="form-label pt-2">Quantidade de Km</label>
                                        <input type="number" class="form-control" name="qtdKm" id="qtdKm" step="0.01" min="0"
                                            value="<?= htmlspecialchars($fretamento['qtdKm']) ?>" required>
                                        <small class="text-muted">O valor automático é aproximado</small>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label pt-2">Valor do Combustível</label>
                                        <div class="input-group">
                                            <span class="input-group-text">R$</span>
                                            <input type="number" class="form-control" name="valorCombustivel" step="0.01" min="0"
                                                value="<?= htmlspecialchars($fretamento['valorCombustivel']) ?>" required>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label pt-2">Valor do Km</label>
                                        <div class="input-group">
                                            <span class="input-group-text">R$</span>
                                            <input type="number" id="valorKm" class="form-control" name="valorKm" step="0.01" min="0" placeholder="0,00"
                                                value="<?= htmlspecialchars($fretamento['valorKm'] ?? '0') ?>">
                                        </div>
                                        <small class="text-muted">Ao mudar o km ou o valor do km, o orçamento é recalculado (km × valor do km)</small>
                                    </div>
                                </div>

                                <label class="form-label pt-2">Valor do Orçamento</label>
                                <div class="input-group">
                                    <span class="input-group-text">R$</span>
                                    <input type="number" id="gasto" class="form-control" name="preco" step="0.01" min="0"
                                        value="<?= htmlspecialchars($fretamento['preco']) ?>" required>
                                </div>

                                <!-- Sinal: entrada que o cliente paga pra garantir a data -->
                                <label class="form-label pt-2">Sinal (entrada para reservar a data)</label>
                                <div class="input-group">
                                    <span class="input-group-text">R$</span>
                                    <input type="number" id="valorSinal" class="form-control" name="valorSinal" step="0.01" min="0" placeholder="0,00"
                                        value="<?= htmlspecialchars($fretamento['valorSinal'] ?? '0') ?>">
                                </div>
                                <small class="text-muted d-block" id="infoSinal"></small>
                                <small class="text-warning-emphasis d-none" id="avisoSinal">Atenção: o sinal está abaixo de 10% do valor do orçamento.</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-12">
                        <div class="card-principal sticky-top">
                            <div class="card-principal-conteudo">
                                <strong><label>Status</label></strong>
                                <!-- Só o status Aprovado reserva o ônibus na agenda -->
                                <select class="form-select" name="status" id="status" required>
                                    <option value="Orçamento" <?= $fretamento['status'] === 'Orçamento' ? 'selected' : '' ?>>Orçamento</option>
                                    <option value="Aprovado" <?= $fretamento['status'] === 'Aprovado' ? 'selected' : '' ?>>Aprovado</option>
                                    <option value="Cancelado" <?= $fretamento['status'] === 'Cancelado' ? 'selected' : '' ?>>Cancelado</option>
                                    <option value="Rascunho" <?= $fretamento['status'] === 'Rascunho' ? 'selected' : '' ?>>Rascunho</option>
                                </select>
                                <small class="text-muted d-block mt-2">Só fretamentos <strong>Aprovados</strong> reservam o ônibus na agenda.</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                    <button name="salvar" style="background-color: #0b5ed7; color: white;" class="btn me-md-2" type="submit">Salvar</button>
                </div>
            </form>
        </section>

        <script>
            // Informações do sinal e do saldo
            const campoOrcamento = document.getElementById('gasto');
            const campoSinal = document.getElementById('valorSinal');
            const campoSaida = document.querySelector('[name="dataHoraSaida"]');
            const campoStatus = document.getElementById('status');
            const infoSinal = document.getElementById('infoSinal');
            const avisoSinal = document.getElementById('avisoSinal');

            // Deixa o número no formato de dinheiro, ex: R$ 1.500,00
            function formatarEmReais(valor) {
                return valor.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
            }

            // Mostra o sinal mínimo sugerido (10% do orçamento) e quanto falta pagar até a véspera da viagem
            function atualizarSinal() {
                const total = parseFloat(campoOrcamento.value) || 0;
                const sinal = parseFloat(campoSinal.value) || 0;
                let texto = '';

                if (total > 0) {
                    texto = 'Sinal mínimo sugerido (10%): ' + formatarEmReais(total * 0.10) + ' | Saldo a pagar: ' + formatarEmReais(total - sinal);

                    if (campoSaida.value) {
                        const vespera = new Date(campoSaida.value);
                        vespera.setDate(vespera.getDate() - 1);
                        texto += ' até ' + vespera.toLocaleDateString('pt-BR');
                    }
                }

                infoSinal.textContent = texto;
                // Aviso amarelo quando está aprovado e o sinal é menor que 10%
                avisoSinal.classList.toggle('d-none', !(campoStatus.value === 'Aprovado' && total > 0 && sinal < total * 0.10));
            }

            // Recalcula sempre que algum desses campos mudar
            [campoOrcamento, campoSinal, campoSaida, campoStatus].forEach(campo => {
                campo.addEventListener('input', atualizarSinal);
                campo.addEventListener('change', atualizarSinal);
            });
            atualizarSinal();

            // Orçamento = km × valor do km
            const campoKm = document.getElementById('qtdKm');
            const campoValorKm = document.getElementById('valorKm');

            function calcularOrcamento() {
                const km = parseFloat(campoKm.value) || 0;
                const valorKm = parseFloat(campoValorKm.value) || 0;

                if (km > 0 && valorKm > 0) {
                    campoOrcamento.value = (km * valorKm).toFixed(2);
                    atualizarSinal();
                }
            }

            campoKm.addEventListener('input', calcularOrcamento);
            campoValorKm.addEventListener('input', calcularOrcamento);
        </script>
        <script>
            // Conferência da agenda do ônibus enquanto edita.
            // Pergunta pro disponibilidade-veiculo.php se o veículo está livre nas datas.
            const urlAgenda = '../disponibilidade-veiculo.php';
            const campoVeiculo = document.querySelector('[name="idVeiculo"]');
            const campoRetorno = document.querySelector('[name="dataHoraRetorno"]');
            const avisoAgenda = document.getElementById('avisoAgenda');
            // Manda o id junto pra não dar conflito com o próprio fretamento
            const idDoFretamento = document.querySelector('[name="id"]')?.value || 0;
            let respostaAgenda = null;
            let timerAgenda;
            // Conta as consultas, pra ignorar respostas antigas que chegarem atrasadas
            let numeroConsulta = 0;

            // Mostra o aviso: verde (livre), vermelho (data no passado ou conflito ao aprovar)
            // ou amarelo (conflito, mas ainda é só orçamento)
            function mostrarAvisoAgenda() {
                if (!respostaAgenda) {
                    avisoAgenda.className = 'd-none';
                    return;
                }

                if (respostaAgenda.passado) {
                    avisoAgenda.className = 'alert alert-danger py-2 mt-2 mb-0';
                    avisoAgenda.textContent = respostaAgenda.mensagem;
                    return;
                }

                if (!respostaAgenda.conflito) {
                    avisoAgenda.className = 'alert alert-success py-2 mt-2 mb-0';
                    avisoAgenda.textContent = 'Veículo disponível neste período.';
                    return;
                }

                const aprovando = campoStatus.value === 'Aprovado';
                avisoAgenda.className = 'alert py-2 mt-2 mb-0 ' + (aprovando ? 'alert-danger' : 'alert-warning');
                avisoAgenda.textContent = respostaAgenda.mensagem + (aprovando
                    ? ' Não será possível salvar como Aprovado: escolha outro veículo ou outras datas.'
                    : ' Você ainda pode salvar como orçamento, mas não poderá aprovar enquanto houver conflito.');
            }

            // Faz a consulta da agenda
            function verificarAgenda() {
                clearTimeout(timerAgenda);
                const consulta = ++numeroConsulta;
                respostaAgenda = null;
                mostrarAvisoAgenda();

                // Precisa ter veículo, saída e retorno preenchidos
                if (!campoVeiculo.value || !campoSaida.value || !campoRetorno.value) return;

                if (new Date(campoRetorno.value) <= new Date(campoSaida.value)) {
                    avisoAgenda.className = 'alert alert-warning py-2 mt-2 mb-0';
                    avisoAgenda.textContent = 'A data de retorno deve ser depois da data de saída.';
                    return;
                }

                // Espera um pouquinho (300ms) pra não consultar a cada tecla
                timerAgenda = setTimeout(function () {
                    const parametros = new URLSearchParams({
                        idVeiculo: campoVeiculo.value,
                        saida: campoSaida.value,
                        retorno: campoRetorno.value,
                        ignorar: idDoFretamento
                    });

                    fetch(urlAgenda + '?' + parametros)
                        .then(resposta => resposta.json())
                        .then(dados => {
                            if (consulta !== numeroConsulta) return;
                            respostaAgenda = dados;
                            mostrarAvisoAgenda();
                        })
                        // Se a consulta falhar, tudo bem: o PHP confere de novo na hora de salvar
                        .catch(() => {});
                }, 300);
            }

            // Confere de novo quando mudar o veículo ou as datas
            [campoVeiculo, campoSaida, campoRetorno].forEach(campo => {
                campo.addEventListener('input', verificarAgenda);
                campo.addEventListener('change', verificarAgenda);
            });
            campoStatus.addEventListener('change', mostrarAvisoAgenda);
            verificarAgenda();
        </script>
        <!-- Sugestões de cidades e cálculo dos km (OpenStreetMap) -->
        <script src="/ValdirTur/assets/js/openstreetmap.js"></script>
        <!-- Avisa se tentar sair da página sem salvar -->
        <script src="/ValdirTur/assets/js/protecao-form.js"></script>
    </main>
</body>

</html>
