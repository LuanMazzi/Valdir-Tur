<?php
// Agenda dos ônibus: não deixa o mesmo veículo em dois fretamentos ao mesmo tempo.

// Só esses status ocupam o ônibus. Orçamento, rascunho e cancelado não reservam nada.
const STATUS_QUE_BLOQUEIAM = ['Aprovado', 'Em andamento', 'Concluído'];

// Procura se o veículo já tem outro fretamento nesse período.
// Se tiver, devolve esse fretamento. Se estiver livre, devolve null.
// $ignorarId serve na edição, pra não dar conflito com o próprio fretamento.
function buscarConflitoAgenda($conexao, $idVeiculo, $saida, $retorno, $ignorarId = 0)
{
    $inicio = strtotime($saida);
    $fim    = strtotime($retorno);

    if (!$inicio || !$fim || $fim <= $inicio || !(int) $idVeiculo) {
        return null;
    }

    $idVeiculo  = (int) $idVeiculo;
    $ignorarId  = (int) $ignorarId;
    $saidaSql   = date('Y-m-d H:i:s', $inicio);
    $retornoSql = date('Y-m-d H:i:s', $fim);
    $statusSql  = "'" . implode("','", STATUS_QUE_BLOQUEIAM) . "'";

    // Dá conflito quando o outro fretamento começa antes do nosso terminar
    // e termina depois do nosso começar (ou seja, as datas se cruzam)
    $sql = "SELECT fretamento.idFretamento, fretamento.destino, fretamento.dataHoraSaida, fretamento.dataHoraRetorno, veiculo.nomeIdentificacao
            FROM tbFretamento fretamento
            JOIN tbVeiculo veiculo ON veiculo.idVeiculo = fretamento.idVeiculo
            WHERE fretamento.idVeiculo = $idVeiculo
              AND fretamento.idFretamento <> $ignorarId
              AND fretamento.status IN ($statusSql)
              AND fretamento.dataHoraSaida < '$retornoSql'
              AND fretamento.dataHoraRetorno > '$saidaSql'
            LIMIT 1";

    return mysqli_fetch_assoc(mysqli_query($conexao, $sql)) ?: null;
}

function mensagemConflitoAgenda($conflito)
{
    return sprintf(
        'O veículo %s já está reservado de %s até %s (fretamento nº %d, destino %s).',
        $conflito['nomeIdentificacao'],
        date('d/m/Y H:i', strtotime($conflito['dataHoraSaida'])),
        date('d/m/Y H:i', strtotime($conflito['dataHoraRetorno'])),
        $conflito['idFretamento'],
        $conflito['destino']
    );
}

// Usada na hora de salvar. Confere as datas e se o ônibus está livre.
// Devolve o texto do erro, ou '' se estiver tudo certo.
function validarAgendaFretamento($conexao, $idVeiculo, $saida, $retorno, $status, $ignorarId = 0)
{
    $inicio = strtotime($saida);
    $fim    = strtotime($retorno);

    if (!$inicio || !$fim) {
        return 'Informe a data de saída e a data de retorno.';
    }

    if ($fim <= $inicio) {
        return 'A data de retorno deve ser depois da data de saída.';
    }

    // Se não for aprovado (ex: só um orçamento), pode salvar mesmo com conflito
    if (!in_array($status, STATUS_QUE_BLOQUEIAM, true)) {
        return '';
    }

    $conflito = buscarConflitoAgenda($conexao, $idVeiculo, $saida, $retorno, $ignorarId);

    if (!$conflito) {
        return '';
    }

    return mensagemConflitoAgenda($conflito) . ' Escolha outro veículo ou outras datas.';
}

function periodoParaSql($saida, $retorno)
{
    $inicio = strtotime($saida);
    $fim    = strtotime($retorno);

    if (!$inicio || !$fim || $fim <= $inicio) {
        return null;
    }

    return [date('Y-m-d H:i:s', $inicio), date('Y-m-d H:i:s', $fim)];
}

function formatarPeriodo($saida, $retorno)
{
    return date('d/m/Y', strtotime($saida)) . ' a ' . date('d/m/Y', strtotime($retorno));
}

function buscarPacotesNoPeriodo($conexao, $saida, $retorno)
{
    $periodo = periodoParaSql($saida, $retorno);
    if (!$periodo) {
        return [];
    }

    [$saidaSql, $retornoSql] = $periodo;

    $sql = "SELECT nomePacote, dataHoraSaida, dataHoraRetorno
            FROM tbpacote
            WHERE status = 'Ativo'
              AND dataHoraSaida < '$retornoSql'
              AND dataHoraRetorno > '$saidaSql'
            ORDER BY dataHoraSaida";

    return mysqli_fetch_all(mysqli_query($conexao, $sql), MYSQLI_ASSOC);
}

function buscarFretamentosNoPeriodo($conexao, $saida, $retorno)
{
    $periodo = periodoParaSql($saida, $retorno);
    if (!$periodo) {
        return [];
    }

    [$saidaSql, $retornoSql] = $periodo;
    $statusSql = "'" . implode("','", STATUS_QUE_BLOQUEIAM) . "'";

    $sql = "SELECT fretamento.idFretamento, fretamento.destino, fretamento.dataHoraSaida, fretamento.dataHoraRetorno, veiculo.nomeIdentificacao
            FROM tbFretamento fretamento
            LEFT JOIN tbVeiculo veiculo ON veiculo.idVeiculo = fretamento.idVeiculo
            WHERE fretamento.status IN ($statusSql)
              AND fretamento.dataHoraSaida < '$retornoSql'
              AND fretamento.dataHoraRetorno > '$saidaSql'
            ORDER BY fretamento.dataHoraSaida";

    return mysqli_fetch_all(mysqli_query($conexao, $sql), MYSQLI_ASSOC);
}

function mensagemPacotesNoPeriodo($pacotes)
{
    if (!$pacotes) {
        return '';
    }

    $itens = array_map(function ($pacote) {
        return $pacote['nomePacote'] . ' (' . formatarPeriodo($pacote['dataHoraSaida'], $pacote['dataHoraRetorno']) . ')';
    }, $pacotes);

    $inicio = count($pacotes) === 1 ? 'Atenção: existe um pacote nesse período: ' : 'Atenção: existem pacotes nesse período: ';

    return $inicio . implode('; ', $itens) . '. Confira se vai ter ônibus disponível.';
}

function mensagemFretamentosNoPeriodo($fretamentos)
{
    if (!$fretamentos) {
        return '';
    }

    $itens = array_map(function ($fretamento) {
        return 'nº ' . $fretamento['idFretamento'] . ' para ' . trim(explode(',', $fretamento['destino'])[0])
            . ' com o ' . $fretamento['nomeIdentificacao']
            . ' (' . formatarPeriodo($fretamento['dataHoraSaida'], $fretamento['dataHoraRetorno']) . ')';
    }, $fretamentos);

    $inicio = count($fretamentos) === 1 ? 'Atenção: existe um fretamento nesse período: ' : 'Atenção: existem fretamentos nesse período: ';

    return $inicio . implode('; ', $itens) . '. Confira se vai ter ônibus disponível para o pacote.';
}
