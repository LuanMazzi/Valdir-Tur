<?php
session_start();

// Cadastro de fretamento (orçamento de viagem com um ônibus da frota)

// Se não estiver logado, volta pro login
if (!isset($_SESSION['admin'])) {
    header('Location: /ValdirTur/login.php');
    exit;
}

// Configurações, banco, agenda dos ônibus e validação de data
require_once(__DIR__ . '/../config/config.php');
require_once(__DIR__ . '/../config/conexao.php');
require_once(__DIR__ . '/../includes/agenda.php');
require_once(__DIR__ . '/../includes/validar-data.php');

// Devolve o que foi digitado no campo, pra não perder tudo se der erro
function valor($campo)
{
    return htmlspecialchars($_POST[$campo] ?? '');
}

// Mensagem que aparece em cima do formulário
$mensagem = "";
if (isset($_GET['sucesso'])) {
    $mensagem = "<div class='alert alert-success'>Fretamento cadastrado com sucesso!</div>";
}

// Quando clica em Salvar
if (isset($_POST['salvar'])) {
    // Pega os dados do formulário (o escape protege contra SQL injection)
    $idVeiculo              = mysqli_real_escape_string($conexao, $_POST['idVeiculo'] ?? '');
    $idCliente              = mysqli_real_escape_string($conexao, $_POST['idCliente'] ?? '');
    $idFuncionario          = mysqli_real_escape_string($conexao, $_POST['idFuncionario'] ?? '');
    $cidadeOrigem           = mysqli_real_escape_string($conexao, $_POST['cidadeOrigem'] ?? '');
    $locaisEmbarque         = mysqli_real_escape_string($conexao, $_POST['locaisEmbarque'] ?? '');
    $dataHoraSaida          = mysqli_real_escape_string($conexao, $_POST['dataHoraSaida'] ?? '');
    $destino                = mysqli_real_escape_string($conexao, $_POST['destino'] ?? '');
    $dataHoraRetorno        = mysqli_real_escape_string($conexao, $_POST['dataHoraRetorno'] ?? '');
    $valorCombustivel       = mysqli_real_escape_string($conexao, $_POST['valorCombustivel'] ?? '0');
    $consumoCombustivel     = mysqli_real_escape_string($conexao, $_POST['consumoCombustivel'] ?? '');
    $qtdKm                  = mysqli_real_escape_string($conexao, $_POST['qtdKm'] ?? '0');
    $valorKm                = mysqli_real_escape_string($conexao, ($_POST['valorKm'] ?? '') !== '' ? $_POST['valorKm'] : '0');
    $preco                  = mysqli_real_escape_string($conexao, $_POST['preco'] ?? '0');
    $valorSinal             = mysqli_real_escape_string($conexao, ($_POST['valorSinal'] ?? '') !== '' ? $_POST['valorSinal'] : '0');
    $qtdPassageiros         = mysqli_real_escape_string($conexao, $_POST['qtdPassageiros'] ?? '0');
    $status                 = mysqli_real_escape_string($conexao, $_POST['status'] ?? '');

    // Comando que grava o fretamento no banco
    $sql = "INSERT INTO `tbFretamento` (
        `idVeiculo`, `idCliente`, `idFuncionario`, `cidadeOrigem`, `locaisEmbarque`, `dataHoraSaida`,
        `destino`, `dataHoraRetorno`, `valorCombustivel`, `qtdKm`, `valorKm`, `consumoCombustivel`, `preco`, `valorSinal`, `qtdPassageiros`, `status`
    ) VALUES (
        '$idVeiculo', '$idCliente', '$idFuncionario', '$cidadeOrigem', '$locaisEmbarque', '$dataHoraSaida',
        '$destino', '$dataHoraRetorno', '$valorCombustivel', '$qtdKm', '$valorKm', '$consumoCombustivel', '$preco', '$valorSinal', '$qtdPassageiros', '$status'
    )";

    // Antes de gravar, confere se está tudo certo:
    // 1) Se for aprovado, o ônibus precisa estar livre nessas datas
    $erro = validarAgendaFretamento($conexao, $_POST['idVeiculo'] ?? 0, $_POST['dataHoraSaida'] ?? '', $_POST['dataHoraRetorno'] ?? '', $_POST['status'] ?? '');

    // 2) A saída não pode ser numa data que já passou
    if ($erro === '' && dataNoPassado($_POST['dataHoraSaida'] ?? '')) {
        $erro = 'A data de saída não pode estar no passado.';
    }

    // 3) O sinal não pode ser maior que o valor total
    if ($erro === '' && (float) $valorSinal > (float) $preco) {
        $erro = 'O sinal não pode ser maior que o valor do orçamento.';
    }

    // Deu algum erro: mostra a mensagem. Senão, grava e recarrega a página com aviso de sucesso
    if ($erro !== '') {
        $mensagem = "<div class='alert alert-danger'>" . htmlspecialchars($erro) . "</div>";
    } else {
        try {
            mysqli_query($conexao, $sql);

            header('Location: fretamento.php?sucesso=1');
            exit;
        } catch (mysqli_sql_exception $excecao) {
            $mensagem = "<div class='alert alert-danger'>Erro ao cadastrar: " . htmlspecialchars($excecao->getMessage()) . "</div>";
        }
    }
}

