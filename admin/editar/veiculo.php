<?php
session_start();

// Edição de veículo da frota

// Se não estiver logado, volta pro login
if (!isset($_SESSION['admin'])) {
    header('Location: /ValdirTur/login.php');
    exit;
}

require_once(__DIR__ . '/../../config/config.php');
require_once(__DIR__ . '/../../config/conexao.php');

$erro = "";
$sucesso = false;
// Id do veículo: vem pela URL ou pelo formulário ao salvar
$id = $_POST['id'] ?? $_GET['id'] ?? '';

// Quando clica em Salvar: pega os dados do formulário
if (isset($_POST['salvar'])) {
    $id = mysqli_real_escape_string($conexao, $_POST['id'] ?? '');
    $tipoVeiculo = mysqli_real_escape_string($conexao, $_POST['tipoVeiculo'] ?? '');
    $nomeIdentificacao = mysqli_real_escape_string($conexao, $_POST['nomeIdentificacao'] ?? '');
    $numeracao = mysqli_real_escape_string($conexao, $_POST['numeracao'] ?? '');
    $capacidadeTotal = mysqli_real_escape_string($conexao, $_POST['capacidadeTotal'] ?? '');
    $capacidadePrimeiroAndar = mysqli_real_escape_string($conexao, $_POST['capacidadePrimeiroAndar'] ?? '');
    $capacidadeSegundoAndar = mysqli_real_escape_string($conexao, $_POST['capacidadeSegundoAndar'] ?? '');
    $descricao = mysqli_real_escape_string($conexao, $_POST['descricao'] ?? '');
    $tags = mysqli_real_escape_string($conexao, $_POST['tags'] ?? '');
    $ano = mysqli_real_escape_string($conexao, $_POST['ano'] ?? '');
    $placa = mysqli_real_escape_string($conexao, strtoupper($_POST['placa'] ?? ''));
    $tipoLeito = mysqli_real_escape_string($conexao, $_POST['tipoLeito'] ?? '');
    $leitoPrimeiroAndar = mysqli_real_escape_string($conexao, $_POST['leitoPrimeiroAndar'] ?? '');
    $leitoSegundoAndar = mysqli_real_escape_string($conexao, $_POST['leitoSegundoAndar'] ?? '');
    $status = mysqli_real_escape_string($conexao, $_POST['status'] ?? '');

    // Limpa os campos que não fazem sentido pro tipo de veículo
    if (isset($_POST['doisAndares'])) {
        $tipoLeito = '';
    } else {
        $capacidadePrimeiroAndar = $capacidadeSegundoAndar = $leitoPrimeiroAndar = $leitoSegundoAndar = '';
    }

    // Fotos que a pessoa deixou na tela
    $midiasMantidas = isset($_POST['midias_existentes']) && is_array($_POST['midias_existentes'])
        ? array_filter(array_map('basename', $_POST['midias_existentes']))
        : [];

    // Upload das fotos e vídeos: só aceita esses formatos
    $extensoesPermitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mov', 'avi', 'webm'];
    $nomesMidia = [];
    $diretorio = __DIR__ . '/../../assets/uploads/';

    if (isset($_FILES['midia']) && is_array($_FILES['midia']['name'])) {
        foreach ($_FILES['midia']['name'] as $posicao => $nomeOriginal) {
            if ($_FILES['midia']['error'][$posicao] !== UPLOAD_ERR_OK || $nomeOriginal === '') {
                continue;
            }
            $extensao = strtolower(pathinfo($nomeOriginal, PATHINFO_EXTENSION));
            if (!in_array($extensao, $extensoesPermitidas, true)) {
                $erro = "Tipo de arquivo não permitido. Envie apenas imagens ou vídeos.";
                break;
            }
            // Troca caracteres estranhos do nome e coloca a hora na frente, pra nunca repetir nome
            $nomeSeguro = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', basename($nomeOriginal));
            $nomeSalvo = time() . "_" . $posicao . "_" . $nomeSeguro;
            if (move_uploaded_file($_FILES['midia']['tmp_name'][$posicao], $diretorio . $nomeSalvo)) {
                $nomesMidia[] = $nomeSalvo;
            }
        }
    }

    // Tudo certo: atualiza no banco
    if ($erro === "") {
        $todasMidias = array_merge($midiasMantidas, $nomesMidia);
        $midiaFinalEscaped = mysqli_real_escape_string($conexao, implode(',', $todasMidias));
        $novaMidiaSql = $midiaFinalEscaped === '' ? "`midia` = NULL," : "`midia` = '$midiaFinalEscaped',";

        $capacidadePrimeiroAndarSql = $capacidadePrimeiroAndar === '' ? "NULL" : "'$capacidadePrimeiroAndar'";
        $capacidadeSegundoAndarSql = $capacidadeSegundoAndar === '' ? "NULL" : "'$capacidadeSegundoAndar'";
        $tipoLeitoSql = $tipoLeito === '' ? "NULL" : "'$tipoLeito'";
        $leitoPrimeiroAndarSql = $leitoPrimeiroAndar === '' ? "NULL" : "'$leitoPrimeiroAndar'";
        $leitoSegundoAndarSql = $leitoSegundoAndar === '' ? "NULL" : "'$leitoSegundoAndar'";

        $sql = "UPDATE `tbVeiculo` SET
            `tipoVeiculo` = '$tipoVeiculo',
            `nomeIdentificacao` = '$nomeIdentificacao',
            `numeracao` = '$numeracao',
            `capacidadeTotal` = '$capacidadeTotal',
            `capacidadePrimeiroAndar` = $capacidadePrimeiroAndarSql,
            `capacidadeSegundoAndar` = $capacidadeSegundoAndarSql,
            $novaMidiaSql
            `descricao` = '$descricao',
            `tags` = '$tags',
            `ano` = '$ano',
            `placa` = '$placa',
            `tipoLeito` = $tipoLeitoSql,
            `leitoPrimeiroAndar` = $leitoPrimeiroAndarSql,
            `leitoSegundoAndar` = $leitoSegundoAndarSql,
            `status` = '$status'
        WHERE `idVeiculo` = '$id'";

        try {
            mysqli_query($conexao, $sql);
            $sucesso = true;
        } catch (mysqli_sql_exception $excecao) {
            if (str_contains($excecao->getMessage(), 'Duplicate entry')) {
                $erro = "Já existe outro veículo cadastrado com essa placa.";
            } else {
                $erro = "Erro ao alterar: " . $excecao->getMessage();
            }
        }
    }
}

