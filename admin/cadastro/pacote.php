<?php
session_start();

// Cadastro de pacote de viagem

// Se não estiver logado, volta pro login
if (!isset($_SESSION['admin'])) {
    header('Location: /ValdirTur/login.php');
    exit;
}

require_once(__DIR__ . '/../../config/config.php');
require_once(__DIR__ . '/../../config/conexao.php');
require_once(__DIR__ . '/../../includes/validar-data.php');

// Devolve o que foi digitado no campo, pra não perder tudo se der erro
function valor($campo)
{
    return htmlspecialchars($_POST[$campo] ?? '');
}

// Mensagem que aparece em cima do formulário
$mensagem = "";
if (isset($_GET['sucesso'])) {
    $mensagem = "<div class='alert alert-success'>Pacote cadastrado com sucesso!</div>";
}

// Ao salvar: se a saída já passou, nem grava
if (isset($_POST["salvar"]) && dataNoPassado($_POST['dataHoraSaida'] ?? '')) {
    $mensagem = "<div class='alert alert-danger'>A data de saída não pode estar no passado.</div>";
} elseif (isset($_POST["salvar"])) {
    $diretorio = __DIR__ . '/../../assets/uploads/';

    // Upload das fotos e vídeos: só aceita esses formatos
    $extensoesPermitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mov', 'avi', 'webm'];
    $nomesMidia = [];
    if (isset($_FILES['midia']) && is_array($_FILES['midia']['name'])) {
        foreach ($_FILES['midia']['name'] as $posicao => $nomeOriginal) {
            if ($_FILES['midia']['error'][$posicao] !== UPLOAD_ERR_OK || $nomeOriginal === '') {
                continue;
            }

            $extensao = strtolower(pathinfo($nomeOriginal, PATHINFO_EXTENSION));

            if (!in_array($extensao, $extensoesPermitidas, true)) {
                continue;
            }

            // Troca caracteres estranhos do nome e coloca a hora na frente, pra nunca repetir nome
            $nomeSeguro = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', basename($nomeOriginal));
            $nomeSalvo  = time() . "_" . $posicao . "_" . $nomeSeguro;
            move_uploaded_file($_FILES['midia']['tmp_name'][$posicao], $diretorio . $nomeSalvo);
            $nomesMidia[] = $nomeSalvo;
        }
    }
    $nomeMidia = implode(',', $nomesMidia);

    // Pega os dados do formulário
    $nomePacote       = mysqli_real_escape_string($conexao, $_POST['nomePacote'] ?? '');
    $destino          = mysqli_real_escape_string($conexao, $_POST['destino'] ?? '');
    $locaisEmbarque   = mysqli_real_escape_string($conexao, $_POST['locaisEmbarque'] ?? '');
    $dataSaida        = mysqli_real_escape_string($conexao, $_POST['dataHoraSaida'] ?? '');
    $dataRetorno      = mysqli_real_escape_string($conexao, $_POST['dataHoraRetorno'] ?? '');
    $preco            = mysqli_real_escape_string($conexao, $_POST['preco'] ?? '');
    $duracao          = mysqli_real_escape_string($conexao, ($_POST['duracao_viagem'] ?? '') !== '' ? $_POST['duracao_viagem'] : '00:00:00');
    $descricaoCurta   = mysqli_real_escape_string($conexao, $_POST['descricaoCurta'] ?? '');
    $descricaoLonga   = mysqli_real_escape_string($conexao, $_POST['descricaoLonga'] ?? '');
    $vagasDisponiveis = mysqli_real_escape_string($conexao, $_POST['vagasDisponiveis'] ?? '');
    $pacoteParceiro   = mysqli_real_escape_string($conexao, $_POST['pacoteParceiro'] ?? 'Não');
    $status           = mysqli_real_escape_string($conexao, $_POST['status'] ?? '');
    $juros            = (int) ($_POST['juros'] ?? 0);
    $parcelas         = (int) (($_POST['parcelas'] ?? '') !== '' ? $_POST['parcelas'] : 1);

    // Comando que grava o pacote no banco
    $sql = "INSERT INTO `tbpacote` (
        `nomePacote`, `destino`, `locaisEmbarque`, `dataHoraSaida`, `dataHoraRetorno`,
        `preco`, `duracaoViagem`, `descricaoCurta`, `descricaoLonga`, `vagasDisponiveis`, `pacoteParceiro`, `midia`, `status`, `juros`, `qtdParcelas`
    ) VALUES (
        '$nomePacote', '$destino', '$locaisEmbarque', '$dataSaida', '$dataRetorno',
        '$preco', '$duracao', '$descricaoCurta', '$descricaoLonga', '$vagasDisponiveis', '$pacoteParceiro', '$nomeMidia', '$status', '$juros', '$parcelas'
    )";

    try {
        mysqli_query($conexao, $sql);

        header('Location: pacote.php?sucesso=1');
        exit;
    } catch (mysqli_sql_exception $excecao) {
        $mensagem = "<div class='alert alert-danger'>Erro ao cadastrar: " . htmlspecialchars($excecao->getMessage()) . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<title>Cadastro de pacote</title>
<?php include(__DIR__ . '/../../includes/head.php'); ?>

<body class="d-flex flex-nowrap" style="background-color: #f1f1f1">
    <script src="/ValdirTur/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <!-- Menu lateral do painel -->
    <?php include(__DIR__ . '/../../includes/sidebar-admin.php'); ?>

    <main class="w-100 p-4" style="overflow-y: auto;">
        <section class="container py-5">
            <form method="POST" enctype="multipart/form-data">
                <button class="botao-voltar" type="button" onclick="window.location.href='../listas/pacotes.php'">
                    <i class="bi bi-luggage-fill fs-4"></i>
                </button>
                <i class="bi bi-arrow-right-short"></i>
                <label class="pb-2"><strong>Adicionar pacote de viagem</strong></label>

                <?= $mensagem ?>

                <div class="row">
                    <div class="col-lg-8 col-md-12">
                        <div class="card-principal">
                            <div class="card-principal-conteudo">
                                <label class="py-2">Nome do Pacote</label>
                                <input class="form-control" type="text" name="nomePacote" value="<?= valor('nomePacote') ?>" placeholder="Nome do Pacote">

                                <label class="py-2">Descrição Curta</label>
                                <input class="form-control" type="text" name="descricaoCurta" id="descricaoCurta" value="<?= valor('descricaoCurta') ?>" maxlength="100" placeholder="Descrição Curta">

                                <label class="py-2">Descrição Longa</label>
                                <textarea class="form-control" name="descricaoLonga" id="descricaoLonga" rows="5" placeholder="Detalhes completos da viagem"><?= valor('descricaoLonga') ?></textarea>

                                <div class="mb-3">
                                    <label for="fileUpload" class="py-2">Conteúdo (Imagens ou Vídeos)</label>
                                    <input class="form-control" type="file" name="midia[]" id="fileUpload" accept="image/*,video/*" multiple>
                                    <div class="form-text">Você pode selecionar arquivos em etapas; eles serão acumulados abaixo.</div>

                                    <div id="listaArquivos" class="d-flex flex-wrap gap-2 mt-3"></div>
                                </div>

                                <label class="py-2">Destino</label>
                                <input class="form-control" type="text" name="destino" value="<?= valor('destino') ?>" placeholder="Destino da Viagem" required>

                                <label class="py-2">Local(is) de Embarque</label>
                                <input class="form-control" type="text" name="locaisEmbarque" value="<?= valor('locaisEmbarque') ?>" placeholder="Local(is) de Embarque" required>

                                <label class="form-label pt-2">Data e Hora de Saída</label>
                                <input type="datetime-local" class="form-control" id="dataHoraSaida" name="dataHoraSaida" value="<?= valor('dataHoraSaida') ?>" required>

                                <label class="form-label pt-2">Data e Hora de Retorno</label>
                                <input type="datetime-local" class="form-control" id="dataHoraRetorno" name="dataHoraRetorno" value="<?= valor('dataHoraRetorno') ?>" required>

                                <!-- Calculada sozinha pelas datas -->
                                <label class="form-label pt-2">Duração Estimada</label>
                                <div class="input-group">
                                    <input type="text" class="form-control bg-light" id="duracao_display" placeholder="Calculado automaticamente" readonly>
                                    <span class="input-group-text"><i class="bi bi-clock"></i></span>
                                </div>
                                <input type="hidden" name="duracao_viagem" id="duracao_valor">

                                <label class="form-label pt-2">Valor do pacote</label>
                                <div class="input-group">
                                    <span class="input-group-text">R$</span>
                                    <input type="number" class="form-control" name="preco" id="preco" value="<?= valor('preco') ?>" step="0.01" min="0" placeholder="0,00" required>
                                </div>

                                <!-- Parcelamento -->
                                <label class="form-label pt-2">Parcelas</label>
                                <input type="number" class="form-control" name="parcelas" id="parcelas" value="<?= valor('parcelas') ?>" min="1" placeholder="1">

                                <label class="form-label pt-2">Juros (%)</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="juros" id="juros" value="<?= valor('juros') ?>" step="1" min="0" placeholder="0">
                                    <span class="input-group-text">%</span>
                                </div>

                                <div class="input-group mt-2">
                                    <span class="input-group-text">Valor da parcela</span>
                                    <input type="text" class="form-control bg-light" id="valorParcelaDisplay" placeholder="Calculado automaticamente" readonly>
                                </div>

                                <label class="form-label pt-2">Vagas Disponíveis</label>
                                <input type="number" class="form-control" name="vagasDisponiveis" value="<?= valor('vagasDisponiveis') ?>" min="0" placeholder="Quantidade de vagas disponíveis" required>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-12">
                        <!-- Status e parceria (fica fixo do lado ao rolar) -->
                        <div class="card-principal sticky-top">
                            <div class="card-principal-conteudo">
                                <strong><label>Status</label></strong>
                                <select class="form-select" name="status">
                                    <option value="Ativo">Ativo</option>
                                    <option value="Inativo" <?= ($_POST['status'] ?? '') === 'Inativo' ? 'selected' : '' ?>>Inativo</option>
                                    <option value="Finalizado" <?= ($_POST['status'] ?? '') === 'Finalizado' ? 'selected' : '' ?>>Finalizado</option>
                                </select>

                                <strong><label class="d-block pt-3">Pacote de Parceria</label></strong>
                                <?php
                                $parceiro     = $_POST['pacoteParceiro'] ?? 'Não';
                                $temParceria  = $parceiro !== 'Não';
                                $nomeParceiro = $parceiro === 'Sim' || $parceiro === 'Não' ? '' : $parceiro;
                                ?>
                                <select class="form-select" id="selectParceria">
                                    <option value="Não" <?= !$temParceria ? 'selected' : '' ?>>Não</option>
                                    <option value="Sim" <?= $temParceria ? 'selected' : '' ?>>Sim</option>
                                </select>

                                <div id="qualParceria" class="pt-2 <?= $temParceria ? '' : 'd-none' ?>">
                                    <label class="py-2">Nome do Parceiro(a)</label>
                                    <input class="form-control" type="text" id="qualParceriaInput" name="nomeParceiro" placeholder="Nome do parceiro(a)"
                                        value="<?= htmlspecialchars($nomeParceiro) ?>">
                                </div>

                                <input type="hidden" name="pacoteParceiro" id="pacoteParceiroHidden" value="<?= htmlspecialchars($parceiro) ?>">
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
            // Fotos e vídeos: dá pra escolher em várias vezes, e vai juntando tudo numa lista
            const fileUpload = document.getElementById('fileUpload');
            const listaArquivos = document.getElementById('listaArquivos');
            let arquivosAcumulados = [];

            fileUpload.addEventListener('change', function () {
                for (const novoArquivo of this.files) {
                    // Não deixa o mesmo arquivo entrar duas vezes
                    const jaExiste = arquivosAcumulados.some(
                        arquivoExistente => arquivoExistente.name === novoArquivo.name && arquivoExistente.size === novoArquivo.size
                    );
                    if (!jaExiste) {
                        arquivosAcumulados.push(novoArquivo);
                    }
                }

                atualizarInputEVisualizacao();
            });

            // Tira um arquivo da lista (botão X)
            function removerArquivo(posicao) {
                arquivosAcumulados.splice(posicao, 1);
                atualizarInputEVisualizacao();
            }

            // Atualiza o campo de upload com a lista e mostra as prévias
            function atualizarInputEVisualizacao() {
                const dataTransfer = new DataTransfer();
                arquivosAcumulados.forEach(arquivo => dataTransfer.items.add(arquivo));
                fileUpload.files = dataTransfer.files;

                listaArquivos.innerHTML = '';

                arquivosAcumulados.forEach((arquivo, posicao) => {
                    const card = document.createElement('div');
                    card.className = 'border rounded p-2 bg-white position-relative d-flex flex-column align-items-center';
                    card.style.width = '120px';

                    const botaoRemover = document.createElement('button');
                    botaoRemover.type = 'button';
                    botaoRemover.className = 'btn btn-danger btn-sm position-absolute top-0 end-0 m-1 py-0 px-1';
                    botaoRemover.innerHTML = '&times;';
                    botaoRemover.onclick = () => removerArquivo(posicao);
                    card.appendChild(botaoRemover);

                    // Foto mostra a prévia, vídeo mostra um ícone
                    if (arquivo.type.startsWith('image/')) {
                        const imagem = document.createElement('img');
                        imagem.src = URL.createObjectURL(arquivo);
                        imagem.style.width = '100px';
                        imagem.style.height = '70px';
                        imagem.style.objectFit = 'cover';
                        imagem.className = 'rounded mb-1';
                        card.appendChild(imagem);
                    } else {
                        const icone = document.createElement('div');
                        icone.className = 'd-flex align-items-center justify-content-center bg-light rounded mb-1';
                        icone.style.width = '100px';
                        icone.style.height = '70px';
                        icone.innerHTML = '<i class="bi bi-film fs-2 text-secondary"></i>';
                        card.appendChild(icone);
                    }

                    const nome = document.createElement('small');
                    nome.className = 'text-truncate w-100 text-center';
                    nome.title = arquivo.name;
                    nome.textContent = arquivo.name;
                    card.appendChild(nome);

                    listaArquivos.appendChild(card);
                });
            }
        </script>

        <script>
            // Duração da viagem calculada pelas datas de saída e retorno
            const inputSaida = document.getElementById('dataHoraSaida');
            const inputRetorno = document.getElementById('dataHoraRetorno');
            const displayDuracao = document.getElementById('duracao_display');
            const valorDuracao = document.getElementById('duracao_valor');

            function calcularDuracao() {
                if (inputSaida.value && inputRetorno.value) {
                    const dataSaida = new Date(inputSaida.value);
                    const dataRetorno = new Date(inputRetorno.value);

                    if (dataRetorno > dataSaida) {
                        const diferencaMilissegundos = dataRetorno - dataSaida;
                        const diferencaMinutosTotal = Math.round(diferencaMilissegundos / (1000 * 60));
                        const horasTotal = Math.floor(diferencaMinutosTotal / 60);
                        const minutos = diferencaMinutosTotal % 60;
                        const dias = Math.floor(horasTotal / 24);
                        const horasRestantes = horasTotal % 24;

                        let partes = [];

                        if (dias > 0) {
                            partes.push(`${dias} ${dias === 1 ? 'dia' : 'dias'}`);
                        }

                        if (horasRestantes > 0) {
                            partes.push(`${horasRestantes} ${horasRestantes === 1 ? 'hora' : 'horas'}`);
                        }

                        if (dias === 0 && horasRestantes === 0 && minutos > 0) {
                            partes.push(`${minutos} ${minutos === 1 ? 'minuto' : 'minutos'}`);
                        }

                        displayDuracao.value = partes.join(' e ');

                        const horasTexto = String(horasTotal).padStart(2, '0');
                        const minutosTexto = String(minutos).padStart(2, '0');
                        // Valor que vai pro banco, no formato HH:MM:SS
                        valorDuracao.value = `${horasTexto}:${minutosTexto}:00`;
                    }
                }
            }

            inputSaida.addEventListener('change', calcularDuracao);
            inputRetorno.addEventListener('change', calcularDuracao);

            // Valor de cada parcela = (preço + juros) ÷ número de parcelas
            const inputPreco = document.getElementById('preco');
            const inputJuros = document.getElementById('juros');
            const inputParcelas = document.getElementById('parcelas');
            const valorParcelaDisplay = document.getElementById('valorParcelaDisplay');

            function calcularParcela() {
                const preco = parseFloat(inputPreco.value) || 0;
                const juros = parseFloat(inputJuros.value) || 0;
                const parcelas = parseInt(inputParcelas.value) || 0;

                if (preco > 0 && parcelas > 0) {
                    const totalComJuros = preco * (1 + juros / 100);
                    const valorParcela = totalComJuros / parcelas;
                    valorParcelaDisplay.value = valorParcela.toLocaleString('pt-BR', {
                        style: 'currency',
                        currency: 'BRL'
                    });
                } else {
                    valorParcelaDisplay.value = '';
                }
            }
            inputPreco.addEventListener('input', calcularParcela);
            inputJuros.addEventListener('input', calcularParcela);
            inputParcelas.addEventListener('input', calcularParcela);

            calcularDuracao();
            calcularParcela();

            // Pacote de parceria: se for Sim, pede o nome do parceiro.
            // O que vai pro banco é o nome do parceiro, ou 'Não'.
            const selectParceria = document.getElementById('selectParceria');
            const qualParceria = document.getElementById('qualParceria');
            const qualParceriaInput = document.getElementById('qualParceriaInput');
            const pacoteParceiroHidden = document.getElementById('pacoteParceiroHidden');

            function atualizarParceiro() {
                pacoteParceiroHidden.value = selectParceria.value === 'Sim' ?
                    (qualParceriaInput.value.trim() || 'Sim') :
                    'Não';
            }

            selectParceria.addEventListener('change', function () {
                qualParceria.classList.toggle('d-none', this.value !== 'Sim');
                atualizarParceiro();
            });
            qualParceriaInput.addEventListener('input', atualizarParceiro);
        </script>
        <!-- Avisa se tentar sair da página sem salvar -->
        <script src="/ValdirTur/assets/js/protecao-form.js"></script>
    </main>
</body>

</html>