// Listas pros selects (só registros ativos)
$resultadoVeiculos = mysqli_query($conexao, "SELECT * FROM tbVeiculo WHERE status = 'Ativo' ORDER BY nomeIdentificacao");
$resultadoClientes = mysqli_query($conexao, "SELECT * FROM tbCliente WHERE status = 'Ativo' ORDER BY nome, razaoSocial");
$resultadoFuncionarios = mysqli_query($conexao, "SELECT * FROM tbFuncionario WHERE status = 'Ativo' ORDER BY nome");
?>

<!DOCTYPE html>
<html lang="pt-BR">
<title>Cadastro de fretamento</title>
<?php include(__DIR__ . '/../includes/head.php'); ?>

<body class="d-flex flex-nowrap" style="background-color: #f1f1f1">
    <script src="/ValdirTur/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <!-- Menu lateral -->
    <?php include(__DIR__ . '/../includes/sidebar-admin.php'); ?>

    <main class="w-100 p-4" style="overflow-y: auto;">
        <section class="container py-5">
            <form method="POST">
                <!-- Botão pra voltar pra lista de fretamentos -->
                <button class="botao-voltar" type="button" onclick="window.location.href='listas/fretamentos.php'">
                    <i class="bi bi-signpost-split-fill fs-4"></i>
                </button>
                <i class="bi bi-arrow-right-short"></i>
                <label class="pb-2"><strong>Adicionar fretamento (orçamento)</strong></label>

                <?= $mensagem ?>

                <div class="row">
                    <div class="col-lg-8 col-md-12">
                        <div class="card-principal">
                            <div class="card-principal-conteudo">
                                <!-- Cliente (o + abre o cadastro de cliente) -->
                                <div class="d-flex align-items-center">
                                    <strong><label>Cliente</label></strong>
                                    <a href="cadastro/cliente.php" class="ms-auto text-decoration-none">
                                        <button class="btn btn-sm btn-dark my-1" type="button"><i class="bi bi-plus-circle"></i></button>
                                    </a>
                                </div>

                                <select class="form-select" name="idCliente" required>
                                    <option value="" <?= empty($_POST['idCliente']) ? 'selected' : '' ?> disabled>Selecione um cliente ativo</option>
                                    <?php while ($cliente = mysqli_fetch_assoc($resultadoClientes)): ?>
                                        <?php $nomeExibido = $cliente['tipoCliente'] === 'PJ' ? $cliente['razaoSocial'] : trim($cliente['nome'] . ' ' . $cliente['sobrenome']); ?>
                                        <option value="<?= $cliente['idCliente'] ?>" <?= ($_POST['idCliente'] ?? '') == $cliente['idCliente'] ? 'selected' : '' ?>><?= htmlspecialchars($nomeExibido) ?></option>
                                    <?php endwhile; ?>
                                </select>

                                <div class="d-flex align-items-center">
                                    <strong><label class="d-block pt-3">Veículo</label></strong>
                                    <a href="cadastro/veiculo.php" class="ms-auto text-decoration-none">
                                        <button class="btn btn-sm btn-dark my-1" type="button"><i class="bi bi-plus-circle"></i></button>
                                    </a>
                                </div>

                                <select class="form-select" name="idVeiculo" required>
                                    <option value="" <?= empty($_POST['idVeiculo']) ? 'selected' : '' ?> disabled>Selecione um veículo ativo</option>
                                    <?php while ($veiculo = mysqli_fetch_assoc($resultadoVeiculos)): ?>
                                        <option value="<?= $veiculo['idVeiculo'] ?>" <?= ($_POST['idVeiculo'] ?? '') == $veiculo['idVeiculo'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($veiculo['nomeIdentificacao']) ?> (<?= htmlspecialchars($veiculo['numeracao']) ?>)
                                        </option>
                                    <?php endwhile; ?>
                                </select>

                                <div class="d-flex align-items-center">
                                    <strong><label class="d-block pt-3">Funcionário responsável</label></strong>
                                    <a href="cadastro/funcionario.php" class="ms-auto text-decoration-none">
                                        <button class="btn btn-sm btn-dark my-1" type="button"><i class="bi bi-plus-circle"></i></button>
                                    </a>
                                </div>

                                <select class="form-select" name="idFuncionario" required>
                                    <option value="" <?= empty($_POST['idFuncionario']) ? 'selected' : '' ?> disabled>Selecione um funcionário ativo</option>
                                    <?php while ($funcionario = mysqli_fetch_assoc($resultadoFuncionarios)): ?>
                                        <option value="<?= $funcionario['idFuncionario'] ?>" <?= ($_POST['idFuncionario'] ?? '') == $funcionario['idFuncionario'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($funcionario['nome'] . ' ' . $funcionario['sobrenome']) ?> - <?= htmlspecialchars($funcionario['funcao']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>

                                <!-- Origem e destino: ao digitar, aparecem sugestões de cidades (openstreetmap.js). -->
                                <!-- Os campos escondidos guardam a posição da cidade pra calcular os km. -->
                                <label class="form-label pt-3">Origem</label>
                                <div class="position-relative">
                                    <input class="form-control" type="text" name="cidadeOrigem" id="cidadeOrigem" placeholder="Cidade de origem" autocomplete="off" value="<?= valor('cidadeOrigem') ?>" required>
                                </div>
                                <input type="hidden" id="cidadeOrigemLat">
                                <input type="hidden" id="cidadeOrigemLon">

                                <label class="form-label pt-3">Destino</label>
                                <div class="position-relative">
                                    <input class="form-control" type="text" name="destino" id="destino" placeholder="Cidade de destino" autocomplete="off" value="<?= valor('destino') ?>" required>
                                </div>
                                <input type="hidden" id="destinoLat">
                                <input type="hidden" id="destinoLon">

                                <label class="form-label pt-2">Local(is) de Embarque</label>
                                <input class="form-control" type="text" name="locaisEmbarque" placeholder="Local(is) de Embarque" value="<?= valor('locaisEmbarque') ?>" required>

                                <label class="form-label pt-2">Quantidade de Passageiros</label>
                                <input class="form-control" type="number" name="qtdPassageiros" min="0" placeholder="Quantidade de passageiros" value="<?= valor('qtdPassageiros') ?>" required>

                                <div class="row">
                                    <div class="col-md-6">
                                        <label class="form-label pt-2">Data e Hora de Saída</label>
                                        <input type="datetime-local" class="form-control" name="dataHoraSaida" value="<?= valor('dataHoraSaida') ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label pt-2">Data e Hora de Retorno</label>
                                        <input type="datetime-local" class="form-control" name="dataHoraRetorno" value="<?= valor('dataHoraRetorno') ?>" required>
                                    </div>
                                </div>

                                <!-- Aqui aparece se o veículo está livre ou ocupado nas datas escolhidas -->
                                <div id="avisoAgenda" class="d-none"></div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <!-- Valores da viagem. Mexer em qualquer um recalcula o orçamento e o combustível -->
                                        <label class="form-label pt-2">Quantidade de Km</label>
                                        <input type="number" class="form-control" name="qtdKm" id="qtdKm" step="0.01" min="0" placeholder="0" oninput="calcularValores()" value="<?= valor('qtdKm') ?>" required>
                                        <small class="text-muted">Calculado automaticamente (ida e volta) ao selecionar origem e destino</small>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label pt-2">Valor do Combustível</label>
                                        <div class="input-group">
                                            <span class="input-group-text">R$</span>
                                            <input type="number" class="form-control" id="preco" name="valorCombustivel" step="0.01" min="0" placeholder="0,00" oninput="calcularValores()" value="<?= valor('valorCombustivel') ?>" required>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label pt-2">Kilometros por Litro</label>
                                        <div class="input-group">
                                            <input type="number" id="consumo" class="form-control" name="consumoCombustivel" step="0.01" min="0" placeholder="Km/L" oninput="calcularValores()" value="<?= valor('consumoCombustivel') ?>" required>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label pt-2">Valor do Km</label>
                                        <div class="input-group">
                                            <span class="input-group-text">R$</span>
                                            <input type="number" id="valorKm" class="form-control" name="valorKm" step="0.01" min="0" placeholder="0,00" oninput="calcularValores()" value="<?= valor('valorKm') ?>">
                                        </div>
                                    </div>
                                </div>
                                <small class="text-muted d-block mt-2" id="infoCombustivel"></small>

                                <!-- Cálculos dos valores da viagem -->
                                <script>
                                    // Combustível estimado = (km ÷ km por litro) × preço do litro.
                                    // Mostra também quanto isso representa do orçamento.
                                    function atualizarCombustivel() {
                                        const km = parseFloat(document.getElementById('qtdKm').value) || 0;
                                        const consumo = parseFloat(document.getElementById('consumo').value) || 0;
                                        const precoLitro = parseFloat(document.getElementById('preco').value) || 0;
                                        const orcamento = parseFloat(document.getElementById('gasto').value) || 0;
                                        const info = document.getElementById('infoCombustivel');

                                        if (km > 0 && consumo > 0 && precoLitro > 0) {
                                            const combustivel = (km / consumo) * precoLitro;
                                            info.textContent = 'Combustível estimado: ' + formatarEmReais(combustivel) +
                                                (orcamento > 0 ? ' (' + Math.round(100 * combustivel / orcamento) + '% do orçamento)' : '');
                                        } else {
                                            info.textContent = '';
                                        }
                                    }

                                    // Orçamento = km × valor do km (só se os dois estiverem preenchidos)
                                    function calcularValores() {
                                        const km = parseFloat(document.getElementById('qtdKm').value) || 0;
                                        const valorKm = parseFloat(document.getElementById('valorKm').value) || 0;

                                        if (km > 0 && valorKm > 0) {
                                            document.getElementById('gasto').value = (km * valorKm).toFixed(2);
                                        }

                                        atualizarCombustivel();
                                        atualizarSinal();
                                    }
                                </script>

                                <label class="form-label pt-2">Valor do Orçamento</label>
                                <div class="input-group">
                                    <span class="input-group-text">R$</span>
                                    <input type="number" id="gasto" class="form-control" name="preco" step="0.01" min="0" placeholder="0,00" value="<?= valor('preco') ?>" required>
                                </div>

                                <!-- Sinal: entrada que o cliente paga pra garantir a data -->
                                <label class="form-label pt-2">Sinal (entrada para reservar a data)</label>
                                <div class="input-group">
                                    <span class="input-group-text">R$</span>
                                    <input type="number" id="valorSinal" class="form-control" name="valorSinal" step="0.01" min="0" placeholder="0,00" value="<?= valor('valorSinal') ?>">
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
                                    <?php foreach (['Orçamento', 'Aprovado', 'Cancelado', 'Rascunho'] as $opcao): ?>
                                        <option value="<?= $opcao ?>" <?= ($_POST['status'] ?? 'Orçamento') === $opcao ? 'selected' : '' ?>><?= $opcao ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted d-block mt-2">Apenas fretamentos com status <strong>"Aprovado"</strong> reservam o ônibus na agenda.</small>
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
                return valor.toLocaleString('pt-BR', {
                    style: 'currency',
                    currency: 'BRL'
                });
            }

            // Mostra o sinal mínimo sugerido (10% do orçamento) e quanto falta pagar.
            // O saldo deve ser pago até a véspera da viagem.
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
            atualizarCombustivel();
        </script>
        <script>
            // Conferência da agenda do ônibus enquanto preenche o formulário.
            // Pergunta pro disponibilidade-veiculo.php se o veículo está livre nas datas.
            const urlAgenda = 'disponibilidade-veiculo.php';
            const campoVeiculo = document.querySelector('[name="idVeiculo"]');
            const campoRetorno = document.querySelector('[name="dataHoraRetorno"]');
            const avisoAgenda = document.getElementById('avisoAgenda');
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
                    avisoAgenda.textContent = 'Veículo disponível neste período. ';
                    return;
                }

                const aprovando = campoStatus.value === 'Aprovado';
                avisoAgenda.className = 'alert py-2 mt-2 mb-0 ' + (aprovando ? 'alert-danger' : 'alert-warning');
                avisoAgenda.textContent = respostaAgenda.mensagem + (aprovando ?
                    ' Não será possível salvar como Aprovado: escolha outro veículo ou outras datas.' :
                    ' Você ainda pode salvar como orçamento, mas não poderá aprovar enquanto houver conflito.');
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
                        // Se a consulta falhar, o PHP confere de novo na hora de salvar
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
