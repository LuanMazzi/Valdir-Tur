<?php
// Essa página não aparece pro usuário. As telas de fretamento chamam ela por JavaScript
// pra saber, na hora, se o veículo está livre nas datas escolhidas. A resposta é em JSON.
session_start();

// Só responde pra quem está logado
if (!isset($_SESSION['admin'])) {
    http_response_code(403);
    exit;
}

require_once(__DIR__ . '/../config/config.php');
require_once(__DIR__ . '/../config/conexao.php');
require_once(__DIR__ . '/../includes/agenda.php');
require_once(__DIR__ . '/../includes/validar-data.php');

header('Content-Type: application/json; charset=utf-8');

// Saída no passado já dá aviso. Mas, na edição, se a data for a mesma que já estava salva, deixa passar
$saida      = $_GET['saida'] ?? '';
$saidaSalva = mysqli_fetch_assoc(mysqli_query($conexao, "SELECT dataHoraSaida FROM tbFretamento WHERE idFretamento = " . (int) ($_GET['ignorar'] ?? 0)))['dataHoraSaida'] ?? '';

if (strtotime($saida) !== strtotime($saidaSalva) && dataNoPassado($saida)) {
    echo json_encode(['passado' => true, 'mensagem' => 'A data de saída não pode estar no passado.']);
    exit;
}

// Confere a agenda do veículo (função em includes/agenda.php)
$conflito = buscarConflitoAgenda(
    $conexao,
    $_GET['idVeiculo'] ?? 0,
    $_GET['saida'] ?? '',
    $_GET['retorno'] ?? '',
    $_GET['ignorar'] ?? 0
);

echo json_encode($conflito
    ? ['conflito' => true, 'mensagem' => mensagemConflitoAgenda($conflito)]
    : ['conflito' => false]);
