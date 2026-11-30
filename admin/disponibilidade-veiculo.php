<?php
session_start();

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
$dataSaida   = $_GET['dataSaida'] ?? '';
$horaSaida   = $_GET['horaSaida'] ?? '';
$dataRetorno = $_GET['dataRetorno'] ?? '';
$horaRetorno = $_GET['horaRetorno'] ?? '';

$salvo = mysqli_fetch_assoc(mysqli_query($conexao, "SELECT dataSaida, horaSaida FROM tbFretamento WHERE idFretamento = " . (int) ($_GET['ignorar'] ?? 0))) ?: ['dataSaida' => '', 'horaSaida' => ''];
$saidaMudou = strtotime(inicioDoPeriodo($dataSaida, $horaSaida)) !== strtotime(inicioDoPeriodo($salvo['dataSaida'], $salvo['horaSaida']));

if ($saidaMudou && dataNoPassado($dataSaida, $horaSaida)) {
    echo json_encode(['passado' => true, 'mensagem' => 'A data de saída não pode estar no passado.']);
    exit;
}

$conflito = buscarConflitoAgenda(
    $conexao,
    $_GET['idVeiculo'] ?? 0,
    inicioDoPeriodo($dataSaida, $horaSaida),
    fimDoPeriodo($dataRetorno, $horaRetorno),
    $_GET['ignorar'] ?? 0
);

echo json_encode($conflito
    ? ['conflito' => true, 'mensagem' => mensagemConflitoAgenda($conflito)]
    : ['conflito' => false]);
