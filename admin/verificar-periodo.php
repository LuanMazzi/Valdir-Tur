<?php
session_start();

if (!isset($_SESSION['admin'])) {
    http_response_code(403);
    exit;
}

require_once(__DIR__ . '/../config/config.php');
require_once(__DIR__ . '/../config/conexao.php');
require_once(__DIR__ . '/../includes/agenda.php');

header('Content-Type: application/json; charset=utf-8');

$saida   = inicioDoPeriodo($_GET['dataSaida'] ?? '', $_GET['horaSaida'] ?? '');
$retorno = fimDoPeriodo($_GET['dataRetorno'] ?? '', $_GET['horaRetorno'] ?? '');

if (($_GET['procurar'] ?? '') === 'fretamentos') {
    $mensagem = mensagemFretamentosNoPeriodo(buscarFretamentosNoPeriodo($conexao, $saida, $retorno));
} else {
    $mensagem = mensagemPacotesNoPeriodo(buscarPacotesNoPeriodo($conexao, $saida, $retorno));
}

echo json_encode(['mensagem' => $mensagem]);
