<?php
session_start();

// Cadastro de cliente (pessoa física ou empresa)

// Se não estiver logado, volta pro login
if (!isset($_SESSION['admin'])) {
    header('Location: /ValdirTur/login.php');
    exit;
}

// Configurações, banco e as funções de validação
require_once(__DIR__ . '/../../config/config.php');
require_once(__DIR__ . '/../../config/conexao.php');
require_once(__DIR__ . '/../../includes/validar-cpf.php');
require_once(__DIR__ . '/../../includes/validar-contato.php');
require_once(__DIR__ . '/../../includes/validar-cnpj.php');

// Devolve o que foi digitado no campo, pra não perder tudo se der erro
function valor($campo)
{
    return htmlspecialchars($_POST[$campo] ?? '');
}

// Mensagem que aparece em cima do formulário
$mensagem = "";
if (isset($_GET['sucesso'])) {
    $mensagem = "<div class='alert alert-success'>Cliente cadastrado com sucesso!</div>";
}

// Quando clica em Salvar: pega os dados do formulário
if (isset($_POST["salvar"])) {
    $tipoCliente     = mysqli_real_escape_string($conexao, $_POST['tipoCliente'] ?? '');
    $nome            = mysqli_real_escape_string($conexao, $_POST['nome'] ?? '');
    $sobrenome       = mysqli_real_escape_string($conexao, $_POST['sobrenome'] ?? '');
    $dataNascimento  = mysqli_real_escape_string($conexao, $_POST['dataNascimento'] ?? '');
    $email           = mysqli_real_escape_string($conexao, $_POST['email'] ?? '');
    $telefone        = mysqli_real_escape_string($conexao, $_POST['telefone'] ?? '');
    $CPF             = mysqli_real_escape_string($conexao, $_POST['CPF'] ?? '');
    $RG              = mysqli_real_escape_string($conexao, $_POST['RG'] ?? '');
    $cidade          = mysqli_real_escape_string($conexao, $_POST['cidade'] ?? '');
    $UF              = mysqli_real_escape_string($conexao, $_POST['UF'] ?? '');
    $CEP             = mysqli_real_escape_string($conexao, $_POST['CEP'] ?? '');
    $logradouro      = mysqli_real_escape_string($conexao, $_POST['logradouro'] ?? '');
    $bairro          = mysqli_real_escape_string($conexao, $_POST['bairro'] ?? '');
    $numero          = mysqli_real_escape_string($conexao, $_POST['numero'] ?? '');
    $razaoSocial     = mysqli_real_escape_string($conexao, $_POST['razaoSocial'] ?? '');
    $nomeFantasia    = mysqli_real_escape_string($conexao, $_POST['nomeFantasia'] ?? '');
    $nomeResponsavel = mysqli_real_escape_string($conexao, $_POST['nomeResponsavel'] ?? '');
    $CNPJ            = mysqli_real_escape_string($conexao, strtoupper($_POST['CNPJ'] ?? ''));
    $status          = mysqli_real_escape_string($conexao, $_POST['status'] ?? '');

    // Documento vazio vai como NULL no banco
    $CPFSql  = $CPF === '' ? 'NULL' : "'$CPF'";
    $RGSql   = $RG === '' ? 'NULL' : "'$RG'";
    $CNPJSql = $CNPJ === '' ? 'NULL' : "'$CNPJ'";

    // Comando que grava no banco
    $sql = "INSERT INTO `tbcliente` (
        `tipoCliente`, `nome`, `sobrenome`, `dataNascimento`, `email`, `telefone`,
        `CPF`, `RG`, `cidade`, `UF`, `CEP`, `logradouro`, `bairro`, `numero`,
        `razaoSocial`, `nomeFantasia`, `nomeResponsavel`, `CNPJ`, `status`
    ) VALUES (
        '$tipoCliente', '$nome', '$sobrenome', '$dataNascimento', '$email', '$telefone',
        $CPFSql, $RGSql, '$cidade', '$UF', '$CEP', '$logradouro', '$bairro', '$numero',
        '$razaoSocial', '$nomeFantasia', '$nomeResponsavel', $CNPJSql, '$status'
    )";

    // Validações antes de gravar (RG, telefone, CEP, CPF e CNPJ)
    if (($_POST['RG'] ?? '') !== '' && !validarRG($_POST['RG'])) {
        $mensagem = "<div class='alert alert-danger'>RG inválido. Digite só números (o último pode ser X), de 5 a 14 caracteres.</div>";
    } elseif (($_POST['telefone'] ?? '') !== '' && !validarTelefone($_POST['telefone'])) {
        $mensagem = "<div class='alert alert-danger'>Telefone inválido. Digite apenas o DDD e o número.</div>";
    } elseif (!validarCEP($_POST['CEP'] ?? '')) {
        $mensagem = "<div class='alert alert-danger'>CEP inválido. Digite os 8 números do CEP, sem traço.</div>";
    } elseif ($CPF !== '' && !validarCPF($_POST['CPF'])) {
        $mensagem = "<div class='alert alert-danger'>CPF inválido.</div>";
    } elseif ($CNPJ !== '' && !validarCNPJ($CNPJ)) {
        $mensagem = "<div class='alert alert-danger'>CNPJ inválido.</div>";
    } else {
        // Tudo certo: grava. Se o documento já existir, o banco avisa (Duplicate entry)
        try {
            mysqli_query($conexao, $sql);

            header('Location: cliente.php?sucesso=1');
            exit;
        } catch (mysqli_sql_exception $excecao) {
            if (str_contains($excecao->getMessage(), 'Duplicate entry')) {
                $mensagem = "<div class='alert alert-danger'>Já existe um cliente cadastrado com esse CPF, RG ou CNPJ.</div>";
            } else {
                $mensagem = "<div class='alert alert-danger'>Erro ao inserir: " . htmlspecialchars($excecao->getMessage()) . "</div>";
            }
        }
    }
}

