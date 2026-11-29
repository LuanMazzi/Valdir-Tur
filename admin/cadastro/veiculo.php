<?php
session_start();

// Cadastro de veículo da frota

// Se não estiver logado, volta pro login
if (!isset($_SESSION['admin'])) {
    header('Location: /ValdirTur/login.php');
    exit;
}

require_once(__DIR__ . '/../../config/config.php');
require_once(__DIR__ . '/../../config/conexao.php');

// Devolve o que foi digitado no campo, pra não perder tudo se der erro
function valor($campo)
{
    return htmlspecialchars($_POST[$campo] ?? '');
}

// Deixa a opção escolhida marcada no select
function selecionado($campo, $opcao)
{
    return ($_POST[$campo] ?? '') === $opcao ? 'selected' : '';
}

$erro = "";
$mensagem = "";
// Ônibus de 2 andares tem capacidade e leito separados por andar
$doisAndares = isset($_POST['doisAndares']);
if (isset($_GET['sucesso'])) {
    $mensagem = "<div class='alert alert-success'>Veículo cadastrado com sucesso!</div>";
}

// Quando clica em Salvar: pega os dados do formulário
if (isset($_POST['salvar'])) {
    $tipoVeiculo             = mysqli_real_escape_string($conexao, $_POST['tipoVeiculo']);
    $nomeIdentificacao       = mysqli_real_escape_string($conexao, $_POST['nomeIdentificacao']);
    $numeracao               = mysqli_real_escape_string($conexao, $_POST['numeracao']);
    $capacidadeTotal         = mysqli_real_escape_string($conexao, $_POST['capacidadeTotal']);
    $capacidadePrimeiroAndar = mysqli_real_escape_string($conexao, $_POST['capacidadePrimeiroAndar'] ?? '');
    $capacidadeSegundoAndar  = mysqli_real_escape_string($conexao, $_POST['capacidadeSegundoAndar'] ?? '');
    $descricao               = mysqli_real_escape_string($conexao, $_POST['descricao']);
    $tags                    = mysqli_real_escape_string($conexao, $_POST['tags']);
    $ano                     = mysqli_real_escape_string($conexao, $_POST['ano']);
    $placa                   = mysqli_real_escape_string($conexao, strtoupper($_POST['placa']));
    $tipoLeito               = mysqli_real_escape_string($conexao, $_POST['tipoLeito'] ?? '');
    $leitoPrimeiroAndar      = mysqli_real_escape_string($conexao, $_POST['leitoPrimeiroAndar'] ?? '');
    $leitoSegundoAndar       = mysqli_real_escape_string($conexao, $_POST['leitoSegundoAndar'] ?? '');
    $status                  = mysqli_real_escape_string($conexao, $_POST['status']);

    // Limpa os campos que não fazem sentido pro tipo de veículo
    if ($doisAndares) {
        $tipoLeito = '';
    } else {
        $capacidadePrimeiroAndar = $capacidadeSegundoAndar = $leitoPrimeiroAndar = $leitoSegundoAndar = '';
    }

    // Upload das fotos e vídeos: só aceita esses formatos
    $extensoesPermitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mov', 'avi', 'webm'];
    $nomesMidia = [];
    $diretorio  = __DIR__ . '/../../assets/uploads/';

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
            $nomeSalvo  = time() . "_" . $posicao . "_" . $nomeSeguro;
            move_uploaded_file($_FILES['midia']['tmp_name'][$posicao], $diretorio . $nomeSalvo);
            $nomesMidia[] = $nomeSalvo;
        }
    }

    $nomeMidia = $nomesMidia ? implode(',', $nomesMidia) : null;

    // Campos vazios vão como NULL no banco
    if ($erro === "") {
        $capacidadePrimeiroAndar = $capacidadePrimeiroAndar === '' ? "NULL" : "'$capacidadePrimeiroAndar'";
        $capacidadeSegundoAndar  = $capacidadeSegundoAndar === '' ? "NULL" : "'$capacidadeSegundoAndar'";
        $tipoLeito               = $tipoLeito === '' ? "NULL" : "'$tipoLeito'";
        $leitoPrimeiroAndar      = $leitoPrimeiroAndar === '' ? "NULL" : "'$leitoPrimeiroAndar'";
        $leitoSegundoAndar       = $leitoSegundoAndar === '' ? "NULL" : "'$leitoSegundoAndar'";
        $nomeMidia               = $nomeMidia === null ? "NULL" : "'$nomeMidia'";

        // Comando que grava o veículo
        $sql = "INSERT INTO `tbVeiculo` (
            `tipoVeiculo`, `nomeIdentificacao`, `numeracao`, `capacidadeTotal`,
            `capacidadePrimeiroAndar`, `capacidadeSegundoAndar`, `midia`, `descricao`,
            `tags`, `ano`, `placa`, `tipoLeito`, `leitoPrimeiroAndar`, `leitoSegundoAndar`, `status`
        ) VALUES (
            '$tipoVeiculo', '$nomeIdentificacao', '$numeracao', '$capacidadeTotal',
            $capacidadePrimeiroAndar, $capacidadeSegundoAndar, $nomeMidia, '$descricao',
            '$tags', '$ano', '$placa', $tipoLeito, $leitoPrimeiroAndar, $leitoSegundoAndar, '$status'
        )";

        // Se a placa já existir, o banco avisa (Duplicate entry)
        try {
            mysqli_query($conexao, $sql);

            header('Location: veiculo.php?sucesso=1');
            exit;
        } catch (mysqli_sql_exception $excecao) {
            if (str_contains($excecao->getMessage(), 'Duplicate entry')) {
                $erro = "Já existe um veículo cadastrado com essa placa.";
            } else {
                $erro = "Erro ao cadastrar: " . $excecao->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<title>Cadastro de veículo</title>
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
                <label class="pb-2"><strong>Adicionar veículo</strong></label>

                <?= $mensagem ?>
                <?php if ($erro !== ""): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-lg-8 col-md-12">
                        <div class="card-principal">
                            <div class="card-principal-conteudo">
                                <label class="py-2">Nome de identificação</label>
                                <input class="form-control" type="text" name="nomeIdentificacao" value="<?= valor('nomeIdentificacao') ?>"
                                    placeholder="Nome de identificação" required>

                                <label class="py-2">Numeração</label>
                                <input class="form-control" type="text" name="numeracao" value="<?= valor('numeracao') ?>" placeholder="Numeração do veículo" required>

                                <div class="mb-3">
                                    <label class="py-2">Descrição</label>
                                    <textarea class="form-control" name="descricao" id="descricao" placeholder="Descrição de Veículo..." rows="3"><?= valor('descricao') ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="fileUpload" class="py-2">Conteúdo (Imagens ou Vídeos)</label>
                                    <input class="form-control" type="file" name="midia[]" id="fileUpload" accept="image/*,video/*" multiple>
                                    <div class="form-text">Você pode selecionar arquivos em etapas; eles serão acumulados abaixo.</div>

                                    <div id="listaArquivos" class="d-flex flex-wrap gap-2 mt-3"></div>
                                </div>
                            </div>
                        </div>

                        <div class="card-principal mt-4">
                            <div class="card-principal-conteudo">
                                <strong><label>Informações</label></strong> <br>

                                <div class="row g-4 align-items-end">
                                    <div class="col-auto">
                                        <label class="d-block py-2">Tipo de Veículo</label>
                                        <select class="form-select" name="tipoVeiculo" required>
                                            <option value="" selected disabled>Selecione</option>
                                            <option value="Ônibus" <?= selecionado('tipoVeiculo', 'Ônibus') ?>>Ônibus</option>
                                            <option value="Micro-ônibus" <?= selecionado('tipoVeiculo', 'Micro-ônibus') ?>>Micro-ônibus</option>
                                            <option value="Van" <?= selecionado('tipoVeiculo', 'Van') ?>>Van</option>
                                            <option value="Carro" <?= selecionado('tipoVeiculo', 'Carro') ?>>Carro</option>
                                        </select>
                                    </div>

                                    <div class="col-auto">
                                        <label class="d-block py-2">Capacidade total</label>
                                        <input style="width: 100px;" placeholder="Cap." class="form-control" type="number"
                                            name="capacidadeTotal" value="<?= valor('capacidadeTotal') ?>" required>
                                    </div>

                                    <!-- Tipo de leito (só pra veículo de 1 andar) -->
                                    <div class="col-auto <?= $doisAndares ? 'd-none' : '' ?>" id="blocoTipoLeito">
                                        <label class="d-block py-2">Tipo de leito</label>
                                        <select class="form-select" name="tipoLeito">
                                            <option value="" selected disabled>Selecione</option>
                                            <option value="Convencional" <?= selecionado('tipoLeito', 'Convencional') ?>>Convencional</option>
                                            <option value="Semi-leito" <?= selecionado('tipoLeito', 'Semi-leito') ?>>Semi-leito</option>
                                            <option value="Leito" <?= selecionado('tipoLeito', 'Leito') ?>>Leito</option>
                                            <option value="Leito Cama" <?= selecionado('tipoLeito', 'Leito Cama') ?>>Leito Cama</option>
                                        </select>
                                    </div>

                                    <div class="col-auto">
                                        <label class="d-block py-2">Ano</label>
                                        <input style="width: 100px;" class="form-control" type="number" name="ano" value="<?= valor('ano') ?>"
                                            placeholder="2020" required>
                                    </div>

                                    <div class="col-auto">
                                        <label class="d-block py-2">Placa</label>
                                        <input style="width: 100px;" class="form-control" type="text" name="placa" value="<?= valor('placa') ?>"
                                            placeholder="ABC1D23" maxlength="7" required>
                                    </div>
                                </div>

                                <hr class="my-4">

                                <div class="form-check">
                                    <!-- Marcou 2 andares: aparecem os campos de cada andar -->
                                    <input class="form-check-input" type="checkbox" name="doisAndares" id="doisAndares"
                                        <?= $doisAndares ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="doisAndares">Veículo de 2 andares</label>
                                </div>
                                <div class="row g-3 mt-1 <?= $doisAndares ? '' : 'd-none' ?>" id="blocoAndares">
                                    <div class="col-md-6 border-end">
                                        <small class="text-muted">1º Andar</small>
                                        <div class="d-flex gap-2 mt-2">
                                            <input style="width: 100px;" class="form-control" type="number"
                                                name="capacidadePrimeiroAndar" value="<?= valor('capacidadePrimeiroAndar') ?>" placeholder="Cap.">
                                            <select class="form-select" name="leitoPrimeiroAndar">
                                                <option value="" selected disabled>Leito 1º andar</option>
                                                <option value="Convencional" <?= selecionado('leitoPrimeiroAndar', 'Convencional') ?>>Convencional</option>
                                                <option value="Semi-leito" <?= selecionado('leitoPrimeiroAndar', 'Semi-leito') ?>>Semi-leito</option>
                                                <option value="Leito" <?= selecionado('leitoPrimeiroAndar', 'Leito') ?>>Leito</option>
                                                <option value="Leito Cama" <?= selecionado('leitoPrimeiroAndar', 'Leito Cama') ?>>Leito Cama</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <small class="text-muted">2º Andar</small>
                                        <div class="d-flex gap-2 mt-2">
                                            <input style="width: 100px;" class="form-control" type="number"
                                                name="capacidadeSegundoAndar" value="<?= valor('capacidadeSegundoAndar') ?>" placeholder="Cap.">
                                            <select class="form-select" name="leitoSegundoAndar">
                                                <option value="" selected disabled>Leito 2º andar</option>
                                                <option value="Convencional" <?= selecionado('leitoSegundoAndar', 'Convencional') ?>>Convencional</option>
                                                <option value="Semi-leito" <?= selecionado('leitoSegundoAndar', 'Semi-leito') ?>>Semi-leito</option>
                                                <option value="Leito" <?= selecionado('leitoSegundoAndar', 'Leito') ?>>Leito</option>
                                                <option value="Leito Cama" <?= selecionado('leitoSegundoAndar', 'Leito Cama') ?>>Leito Cama</option>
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
                                    <option value="Ativo" <?= selecionado('status', 'Ativo') ?>>Ativo</option>
                                    <option value="Inativo" <?= selecionado('status', 'Inativo') ?>>Inativo</option>
                                </select>

                                <div class="mb-3">
                                    <label class="form-label pt-2">Tags</label>
                                    <div class="tag-container form-control d-flex flex-wrap align-items-center"
                                        <!-- Tags (o funcionamento está no script.js) -->
                                        id="tagContainer">
                                        <input type="text" id="tagInput" placeholder="Adicionar tags"
                                            class="border-0 flex-grow-1" style="outline: none; min-width: 120px; background: transparent; color: black;">
                                    </div>
                                    <input type="hidden" name="tags" id="tagsHidden" value="<?= valor('tags') ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <button style="background-color: #0b5ed7; color: white;" class="btn me-md-2" name="salvar"
                        type="submit">Salvar</button>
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