// Busca o veículo pra preencher o formulário
$idBusca = mysqli_real_escape_string($conexao, $id);

$sql = "SELECT * FROM tbVeiculo WHERE idVeiculo = '$idBusca'";
$resultado = mysqli_query($conexao, $sql);
$veiculo = mysqli_fetch_array($resultado) ?: [];

// Se deu erro, mostra o que a pessoa tinha digitado
if ($erro !== "") {
    $veiculo = array_merge($veiculo, $_POST);
}

// É de 2 andares? Ao salvar, vale o que foi marcado. Ao abrir, olha se tem dados por andar
$doisAndares = isset($_POST['salvar'])
    ? isset($_POST['doisAndares'])
    : (!empty($veiculo['capacidadePrimeiroAndar']) || !empty($veiculo['capacidadeSegundoAndar']) || !empty($veiculo['leitoPrimeiroAndar']) || !empty($veiculo['leitoSegundoAndar']));

// Fotos que já estão salvas, pra mostrar na tela
$midiasIniciais = !empty($veiculo['midia'])
    ? array_values(array_filter(explode(',', $veiculo['midia'])))
    : [];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<title>Alterar veículo</title>
<?php include(__DIR__ . '/../../includes/head.php'); ?>

<body class="d-flex flex-nowrap" style="background-color: #f1f1f1">
    <script src="/ValdirTur/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <!-- Menu lateral do painel -->
    <?php include(__DIR__ . '/../../includes/sidebar-admin.php'); ?>

    <main class="w-100 p-4" style="overflow-y: auto;">
        <section class="container py-5">
            <form method="POST" enctype="multipart/form-data">
                <button type="button" class="botao-voltar" onclick="window.location.href='../listas/veiculos.php'">
                    <i class="bi bi-bus-front-fill fs-4"></i>
                </button>
                <i class="bi bi-arrow-right-short"></i>
                <label class="pb-2"><strong>Alterar veículo</strong></label>

                <?php if ($sucesso): ?>
                    <div class="alert alert-success">Edição feita com sucesso!</div>
                <?php endif; ?>

                <?php if ($erro !== ""): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
                <?php endif; ?>

                <!-- Id escondido pra saber qual veículo salvar -->
                <input type="hidden" name="id" value="<?= htmlspecialchars($veiculo['idVeiculo'] ?? '') ?>">

                <div class="row">
                    <div class="col-lg-8 col-md-12">
                        <div class="card-principal">
                            <div class="card-principal-conteudo">
                                <label class="py-2">Nome de identificação</label>
                                <input class="form-control" type="text" name="nomeIdentificacao" value="<?= htmlspecialchars($veiculo['nomeIdentificacao'] ?? '') ?>" required>

                                <label class="py-2">Numeração</label>
                                <input class="form-control" type="text" name="numeracao" value="<?= htmlspecialchars($veiculo['numeracao'] ?? '') ?>" required>

                                <div class="mb-3">
                                    <label class="py-2">Descrição</label>
                                    <textarea class="form-control" name="descricao" id="descricao" rows="3"><?= htmlspecialchars($veiculo['descricao'] ?? '') ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="fileUpload" class="py-2">Conteúdo (Imagens ou Vídeos)</label>
                                    <input class="form-control" type="file" name="midia[]" id="fileUpload" accept="image/*,video/*" multiple>
                                    <div class="form-text">Adicione novos arquivos em etapas ou remova os existentes abaixo.</div>

                                    <div id="inputsMidiasExistentes"></div>

                                    <div id="listaArquivos" class="d-flex flex-wrap gap-2 mt-3"></div>
                                </div>
                            </div>
                        </div>

                        <div class="card-principal mt-4">
                            <div class="card-principal-conteudo">
                                <strong><label>Informações</label></strong>
                                <br>
                                <div class="row g-4 align-items-end">
                                    <div class="col-auto">
                                        <label class="d-block py-2">Tipo de Veículo</label>
                                        <select class="form-select" name="tipoVeiculo" required>
                                            <option value="" disabled>Selecione</option>
                                            <option value="Ônibus" <?= ($veiculo['tipoVeiculo'] ?? '') === 'Ônibus' ? 'selected' : '' ?>>Ônibus</option>
                                            <option value="Micro-ônibus" <?= ($veiculo['tipoVeiculo'] ?? '') === 'Micro-ônibus' ? 'selected' : '' ?>>Micro-ônibus</option>
                                            <option value="Van" <?= ($veiculo['tipoVeiculo'] ?? '') === 'Van' ? 'selected' : '' ?>>Van</option>
                                            <option value="Carro" <?= ($veiculo['tipoVeiculo'] ?? '') === 'Carro' ? 'selected' : '' ?>>Carro</option>
                                        </select>
                                    </div>

                                    <div class="col-auto">
                                        <label class="d-block py-2">Capacidade total</label>
                                        <input style="width: 100px;" class="form-control" type="number" name="capacidadeTotal" value="<?= htmlspecialchars($veiculo['capacidadeTotal'] ?? '') ?>" required>
                                    </div>

                                    <div class="col-auto <?= $doisAndares ? 'd-none' : '' ?>" id="blocoTipoLeito">
                                        <label class="d-block py-2">Tipo de leito</label>
                                        <select class="form-select" name="tipoLeito">
                                            <option value="" <?= empty($veiculo['tipoLeito']) ? 'selected' : '' ?>>Selecione</option>
                                            <option value="Convencional" <?= ($veiculo['tipoLeito'] ?? '') === 'Convencional' ? 'selected' : '' ?>>Convencional</option>
                                            <option value="Semi-leito" <?= strcasecmp($veiculo['tipoLeito'] ?? '', 'Semi-leito') === 0 ? 'selected' : '' ?>>Semi-leito</option>
                                            <option value="Leito" <?= ($veiculo['tipoLeito'] ?? '') === 'Leito' ? 'selected' : '' ?>>Leito</option>
                                            <option value="Leito Cama" <?= ($veiculo['tipoLeito'] ?? '') === 'Leito Cama' ? 'selected' : '' ?>>Leito Cama</option>
                                        </select>
                                    </div>

                                    <div class="col-auto">
                                        <label class="d-block py-2">Ano</label>
                                        <input style="width: 100px;" class="form-control" type="number" name="ano" value="<?= htmlspecialchars($veiculo['ano'] ?? '') ?>" required>
                                    </div>

                                    <div class="col-auto">
                                        <label class="d-block py-2">Placa</label>
                                        <input style="width: 100px;" class="form-control" type="text" name="placa" value="<?= htmlspecialchars($veiculo['placa'] ?? '') ?>" maxlength="7" required>
                                    </div>
                                </div>

                                <hr class="my-4">

                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="doisAndares" id="doisAndares" <?= $doisAndares ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="doisAndares">Veículo de 2 andares</label>
                                </div>
                                <small class="text-muted">Nesse caso, o tipo de leito é definido por andar</small>

                                <div class="row g-3 mt-1 <?= $doisAndares ? '' : 'd-none' ?>" id="blocoAndares">
                                    <div class="col-md-6 border-end">
                                        <small class="text-muted">1º Andar</small>
                                        <div class="d-flex gap-2 mt-2">
                                            <input style="width: 100px;" class="form-control" type="number" name="capacidadePrimeiroAndar" value="<?= htmlspecialchars($veiculo['capacidadePrimeiroAndar'] ?? '') ?>" placeholder="Cap.">
                                            <select class="form-select" name="leitoPrimeiroAndar">
                                                <option value="" <?= empty($veiculo['leitoPrimeiroAndar']) ? 'selected' : '' ?>>Leito 1º andar</option>
                                                <option value="Convencional" <?= ($veiculo['leitoPrimeiroAndar'] ?? '') === 'Convencional' ? 'selected' : '' ?>>Convencional</option>
                                                <option value="Semi-leito" <?= strcasecmp($veiculo['leitoPrimeiroAndar'] ?? '', 'Semi-leito') === 0 ? 'selected' : '' ?>>Semi-leito</option>
                                                <option value="Leito" <?= ($veiculo['leitoPrimeiroAndar'] ?? '') === 'Leito' ? 'selected' : '' ?>>Leito</option>
                                                <option value="Leito Cama" <?= ($veiculo['leitoPrimeiroAndar'] ?? '') === 'Leito Cama' ? 'selected' : '' ?>>Leito Cama</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <small class="text-muted">2º Andar</small>
                                        <div class="d-flex gap-2 mt-2">
                                            <input style="width: 100px;" class="form-control" type="number" name="capacidadeSegundoAndar" value="<?= htmlspecialchars($veiculo['capacidadeSegundoAndar'] ?? '') ?>" placeholder="Cap.">
                                            <select class="form-select" name="leitoSegundoAndar">
                                                <option value="" <?= empty($veiculo['leitoSegundoAndar']) ? 'selected' : '' ?>>Leito 2º andar</option>
                                                <option value="Convencional" <?= ($veiculo['leitoSegundoAndar'] ?? '') === 'Convencional' ? 'selected' : '' ?>>Convencional</option>
                                                <option value="Semi-leito" <?= strcasecmp($veiculo['leitoSegundoAndar'] ?? '', 'Semi-leito') === 0 ? 'selected' : '' ?>>Semi-leito</option>
                                                <option value="Leito" <?= ($veiculo['leitoSegundoAndar'] ?? '') === 'Leito' ? 'selected' : '' ?>>Leito</option>
                                                <option value="Leito Cama" <?= ($veiculo['leitoSegundoAndar'] ?? '') === 'Leito Cama' ? 'selected' : '' ?>>Leito Cama</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-12">
                        <div class="card-principal sticky-top">
                            <div class="card-principal-conteudo">
                                <strong><label>Status</label></strong>
                                <select class="form-select" name="status" required>
                                    <option value="Ativo" <?= ($veiculo['status'] ?? '') === 'Ativo' ? 'selected' : '' ?>>Ativo</option>
                                    <option value="Inativo" <?= ($veiculo['status'] ?? '') === 'Inativo' ? 'selected' : '' ?>>Inativo</option>
                                </select>

                                <div class="mb-3">
                                    <label class="form-label pt-2">Tags</label>
                                    <div class="tag-container form-control d-flex flex-wrap align-items-center" id="tagContainer">
                                        <input type="text" id="tagInput" placeholder="Adicionar tags" class="border-0 flex-grow-1" style="outline: none; min-width: 120px; background: transparent; color: black;">
                                    </div>
                                    <input type="hidden" name="tags" id="tagsHidden" value="<?= htmlspecialchars($veiculo['tags'] ?? '') ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <button style="background-color: #0b5ed7; color: white;" class="btn me-md-2" name="salvar" type="submit">Salvar</button>
                </div>
            </form>
        </section>

        <script>
            // Fotos e vídeos: mostra as que já estavam salvas e as novas escolhidas
            const fileUpload = document.getElementById('fileUpload');
            const listaArquivos = document.getElementById('listaArquivos');
            const inputsMidiasExistentes = document.getElementById('inputsMidiasExistentes');
            const caminhoUploads = '/ValdirTur/assets/uploads/';
            const extensoesVideo = ['mp4', 'mov', 'avi', 'webm'];

            // As que já estavam salvas vêm do PHP
            let midiasSalvas = <?= json_encode($midiasIniciais, JSON_UNESCAPED_UNICODE) ?>;
            let arquivosNovos = [];

            fileUpload.addEventListener('change', function () {
                for (const novoArquivo of this.files) {
                    // Não deixa o mesmo arquivo entrar duas vezes
                    const jaExiste = arquivosNovos.some(
                        arquivoExistente => arquivoExistente.name === novoArquivo.name && arquivoExistente.size === novoArquivo.size
                    );
                    if (!jaExiste) {
                        arquivosNovos.push(novoArquivo);
                    }
                }
                renderizarTudo();
            });

            // Tira uma foto que já estava salva (ela é apagada quando salvar)
            function removerMidiaSalva(posicao) {
                midiasSalvas.splice(posicao, 1);
                renderizarTudo();
            }

            // Tira uma foto nova da lista
            function removerArquivoNovo(posicao) {
                arquivosNovos.splice(posicao, 1);
                renderizarTudo();
            }

            // Monta o quadradinho de prévia com o botão X
            function criarCardMidia({ caminhoImagem, ehVideo, nomeTexto, aoRemover }) {
                const card = document.createElement('div');
                card.className = 'border rounded p-2 bg-white position-relative d-flex flex-column align-items-center';
                card.style.width = '120px';

                const botaoRemover = document.createElement('button');
                botaoRemover.type = 'button';
                botaoRemover.className = 'btn btn-danger btn-sm position-absolute top-0 end-0 m-1 py-0 px-1';
                botaoRemover.innerHTML = '&times;';
                botaoRemover.onclick = aoRemover;
                card.appendChild(botaoRemover);

                if (ehVideo) {
                    const icone = document.createElement('div');
                    icone.className = 'd-flex align-items-center justify-content-center bg-light rounded mb-1';
                    icone.style.width = '100px';
                    icone.style.height = '70px';
                    icone.innerHTML = '<i class="bi bi-film fs-2 text-secondary"></i>';
                    card.appendChild(icone);
                } else {
                    const imagem = document.createElement('img');
                    imagem.src = caminhoImagem;
                    imagem.style.width = '100px';
                    imagem.style.height = '70px';
                    imagem.style.objectFit = 'cover';
                    imagem.className = 'rounded mb-1';
                    card.appendChild(imagem);
                }

                const nome = document.createElement('small');
                nome.className = 'text-truncate w-100 text-center';
                nome.title = nomeTexto;
                nome.textContent = nomeTexto;
                card.appendChild(nome);

                return card;
            }

            // Atualiza o campo de upload, os campos escondidos das fotos mantidas e as prévias
            function renderizarTudo() {
                const dataTransfer = new DataTransfer();
                arquivosNovos.forEach(arquivo => dataTransfer.items.add(arquivo));
                fileUpload.files = dataTransfer.files;

                inputsMidiasExistentes.innerHTML = '';
                midiasSalvas.forEach(nomeArquivo => {
                    const campoOculto = document.createElement('input');
                    campoOculto.type = 'hidden';
                    campoOculto.name = 'midias_existentes[]';
                    campoOculto.value = nomeArquivo;
                    inputsMidiasExistentes.appendChild(campoOculto);
                });

                listaArquivos.innerHTML = '';

                midiasSalvas.forEach((nomeArquivo, posicao) => {
                    const extensao = nomeArquivo.split('.').pop().toLowerCase();
                    const ehVideo = extensoesVideo.includes(extensao);
                    const card = criarCardMidia({
                        caminhoImagem: caminhoUploads + nomeArquivo,
                        ehVideo: ehVideo,
                        nomeTexto: nomeArquivo,
                        aoRemover: () => removerMidiaSalva(posicao)
                    });
                    listaArquivos.appendChild(card);
                });

                arquivosNovos.forEach((arquivo, posicao) => {
                    const ehVideo = arquivo.type.startsWith('video/');
                    const card = criarCardMidia({
                        caminhoImagem: ehVideo ? '' : URL.createObjectURL(arquivo),
                        ehVideo: ehVideo,
                        nomeTexto: arquivo.name,
                        aoRemover: () => removerArquivoNovo(posicao)
                    });
                    listaArquivos.appendChild(card);
                });
            }

            renderizarTudo();
        </script>

        <script>
            // Troca entre os campos de 1 andar e de 2 andares.
            // Os campos escondidos ficam desativados pra não irem no formulário.
            const checkAndares = document.getElementById('doisAndares');
            const blocoTipoLeito = document.getElementById('blocoTipoLeito');
            const blocoAndares = document.getElementById('blocoAndares');

            function alternarAndares() {
                const temDoisAndares = checkAndares.checked;
                blocoTipoLeito.classList.toggle('d-none', temDoisAndares);
                blocoAndares.classList.toggle('d-none', !temDoisAndares);
                blocoTipoLeito.querySelectorAll('input, select').forEach(campo => campo.disabled = temDoisAndares);
                blocoAndares.querySelectorAll('input, select').forEach(campo => campo.disabled = !temDoisAndares);
            }

            checkAndares.addEventListener('change', alternarAndares);
            alternarAndares();
        </script>

        <!-- Tags e nome do arquivo no upload -->
        <script src="/ValdirTur/assets/js/script.js"></script>
        <!-- Avisa se tentar sair da página sem salvar -->
        <script src="/ValdirTur/assets/js/protecao-form.js"></script>
    </main>
</body>
</html>