// Estados pro select de UF
$ufs = ['AC', 'AL', 'AM', 'AP', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MG', 'MS', 'MT', 'PA', 'PB', 'PE', 'PI', 'PR', 'RJ', 'RN', 'RO', 'RR', 'RS', 'SC', 'SE', 'SP', 'TO'];
// PF ou PJ (começa como pessoa física)
$tipoSelecionado = $_POST['tipoCliente'] ?? 'PF';
?>

<!DOCTYPE html>
<html lang="pt-BR">
<title>Cadastro de cliente</title>
<?php include(__DIR__ . '/../../includes/head.php'); ?>

<body class="d-flex flex-nowrap" style="background-color: #f1f1f1">
    <script src="/ValdirTur/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <!-- Menu lateral do painel -->
    <?php include(__DIR__ . '/../../includes/sidebar-admin.php'); ?>

    <main class="w-100 p-4" style="overflow-y: auto;">
        <section class="container py-5">
            <form method="POST">
                <button type="button" class="botao-voltar" onclick="window.location.href='../listas/clientes.php'">
                    <i class="bi bi-person-fill fs-4"></i>
                </button>
                <i class="bi bi-arrow-right-short"></i>
                <label class="pb-2"><strong>Adicionar cliente</strong></label>

                <?= $mensagem ?>

                <div class="row">
                    <div class="col-lg-8 col-md-12">
                        <!-- Dados principais -->
                        <div class="card-principal">
                            <div class="card-principal-conteudo">
                                <div class="col-auto mb-3">
                                    <strong> <label class="d-block py-2">Tipo de Cliente</label> </strong>
                                    <select class="form-select" name="tipoCliente" id="selectTipo">
                                        <option value="PF" <?= $tipoSelecionado === 'PF' ? 'selected' : '' ?>>Pessoa Física (CPF)</option>
                                        <option value="PJ" <?= $tipoSelecionado === 'PJ' ? 'selected' : '' ?>>Pessoa Jurídica (CNPJ)</option>
                                    </select>
                                </div>

                                <label class="py-2">Nome</label>
                                <input class="form-control" type="text" name="nome" placeholder="Nome" value="<?= valor('nome') ?>">

                                <label class="py-2">Sobrenome</label>
                                <input class="form-control" type="text" name="sobrenome" placeholder="Sobrenome" value="<?= valor('sobrenome') ?>">

                                <label class="py-2">Data de nascimento</label>
                                <input type="date" class="form-control" id="dataNascimento" name="dataNascimento" value="<?= valor('dataNascimento') ?>">

                                <label class="py-2">CPF</label>
                                <input class="form-control" type="text" name="CPF" placeholder="CPF" maxlength="11" value="<?= valor('CPF') ?>">
                                <small class="text-muted">Escreva sem pontos e traços</small>

                                <?php $semRG = isset($_POST['semRG']); ?>
                                <label class="d-block py-2">RG</label>
                                <input class="form-control" type="text" name="RG" id="campoRG" placeholder="RG" oninput="this.value = this.value.replace(/[^0-9Xx]/g, '').toUpperCase()" maxlength="14" inputmode="text"
                                    value="<?= valor('RG') ?>" <?= $semRG ? 'disabled' : '' ?>>
                                <div class="form-check mt-1">
                                    <!-- Marcando "não usa RG", o campo de RG fica desativado -->
                                    <input class="form-check-input" type="checkbox" name="semRG" id="semRG"
                                        <?= $semRG ? 'checked' : '' ?>
                                        onchange="const campoRG = document.getElementById('campoRG'); campoRG.disabled = this.checked; if (this.checked) campoRG.value = '';">
                                    <label class="form-check-label" for="semRG">Não usa RG</label>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <label class="form-label pt-2">Telefone</label>
                                        <input class="form-control" type="text" name="telefone" oninput="this.value = this.value.replace(/[^0-9]/g, '')" maxlength="11" inputmode="numeric"
                                            placeholder="DDD + número (só números)" value="<?= valor('telefone') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label pt-2">E-Mail</label>
                                        <input class="form-control" type="email" name="email" placeholder="E-mail" value="<?= valor('email') ?>">
                                    </div>
                                </div>

                                <!-- Campos de empresa: só aparecem quando o tipo é PJ -->
                                <div id="formPJ" style="display: <?= $tipoSelecionado === 'PJ' ? 'block' : 'none' ?>;">

                                    <label class="py-2">Razão Social</label>
                                    <input class="form-control" type="text" name="razaoSocial" placeholder="Razão Social" value="<?= valor('razaoSocial') ?>">

                                    <label class="py-2">Nome Fantasia</label>
                                    <input class="form-control" type="text" name="nomeFantasia" placeholder="Nome Fantasia" value="<?= valor('nomeFantasia') ?>">

                                    <label class="py-2">Nome do Responsável</label>
                                    <input class="form-control" type="text" name="nomeResponsavel"
                                        placeholder="Nome do Responsável" value="<?= valor('nomeResponsavel') ?>">

                                    <label class="py-2">CNPJ</label>
                                    <input class="form-control" type="text" name="CNPJ" placeholder="CNPJ" maxlength="14" value="<?= valor('CNPJ') ?>">
                                    <small class="text-muted">Escreva sem pontos, barras e traços</small>
                                </div>
                            </div>
                        </div>

                        <!-- Endereço -->
                        <div class="card-principal mt-4">
                            <div class="card-principal-conteudo">
                                <strong><label>Endereço</label></strong> <br>
                                <div class="row g-2 align-items-end">
                                    <div class="col-md-4">
                                        <label class="d-block py-2">Cidade</label>
                                        <input class="form-control" type="text" name="cidade" placeholder="Cidade" value="<?= valor('cidade') ?>" required>
                                    </div>
                                    <div class="col-auto">
                                        <label class="d-block py-2">UF</label>
                                        <select class="form-select" name="UF" id="selectUF" style="width: 100px;" required>
                                            <option <?= empty($_POST['UF']) ? 'selected' : '' ?> disabled value="">UF</option>
                                            <?php foreach ($ufs as $uf): ?>
                                                <option value="<?= $uf ?>" <?= ($_POST['UF'] ?? '') === $uf ? 'selected' : '' ?>><?= $uf ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="d-block py-2">CEP</label>
                                        <input class="form-control" type="text" name="CEP" oninput="this.value = this.value.replace(/[^0-9]/g, '')" maxlength="8" inputmode="numeric" placeholder="Só números" value="<?= valor('CEP') ?>" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="d-block py-2">Bairro</label>
                                        <input class="form-control" type="text" name="bairro" placeholder="Bairro" value="<?= valor('bairro') ?>" required>
                                    </div>
                                    <div class="col-md-9">
                                        <label class="d-block py-2">Logradouro</label>
                                        <input class="form-control" type="text" name="logradouro"
                                            placeholder="Logradouro" value="<?= valor('logradouro') ?>" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="d-block py-2">Número</label>
                                        <input class="form-control" type="text" name="numero" placeholder="Número" value="<?= valor('numero') ?>" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-12">
                        <!-- Status (fica fixo do lado ao rolar) -->
                        <div class="card-principal sticky-top">
                            <div class="card-principal-conteudo">
                                <strong><label>Status</label></strong>
                                <select class="form-select" name="status">
                                    <option value="Ativo" <?= ($_POST['status'] ?? '') === 'Ativo' ? 'selected' : '' ?>>Ativo</option>
                                    <option value="Inativo" <?= ($_POST['status'] ?? '') === 'Inativo' ? 'selected' : '' ?>>Inativo</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <button style="color: white;" class="btn btn-primary" name="salvar" type="submit">Salvar</button>
                </div>
            </form>
        </section>

        <script>
            // Mostra ou esconde os campos de empresa conforme o tipo de cliente
            const selectTipo = document.getElementById('selectTipo');
            const formPF = document.getElementById('formPF');
            const formPJ = document.getElementById('formPJ');

            selectTipo.addEventListener('change', function () {
                if (this.value === 'PJ') {
                    formPJ.style.display = 'block';
                } else {
                    formPJ.style.display = 'none';
                }
            });
        </script>
        <!-- Avisa se tentar sair da página sem salvar -->
        <script src="/ValdirTur/assets/js/protecao-form.js"></script>
    </main>
</body>

</html>
